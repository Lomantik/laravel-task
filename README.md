# Product Search API (Laravel 13)

Production-style implementation of a filtered and sortable product catalog endpoint built with Laravel 13.

This project goes beyond "just making it work": it is structured as a clean, testable API module with request
validation, filter abstraction, resource-based responses, and deterministic pagination.

## Why This Implementation Stands Out

- Clean architecture: controller delegates validation, filtering, and serialization to dedicated classes.
- Real-world API behavior: supports search, range filters, boolean filters, sorting strategies, and pagination.
- Safe input handling: strict query validation via `FormRequest`, including allowed sort values.
- Maintainable design: filtering logic is isolated in `ProductFilter` for future extensibility.
- Predictable output contract: `ProductResource` keeps response fields explicit and stable.
- Quality gates: feature tests cover core behavior and invalid input scenarios.

## Implemented Task

Implemented `GET /api/products` with:

- Search by product name (`q`)
- Numeric range filters (`price_from`, `price_to`)
- Category filter (`category_id`)
- Stock availability filter (`in_stock`)
- Minimum rating filter (`rating_from`)
- Sorting (`sort`: `price_asc`, `price_desc`, `rating_desc`, `newest`)
- Mandatory pagination (`per_page`, `page`)

## Data Model

### `categories`

- `id`
- `name` (unique)
- `created_at`
- `updated_at`

### `products`

- `id`
- `name` (indexed for LIKE search)
- `price` (decimal)
- `category_id` (foreign key to `categories`)
- `in_stock` (boolean)
- `rating` (float, 0..5 validated at request level)
- `created_at`
- `updated_at`

Additional indexes are added on frequently filtered/sorted columns:
`name`, `price`, `category_id`, `in_stock`, `rating`.

## API Reference

### Endpoint

`GET /api/products`

### Query Parameters

- `q` (string, optional): substring search in `name`
- `price_from` (number, optional)
- `price_to` (number, optional)
- `category_id` (integer, optional, must exist)
- `in_stock` (boolean, optional)
- `rating_from` (number, optional, 0..5)
- `sort` (string, optional): `price_asc | price_desc | rating_desc | newest`
- `per_page` (integer, optional, 1..100, default: 15)
- `page` (integer, optional, >= 1)

Unknown query fields are rejected.

### Example Request

```http
GET /api/products?q=laptop&price_from=500&price_to=2500&category_id=2&in_stock=true&rating_from=4&sort=price_desc&per_page=20&page=1
```

### Response Shape

Laravel paginated response with:

- `data`: array of products
- pagination metadata (`current_page`, `per_page`, `total`, etc.)
- navigation links (`first`, `last`, `prev`, `next`)

Each product item:

- `id`
- `name`
- `price`
- `category_id`
- `in_stock`
- `rating`
- `created_at`
- `updated_at`

## Project Structure (Relevant Parts)

```text
app/
  Filters/ProductFilter.php
  Http/Controllers/Api/ProductController.php
  Http/Requests/ProductRequest.php
  Http/Resources/ProductResource.php
  Models/Product.php
  Models/Category.php
database/
  migrations/*create_categories_table.php
  migrations/*create_products_table.php
  factories/CategoryFactory.php
  factories/ProductFactory.php
  seeders/DatabaseSeeder.php
routes/
  api.php
tests/
  Feature/ProductSearchTest.php
```

## Setup and Run

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

API will be available at:
`http://127.0.0.1:8000/api/products`

## Test Coverage

Run tests:

```bash
php artisan test
```

Feature tests verify:

- pagination behavior
- text search + sorting
- combined filters (price/category/stock/rating)
- validation failure for invalid `sort`

## Technical Notes

- Name search currently uses `%LIKE%` for simplicity and compatibility.
- For large catalogs, this can be upgraded to FULLTEXT or an external search engine.
- Filtering is implemented in a separate filter class to keep the endpoint scalable as requirements grow.
