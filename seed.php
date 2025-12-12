<?php

require_once __DIR__ . '/src/lib/database.php';
require_once __DIR__ . '/src/lib/auth.php'; // For password hashing

try {
    $pdo = get_db_connection();

    // Clear existing data to prevent duplicates
    $pdo->exec('TRUNCATE TABLE items');
    $pdo->exec('TRUNCATE TABLE base_variants');
    $pdo->exec('TRUNCATE TABLE categories');
    $pdo->exec('TRUNCATE TABLE users');

    // --- SEED ADMIN USER ---
    $admin_username = 'admin';
    $admin_password = 'password'; // Easy to remember for development
    $hashed_password = hash_password($admin_password);

    $stmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
    $stmt->execute([$admin_username, $hashed_password, 'super_admin']);
    echo "Seeded admin user.\n";
    echo "  Username: " . $admin_username . "\n";
    echo "  Password: " . $admin_password . "\n";


    // --- SEED CATEGORIES ---
    $categories = [
        'Pasta' => 'Delicious pasta dishes',
        'Cookies' => 'Freshly baked cookies',
        'Toast' => 'Savory toasts'
    ];

    $category_ids = [];
    foreach ($categories as $name => $description) {
        $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
        $stmt->execute([$name, $description]);
        $category_ids[$name] = $pdo->lastInsertId();
    }
    echo "Seeded " . count($categories) . " categories.\n";

    // --- SEED ITEMS ---
    $items = [
        [
            'category' => 'Pasta', 'name' => 'Mac N Cheese', 'base_price' => 22000,
            'variants' => [['name' => 'Regular Size', 'delta' => 0], ['name' => 'Student Size', 'delta' => -4000]]
        ],
        [
            'category' => 'Pasta', 'name' => 'Lasagna', 'base_price' => 25000,
            'variants' => [['name' => 'Regular Size', 'delta' => 0], ['name' => 'Student Size', 'delta' => -5000]]
        ],
        [
            'category' => 'Pasta', 'name' => 'Spaghetti', 'base_price' => 22000,
            'variants' => [['name' => 'Regular Size', 'delta' => 0], ['name' => 'Student Size', 'delta' => -4000]]
        ],
        [
            'category' => 'Pasta', 'name' => 'Fettucini', 'base_price' => 22000,
            'variants' => [['name' => 'Regular Size', 'delta' => 0], ['name' => 'Student Size', 'delta' => -4000]]
        ],
        [
            'category' => 'Cookies', 'name' => 'Cookies Red Velvet Cheese', 'base_price' => 12000,
            'variants' => [['name' => 'Cheese Filling and White Choco Topping', 'delta' => 0], ['name' => 'Cheese Filling and Sprinkle Topping', 'delta' => 0]]
        ],
        [
            'category' => 'Cookies', 'name' => 'Cookies Matcha Pandan Cheese', 'base_price' => 12000,
            'variants' => [['name' => 'Cheese Filling and White Choco Topping', 'delta' => 0]]
        ],
        [
            'category' => 'Cookies', 'name' => 'Cookies Double Choco', 'base_price' => 12000, 'variants' => []
        ],
        [
            'category' => 'Cookies', 'name' => 'Cookies Almond Choco Chips', 'base_price' => 12000, 'variants' => []
        ],
        [
            'category' => 'Toast', 'name' => 'Toast', 'base_price' => 12000,
            'description' => 'Bread-Chicken Bolognese Sauce-Cheddar Cheese-Parsley', 'variants' => []
        ]
    ];

    foreach ($items as $item_data) {
        $stmt = $pdo->prepare('INSERT INTO items (category_id, name, base_price, description) VALUES (?, ?, ?, ?)');
        $stmt->execute([$category_ids[$item_data['category']], $item_data['name'], $item_data['base_price'], $item_data['description'] ?? null]);
        $item_id = $pdo->lastInsertId();

        foreach ($item_data['variants'] as $variant_data) {
            $stmt = $pdo->prepare('INSERT INTO base_variants (item_id, name, price_delta) VALUES (?, ?, ?)');
            $stmt->execute([$item_id, $variant_data['name'], $variant_data['delta']]);
        }
    }
    echo "Seeded " . count($items) . " items with their variants.\n";

    echo "Database seeding completed successfully!\n";

} catch (PDOException $e) {
    die("Database seeding failed: " . $e->getMessage() . "\n");
}
