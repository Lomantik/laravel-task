<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_paginated_products(): void
    {
        Product::factory()->count(20)->create();

        $response = $this->getJson('/api/products?per_page=10');

        $response->assertOk()
            ->assertJsonPath('per_page', 10)
            ->assertJsonCount(10, 'data');
    }

    public function test_it_filters_by_query_and_sorts_by_price_desc(): void
    {
        $category = Category::factory()->create();

        Product::factory()->create([
            'name' => 'Gaming Laptop Pro',
            'price' => 2000.00,
            'rating' => 4.9,
            'in_stock' => true,
            'category_id' => $category->id,
        ]);

        Product::factory()->create([
            'name' => 'Gaming Laptop Basic',
            'price' => 1500.00,
            'rating' => 4.0,
            'in_stock' => true,
            'category_id' => $category->id,
        ]);

        Product::factory()->create([
            'name' => 'Office Monitor',
            'price' => 400.00,
            'rating' => 4.5,
            'in_stock' => true,
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/products?q=Laptop&sort=price_desc');

        $response->assertOk();
        $response->assertJsonPath('data.0.name', 'Gaming Laptop Pro');
        $response->assertJsonPath('data.1.name', 'Gaming Laptop Basic');
    }

    public function test_it_filters_by_range_category_stock_and_rating(): void
    {
        $phones = Category::factory()->create();
        $audio = Category::factory()->create();

        Product::factory()->create([
            'name' => 'Phone A',
            'price' => 700.00,
            'rating' => 4.5,
            'in_stock' => true,
            'category_id' => $phones->id,
        ]);

        Product::factory()->create([
            'name' => 'Phone B',
            'price' => 300.00,
            'rating' => 3.5,
            'in_stock' => true,
            'category_id' => $phones->id,
        ]);

        Product::factory()->create([
            'name' => 'Headphones',
            'price' => 800.00,
            'rating' => 4.8,
            'in_stock' => false,
            'category_id' => $audio->id,
        ]);

        $response = $this->getJson('/api/products?price_from=500&price_to=900&category_id='
            .$phones->id.'&in_stock=1&rating_from=4.0');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Phone A');
    }

    public function test_it_rejects_invalid_sort_parameter(): void
    {
        $response = $this->getJson('/api/products?sort=wrong_sort');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['sort']);
    }
}
