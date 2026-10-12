<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\WalletRechargeRequest;
use App\Http\Resources\Api\V1\WalletTransactionResource;
use App\Services\WalletService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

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
