<?php

namespace App\Filters;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductFilter
{
    /**
     * @param  Builder<Product>  $query
     * @param  array<Product>  $filters
     * @return Builder<Product>
     */
    public static function apply(Builder $query, array $filters): Builder
    {
        return $query
            // NOTE:
            // For simplicity, LIKE search is used.
            // In production, this should be replaced with FULLTEXT index
            // or external search engine (e.g. Elasticsearch),
            // because '%LIKE%' does not utilize indexes and does not scale well.
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('name', 'like', '%'.$q.'%'))
            ->when(isset($filters['price_from']), fn ($query) => $query->where('price', '>=', $filters['price_from']))
            ->when(isset($filters['price_to']), fn ($query) => $query->where('price', '<=', $filters['price_to']))
            ->when(isset($filters['category_id']), fn ($query) => $query->where('category_id', $filters['category_id']))
            ->when(isset($filters['in_stock']), fn ($query) => $query->where('in_stock', (bool) $filters['in_stock']))
            ->when(isset($filters['rating_from']), fn ($query) => $query->where('rating', '>=', $filters['rating_from'])
            )->tap(fn ($q) => self::applySorting($q, $filters['sort'] ?? 'newest'));
    }

    /**
     * @param  Builder<Product>  $query
     */
    private static function applySorting(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'rating_desc' => $query->orderByDesc('rating'),
            default => $query->latest(),
        };
    }
}
