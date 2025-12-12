<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen bg-gray-200">
        <!-- Sidebar -->
        <div class="w-64 bg-gray-800 text-white p-4">
            <h2 class="text-2xl font-bold mb-4">Admin Menu</h2>
            <nav>
                <a href="/admin.php?page=dashboard" class="block py-2 px-4 rounded hover:bg-gray-700">Dashboard</a>
                <a href="/admin.php?page=categories" class="block py-2 px-4 rounded hover:bg-gray-700">Categories</a>
                <a href="/admin.php?page=items" class="block py-2 px-4 rounded hover:bg-gray-700">Menu Items</a>
                <a href="/admin.php?page=orders" class="block py-2 px-4 rounded hover:bg-gray-700">Orders</a>
                <a href="/admin.php?page=settings" class="block py-2 px-4 rounded hover:bg-gray-700">Settings</a>
                <a href="/admin.php?page=logout" class="block py-2 px-4 rounded hover:bg-gray-700">Logout</a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-10">
            <main>
