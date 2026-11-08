<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Exceptions\WalletException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\WalletRechargeRequest;
use App\Http\Resources\Api\V1\WalletTransactionResource;
use App\Models\User;
use App\Services\WalletService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class WalletController extends Controller
{
    public function __construct(private WalletService $wallet) {}

    public function show(Request $request)
    {
        $user = $request->user('customer');

        return ApiResponse::success([
            'balance' => $this->wallet->getBalance($user),
            'currency' => config('wallet.currency', 'LYD'),
        ]);
    }

    public function transactions(Request $request)
    {
        $user = $request->user('customer');

        $page = $this->wallet->transactions($user->id, [
            'type' => $request->get('type'),
            'per_page' => $request->get('per_page', 20),
        ]);

        return ApiResponse::success(
            WalletTransactionResource::collection($page->items()),
            null,
            ApiResponse::meta($page->currentPage(), $page->perPage(), $page->lastPage(), $page->total())
        );
    }

    public function recipient(Request $request)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'regex:/^09[0-9]{8}$/']]);
        $user = User::query()->where('phone', $data['phone'])->where('status', 'active')->first();
        if (! $user || $user->id === $request->user('customer')->id) {
            throw new WalletException('رقم المستلم غير متاح للتحويل.', 'RECIPIENT_UNAVAILABLE');
        }

        return ApiResponse::success(['id' => $user->id, 'name' => $user->name, 'phone' => $user->phone]);
    }

    public function transfer(Request $request)
    {
        $data = $request->validate([
            'recipient_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,3})?$/'],
            'idempotency_key' => ['required', 'uuid'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $sender = $request->user('customer');
        if (! Hash::check($data['password'], $sender->password)) {
            throw new WalletException('كلمة المرور غير صحيحة.', 'TRANSFER_PASSWORD_INVALID');
        }
        $transaction = $this->wallet->transfer($sender, (int) $data['recipient_id'], $data['amount'], $data['idempotency_key']);

        return ApiResponse::success([
            'balance' => $this->wallet->getBalance($sender),
            'currency' => config('wallet.currency', 'LYD'),
            'transaction' => new WalletTransactionResource($transaction),
        ], 'تم تحويل الرصيد بنجاح');
    }

    public function recharge(WalletRechargeRequest $request)
    {
        $user = $request->user('customer');

        $transaction = $this->wallet->rechargeWithCard($user, (string) $request->code);

        return ApiResponse::success([
            'balance' => $this->wallet->getBalance($user->fresh()),
            'currency' => config('wallet.currency', 'LYD'),
            'credited_amount' => (string) $transaction->amount,
            'transaction' => new WalletTransactionResource($transaction),
        ], 'تم شحن المحفظة بنجاح');
    }
}
