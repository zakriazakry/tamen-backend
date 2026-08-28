<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ProductStoreRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\InsuranceCompany;
use App\Models\InsuranceProduct;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use FiltersRequests;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request, InsuranceCompany $company)
    {
        $query = $company->products()->getQuery()->withCount('plans');

        $this->applyFilters($query, $request, ['code', 'name_ar', 'name_en']);

        $products = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            ProductResource::collection($products->items()),
            null,
            ApiResponse::meta($products->currentPage(), $products->perPage(), $products->lastPage(), $products->total())
        );
    }

    public function store(ProductStoreRequest $request, InsuranceCompany $company)
    {
        $data = $request->validated();

        $exists = $company->products()->where('code', $data['code'])->exists();
        if ($exists) {
            return ApiResponse::validation(['code' => ['كود المنتج مستخدم مسبقاً داخل هذه الشركة']]);
        }

        $product = $company->products()->create($data);

        $this->notify->audit('product.created', $product, null, $product->toArray(), $company->id);

        return ApiResponse::created(new ProductResource($product), 'تم إنشاء المنتج بنجاح');
    }

    public function show(Request $request, InsuranceProduct $product)
    {
        $product->loadCount('plans');

        return ApiResponse::success(new ProductResource($product));
    }

    public function update(ProductStoreRequest $request, InsuranceProduct $product)
    {
        $before = $product->toArray();
        $product->update($request->validated());

        $this->notify->audit('product.updated', $product, $before, $product->toArray(), $product->insurance_company_id);

        return ApiResponse::success(new ProductResource($product), 'تم تحديث المنتج');
    }

    public function destroy(InsuranceProduct $product)
    {
        $companyId = $product->insurance_company_id;
        $this->notify->audit('product.deleted', $product, $product->toArray(), null, $companyId);

        $product->delete();

        return ApiResponse::success(null, 'تم حذف المنتج');
    }
}