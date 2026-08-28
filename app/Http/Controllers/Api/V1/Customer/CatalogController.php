<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CompanyResource;
use App\Http\Resources\Api\V1\PlanResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Http\Resources\Api\V1\RequirementResource;
use App\Models\InsuranceCompany;
use App\Models\InsurancePlan;
use App\Models\InsuranceProduct;
use App\Services\PricingService;
use App\Support\ApiResponse;

class CatalogController extends Controller
{
    public function companies()
    {
        $companies = InsuranceCompany::query()
            ->active()
            ->withCount('branches')
            ->withCount('products')
            ->orderBy('name_ar')
            ->get();

        return ApiResponse::success(CompanyResource::collection($companies));
    }

    public function company(InsuranceCompany $company)
    {
        if ($company->status !== 'active') {
            return ApiResponse::notFound('الشركة غير موجودة');
        }

        return ApiResponse::success(new CompanyResource($company));
    }

    public function products(InsuranceCompany $company)
    {
        if ($company->status !== 'active') {
            return ApiResponse::notFound('الشركة غير موجودة');
        }

        $products = $company->activeProducts()
            ->withCount('plans')
            ->orderBy('name_ar')
            ->get();

        return ApiResponse::success(ProductResource::collection($products));
    }

    public function plans(InsuranceProduct $product)
    {
        if ($product->status !== 'active' || $product->company->status !== 'active') {
            return ApiResponse::notFound('المنتج غير موجود');
        }

        $plans = $product->activePlans()->get();

        return ApiResponse::success(PlanResource::collection($plans));
    }

    public function requirements(InsuranceProduct $product)
    {
        if ($product->status !== 'active') {
            return ApiResponse::notFound('المنتج غير موجود');
        }

        return ApiResponse::success(RequirementResource::collection($product->activeRequirements()->get()));
    }
}