<?php
/**
 * Read-only product lookup for the browser cart.
 * POST JSON: {"ids": [1, 2, 3]}
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (!is_post()) {
    json_response(['error' => 'Method not allowed.'], 405);
}

$payload = null;
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode((string) $raw, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
} else {
    $payload = $_POST;
}

if (!is_array($payload)) {
    json_response(['error' => 'Invalid request.'], 400);
}

$ids = $payload['ids'] ?? [];
if (!is_array($ids)) {
    json_response(['error' => 'Invalid product list.'], 400);
}

$ids = array_slice($ids, 0, 100);
$products = fetch_products_by_ids($ids);

$output = [];
foreach ($products as $product) {
    $output[] = [
        'id'             => (int) $product['id'],
        'name'           => (string) $product['name'],
        'slug'           => (string) $product['slug'],
        'url'            => url('product.php?slug=' . urlencode((string) $product['slug'])),
        'category_id'    => (int) $product['category_id'],
        'category_name'  => (string) $product['category_name'],
        'category_slug'  => (string) $product['category_slug'],
        'price'          => $product['price'] !== null ? (float) $product['price'] : null,
        'image'          => image_url($product['image'] ?? null),
        'availability'   => (string) $product['availability'],
        'short_description' => (string) ($product['short_description'] ?? ''),
        'is_featured'    => (int) $product['is_featured'],
    ];
}

json_response(['products' => $output]);
