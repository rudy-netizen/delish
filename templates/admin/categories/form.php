<?php require __DIR__ . '/../partials/header.php'; ?>

<?php
$is_edit = isset($category);
$page_title = $is_edit ? 'Edit Category' : 'Create New Category';
$action_url = $is_edit ? "/admin.php?page=categories&action=edit&id={$category['id']}" : "/admin.php?page=categories&action=create";
?>

<h1 class="text-3xl font-bold mb-6"><?php echo $page_title; ?></h1>

<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<div class="bg-white shadow-md rounded px-8 pt-6 pb-8 mb-4">
    <form action="<?php echo $action_url; ?>" method="POST">
        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                Category Name
            </label>
            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                   id="name"
                   name="name"
                   type="text"
                   placeholder="e.g., Main Courses"
                   value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>">
        </div>
        <div class="mb-6">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="description">
                Description
            </label>
            <textarea class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                      id="description"
                      name="description"
                      placeholder="A brief description of the category..."><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
        </div>
        <div class="flex items-center justify-between">
            <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                <?php echo $is_edit ? 'Update Category' : 'Create Category'; ?>
            </button>
            <a href="/admin.php?page=categories" class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
