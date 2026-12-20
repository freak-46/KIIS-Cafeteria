<?php
session_start();
include 'db.php';
require 'auth_check.php';

// Fetch categories from database
$cat_result = $conn->query("SELECT name FROM categories ORDER BY name ASC");
$categories = [];
while ($row = $cat_result->fetch_assoc()) {
    $categories[] = $row['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Menu Item - Admin</title>
    <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased p-4 sm:p-8">

    <div class="mx-auto max-w-xl">
        <!-- Header -->
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Add Menu Item</h1>
                <p class="mt-1 text-slate-400">Upload a new dish to the cafeteria menu.</p>
            </div>
            <a href="dashboard.php" class="text-sm font-medium text-emerald-400 hover:text-emerald-300">
                &larr; Back to Dashboard
            </a>
        </div>

        <!-- Success Message -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-6 rounded-xl bg-emerald-500/10 border border-emerald-500/20 p-4 text-emerald-400">
                <?php 
                    echo htmlspecialchars($_SESSION['success']); 
                    unset($_SESSION['success']); 
                ?>
            </div>
        <?php endif; ?>

        <!-- The Form -->
        <form action="process_menu.php" method="POST" enctype="multipart/form-data" class="space-y-6 rounded-2xl bg-slate-900 p-6 ring-1 ring-white/5">
            
            <div>
                <label for="name" class="mb-2 block text-sm font-medium text-slate-300">Item Name</label>
                <input type="text" name="name" id="name" required
                       class="w-full rounded-xl bg-slate-800 p-3 text-white ring-1 ring-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                       placeholder="e.g. Chicken Curry">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="price" class="mb-2 block text-sm font-medium text-slate-300">Price (￥)</label>
                    <input type="number" name="price" id="price" required min="1"
                           class="w-full rounded-xl bg-slate-800 p-3 text-white ring-1 ring-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                           placeholder="e.g. 500">
                </div>

                <!-- NEW STOCK SECTION -->
                <div>
                    <label for="stock" class="mb-2 block text-sm font-medium text-slate-300">Available Stock</label>
                    <input type="number" name="stock" id="stock" required min="0" value="50"
                           class="w-full rounded-xl bg-slate-800 p-3 text-white ring-1 ring-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                           placeholder="e.g. 50">
                </div>
            </div>

            <div>
                <label for="category" class="mb-2 block text-sm font-medium text-slate-300">Category</label>
                <select name="category" id="category" required
                        class="w-full rounded-xl bg-slate-800 p-3 text-white ring-1 ring-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">-- Select a category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo ucfirst(htmlspecialchars($cat)); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-2 text-xs text-slate-500">Need a new category? <a href="add_cat.php" class="text-emerald-400 underline">Add it here</a>.</p>
            </div>

            <div>
                <label for="image" class="mb-2 block text-sm font-medium text-slate-300">Food Image</label>
                <input type="file" name="image" id="image" required accept="image/jpeg, image/png, image/webp"
                       class="w-full rounded-xl bg-slate-800 p-3 text-slate-400 file:mr-4 file:rounded-lg file:border-0 file:bg-emerald-500/10 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-emerald-400 hover:file:bg-emerald-500/20">
                <p class="mt-2 text-xs text-slate-500">Max size: 2MB. Formats: JPG, PNG, WebP.</p>
            </div>

            <button type="submit" 
                    class="w-full rounded-xl bg-emerald-500 py-4 font-bold text-slate-950 shadow-lg shadow-emerald-500/20 transition hover:bg-emerald-400 active:scale-[0.99]">
                Upload Item
            </button>
        </form>
    </div>

</body>
</html>