<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\RechargeCardBatchStoreRequest;
use App\Http\Resources\Api\V1\RechargeCardBatchResource;
use App\Http\Resources\Api\V1\RechargeCardResource;
use App\Http\Resources\Api\V1\WalletTransactionResource;
use App\Models\RechargeCard;
use App\Models\RechargeCardBatch;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\NotificationService;
use App\Services\RechargeBatchDocumentService;
use App\Services\RechargeCardService;
use App\Services\WalletService;
use App\Support\ApiResponse;
use App\Support\Money;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        private WalletService $wallet,
        private RechargeCardService $cards,
        private RechargeBatchDocumentService $documents,
        private NotificationService $notify,
    ) {}

    public function statistics()
    {
        $sum = fn ($query) => Money::normalize((string) $query->sum('amount'));
        $start = now()->subDays(29)->startOfDay();
        $daily = WalletTransaction::query()->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, type, SUM(amount) as amount, COUNT(*) as count')
            ->groupByRaw('DATE(created_at), type')->get();
        $cashflow = collect(range(0, 29))->map(function (int $day) use ($start, $daily) {
            $key = $start->copy()->addDays($day)->toDateString();
            $rows = $daily->where('day', $key);

            return [
                'date' => $key,
                'credits' => Money::normalize((string) $rows->where('type', 'credit')->sum('amount')),
                'debits' => Money::normalize((string) $rows->where('type', 'debit')->sum('amount')),
                'count' => (int) $rows->sum('count'),
            ];
        });

        return ApiResponse::success([
            'currency' => config('wallet.currency', 'LYD'),
            'cards_issued' => RechargeCard::query()->count(),
            'cards_used' => RechargeCard::query()->where('status', RechargeCard::STATUS_USED)->count(),
            'cards_unused' => RechargeCard::query()->where('status', RechargeCard::STATUS_UNUSED)->count(),
            'cards_disabled' => RechargeCard::query()->where('status', RechargeCard::STATUS_DISABLED)->count(),
            'issued_nominal_value' => $sum(RechargeCard::query()),
            'redeemed_value' => $sum(RechargeCard::query()->where('status', RechargeCard::STATUS_USED)),
            'outstanding_nominal_value' => $sum(RechargeCard::query()->where('status', RechargeCard::STATUS_UNUSED)),
            'wallets_total_balance' => Money::normalize((string) User::query()->sum('wallet')),
            'funded_wallets' => User::query()->where('wallet', '>', 0)->count(),
            'cashflow_daily' => $cashflow,
            'generated_at' => now()->toIso8601String(),
            'recent_topups' => WalletTransactionResource::collection(
                WalletTransaction::query()
                    ->with('user')
                    ->where('reference', 'like', 'recharge-card:%')
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get()
            ),
        ]);
    }

    public function transactions(Request $request)
    {
        $query = WalletTransaction::query()->with('user')->orderByDesc('id');

        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }

        if ($userId = $request->get('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($from = $request->get('date_from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->get('date_to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $page = $query->paginate((int) $request->get('per_page', 20));

        return ApiResponse::success(
            WalletTransactionResource::collection($page->items()),
            null,
            ApiResponse::meta($page->currentPage(), $page->perPage(), $page->lastPage(), $page->total())
        );
    }

    public function storeBatch(RechargeCardBatchStoreRequest $request)
    {
        $result = $this->cards->createBatch(
            $request->user('admin'),
            (string) $request->amount,
            (int) $request->quantity,
        );

        $this->notify->audit('wallet.batch.created', $result['batch'], [], [
            'batch_number' => $result['batch']->batch_number,
            'amount' => (string) $result['batch']->amount,
            'quantity' => (int) $result['batch']->quantity,
        ]);

        return ApiResponse::created([
            'batch' => new RechargeCardBatchResource($result['batch']->loadCount([
                'cards as cards_used_count' => fn ($q) => $q->where('status', RechargeCard::STATUS_USED),
            ])->load('creator')),
            // Codes are revealed once, at the moment of issuance, for download.
            'codes' => $result['codes'],
            'txt_file_name' => $this->cards->txtFileName($result['batch']),
        ], 'تم إنشاء دفعة الكروت بنجاح');
    }

    public function batches(Request $request)
    {
        $query = RechargeCardBatch::query()
            ->with('creator')
            ->withCount(['cards as cards_used_count' => fn ($q) => $q->where('status', RechargeCard::STATUS_USED)])
            ->orderByDesc('id');

        if ($search = $request->get('search')) {
            $query->where('batch_number', 'like', "%{$search}%");
        }

        if ($amount = $request->get('amount')) {
            $query->where('amount', $amount);
        }

        if ($from = $request->get('date_from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->get('date_to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $page = $query->paginate((int) $request->get('per_page', 20));

        return ApiResponse::success(
            RechargeCardBatchResource::collection($page->items()),
            null,
            ApiResponse::meta($page->currentPage(), $page->perPage(), $page->lastPage(), $page->total())
        );
    }

    public function showBatch(RechargeCardBatch $batch)
    {
        $batch->load(['creator', 'cards.usedBy'])
            ->loadCount(['cards as cards_used_count' => fn ($q) => $q->where('status', RechargeCard::STATUS_USED)]);

        return ApiResponse::success([
            'batch' => new RechargeCardBatchResource($batch),
            'cards' => RechargeCardResource::collection($batch->cards),
            'txt_file_name' => $this->cards->txtFileName($batch),
        ]);
    }

    public function exportTxt(Request $request, RechargeCardBatch $batch)
    {
        $codes = $this->cards->codesFor($batch);

        $this->notify->audit('wallet.batch.exported_txt', $batch, [], ['format' => 'txt', 'count' => count($codes)]);

        $fileName = $this->cards->txtFileName($batch);
        $body = $codes === [] ? '' : implode("\n", $codes)."\n";

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
            'X-Card-Count' => (string) count($codes),
        ]);
    }

    public function exportPdf(Request $request, RechargeCardBatch $batch)
    {
        $codes = $request->boolean('codes') ? $this->cards->codesFor($batch) : [];

        $this->notify->audit('wallet.batch.exported_pdf', $batch, [], [
            'with_codes' => $request->boolean('codes'),
            'count' => count($codes),
        ]);

        $binary = $this->documents->binary($batch, $codes);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$batch->batch_number.'.pdf"',
        ]);
    }

    public function disableCard(RechargeCard $card)
    {
        if ($card->status === RechargeCard::STATUS_USED) {
            return ApiResponse::error('لا يمكن تعطيل كرت مستخدم.', 'CARD_ALREADY_USED', null, 422);
        }

        if ($card->status !== RechargeCard::STATUS_DISABLED) {
            $before = ['status' => $card->status];
            $card->update(['status' => RechargeCard::STATUS_DISABLED]);
            $this->notify->audit('wallet.card.disabled', $card, $before, ['status' => $card->status]);
        }

        return ApiResponse::success(new RechargeCardResource($card), 'تم تعطيل الكرت');
    }
}
