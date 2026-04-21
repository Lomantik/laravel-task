<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'price_from' => ['nullable', 'numeric', 'min:0'],
            'price_to' => ['nullable', 'numeric', 'min:0'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'in_stock' => ['nullable', 'boolean'],
            'rating_from' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'sort' => ['nullable', Rule::in(['price_asc', 'price_desc', 'rating_desc', 'newest'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->with('category')
            ->when($validated['q'] ?? null, fn ($query, $q) => $query->where('name', 'like', '%'.$q.'%'))
            ->when(
                array_key_exists('price_from', $validated),
                fn ($query) => $query->where('price', '>=', $validated['price_from'])
            )
            ->when(
                array_key_exists('price_to', $validated),
                fn ($query) => $query->where('price', '<=', $validated['price_to'])
            )
            ->when(
                array_key_exists('category_id', $validated),
                fn ($query) => $query->where('category_id', $validated['category_id'])
            )
            ->when(
                array_key_exists('in_stock', $validated),
                fn ($query) => $query->where('in_stock', (bool) $validated['in_stock'])
            )
            ->when(
                array_key_exists('rating_from', $validated),
                fn ($query) => $query->where('rating', '>=', $validated['rating_from'])
            );

        match ($validated['sort'] ?? 'newest') {
            'price_asc' => $products->orderBy('price'),
            'price_desc' => $products->orderByDesc('price'),
            'rating_desc' => $products->orderByDesc('rating'),
            default => $products->latest(),
        };

        $perPage = (int) ($validated['per_page'] ?? 15);

        return response()->json(
            $products->paginate($perPage)->withQueryString()
        );
    }
}
