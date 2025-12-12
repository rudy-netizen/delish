<?php

require_once __DIR__ . '/../src/lib/database.php';

// This is the controller for the main customer-facing website.

try {
    $pdo = get_db_connection();

    // Fetch all active categories
    $categories_stmt = $pdo->query('SELECT * FROM categories WHERE active = 1 ORDER BY name');
    $categories = $categories_stmt->fetchAll();

    // Fetch all active items, along with their primary image
    $items_stmt = $pdo->query('
        SELECT i.*, (
            SELECT image_url FROM item_images img
            WHERE img.item_id = i.id
            ORDER BY is_primary DESC, id ASC
            LIMIT 1
        ) AS image_url
        FROM items i
        WHERE i.active = 1
        ORDER BY i.name
    ');
    $items = $items_stmt->fetchAll();

    // Fetch all variants and group them by item ID for easy access
    $base_variants_stmt = $pdo->query('SELECT * FROM base_variants');
    $base_variants_by_item = [];
    foreach ($base_variants_stmt as $v) {
        $base_variants_by_item[$v['item_id']][] = $v;
    }

    $additional_variants_stmt = $pdo->query('SELECT * FROM additional_variants WHERE active = 1');
    $additional_variants_by_item = [];
    foreach ($additional_variants_stmt as $v) {
        $additional_variants_by_item[$v['item_id']][] = $v;
    }

    // Fetch other content for the page (e.g., banners, testimonials)
    // For now, we'll use mock data, but this can be fetched from the DB later.
    $testimonials = [
        ['customer_name' => 'Customer A', 'review' => 'Great taste and quick delivery.'],
        ['customer_name' => 'Customer B', 'review' => 'Best steak in town.'],
        ['customer_name' => 'Customer C', 'review' => 'Love the spicy options.']
    ];


    // Load the main template for the website
    require __DIR__ . '/../templates/site/home.php';

} catch (PDOException $e) {
    // Handle database errors gracefully
    http_response_code(500);
    // In a real app, you would show a user-friendly error page and log the details.
    echo "<h1>Error</h1><p>We are experiencing technical difficulties. Please try again later.</p>";
    error_log($e->getMessage());
}
