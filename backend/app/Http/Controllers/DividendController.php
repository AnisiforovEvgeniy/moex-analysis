<?php

namespace App\Http\Controllers;

use App\Http\Resources\DividendResource;
use App\Services\DividendHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

final class DividendController extends Controller
{
    public function filters(DividendHistory $history): JsonResponse
    {
        return response()->json($history->filterOptions());
    }

    public function upcoming(Request $request, DividendHistory $history): JsonResponse
    {
        $filters = $request->validate(['year' => ['sometimes', 'required', 'integer', 'between:1000,9999']]);
        $year = (int) ($filters['year'] ?? now('Europe/Moscow')->year);

        return response()->json(['data' => $history->upcoming($year)]);
    }

    public function matrix(Request $request, DividendHistory $history): JsonResponse
    {
        $filters = $request->validate([
            'ticker' => ['sometimes', 'required', 'string', 'regex:/\A[A-Z0-9][A-Z0-9._-]{0,35}\z/'],
            'share_type' => ['sometimes', 'required', Rule::in(DividendHistory::MATRIX_SHARE_TYPES)],
            'sorts' => ['sometimes', 'array', 'list', 'min:1'],
            'sorts.*' => ['required', 'array:field,direction,year'],
            'sorts.*.field' => ['required', Rule::in(DividendHistory::MATRIX_SORT_FIELDS)],
            'sorts.*.direction' => ['required', Rule::in(['asc', 'desc'])],
            'sorts.*.year' => ['required_if:sorts.*.field,yieldPercent,exDate,sessionsToClose', 'integer', 'between:1000,9999'],
            'sort' => ['sometimes', 'required', Rule::in(DividendHistory::MATRIX_SORT_FIELDS)],
            'sort_year' => ['required_if:sort,yieldPercent,exDate,sessionsToClose', 'integer', 'between:1000,9999'],
            'direction' => ['sometimes', 'required', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'required', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,100'],
        ]);

        $page = $history->matrix($filters);

        return response()->json([
            'data' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function __invoke(Request $request, DividendHistory $history): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'ticker' => ['sometimes', 'required', 'string', 'regex:/\A[A-Z0-9][A-Z0-9._-]{0,35}\z/'],
            'ex_year' => ['sometimes', 'required', 'integer', 'between:1000,9999'],
            'date_from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'required', 'date_format:Y-m-d', Rule::when($request->filled('date_from'), ['after_or_equal:date_from'])],
            'sort' => ['sometimes', 'required', Rule::in(DividendHistory::SORT_FIELDS)],
            'direction' => ['sometimes', 'required', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'required', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,100'],
        ]);

        return DividendResource::collection($history->page($filters));
    }
}
