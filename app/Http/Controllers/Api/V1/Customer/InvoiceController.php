<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Models\Invoice;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = Invoice::query()
            ->with(['company', 'vehicle'])
            ->where('user_id', $request->user('customer')->id)
            ->orderByDesc('created_at')
            ->paginate((int) $request->get('per_page', 20));

        return ApiResponse::success(
            InvoiceResource::collection($invoices->items()),
            null,
            ApiResponse::meta(
                $invoices->currentPage(),
                $invoices->perPage(),
                $invoices->lastPage(),
                $invoices->total()
            )
        );
    }
}