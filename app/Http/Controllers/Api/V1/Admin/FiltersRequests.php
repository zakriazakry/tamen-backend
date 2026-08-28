<?php

namespace App\Http\Controllers\Api\V1\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait FiltersRequests
{
    protected function applyFilters(Builder $query, Request $request, array $allowed = []): Builder
    {
        if ($request->filled('search')) {
            $query->where(function (Builder $q) use ($request, $allowed) {
                foreach ($allowed as $column) {
                    $q->orWhere($column, 'like', '%'.$request->search.'%');
                }
            });
        }

        foreach (['status', 'company_id', 'insurance_company_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $sort = $request->get('sort', '-created_at');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');
        if (in_array($column, ['id', 'created_at', 'updated_at', 'status', 'name', 'name_ar', 'price', 'amount', 'total', 'verified_at'], true)) {
            $query->orderBy($column, $direction);
        } else {
            $query->orderByDesc('created_at');
        }

        return $query;
    }

    protected function perPage(Request $request): int
    {
        return min((int) $request->get('per_page', 20), 100);
    }
}