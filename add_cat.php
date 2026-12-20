<?php
session_start();
include 'db.php';
require 'auth_check.php';

// 1. Handle the form submission
if (isset($_POST['add_cat'])) {
    $cat_name = strtolower(trim($_POST['category_name']));

    if ($cat_name !== '') {
        $stmt = $conn->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
        $stmt->bind_param("s", $cat_name);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $_SESSION['success'] = "Category '" . $cat_name . "' added!";
        } else {
            $_SESSION['error'] = "Category '" . $cat_name . "' already exists or could not be added.";
        }
    }
    header("Location: add_cat.php");
    exit();
}

// 2. Handle delete (POST instead of GET, so a stray link can't delete data)
if (isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $_SESSION['success'] = "Category deleted.";
    header("Location: add_cat.php");
    exit();
}

// 3. Fetch categories with item counts
$cat_result = $conn->query(
    "SELECT c.id, c.name, COUNT(m.id) AS item_count
     FROM categories c
     LEFT JOIN menu_items m ON m.category = c.name
     GROUP BY c.id, c.name
     ORDER BY c.name ASC"
);
$total = $cat_result ? $cat_result->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Categories - KIIS Admin</title>
  <link href="src/output.css" rel="stylesheet">
  <style>
    @keyframes rise { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
    .rise { animation: rise .4s ease both; }
    @media (prefers-reduced-motion: reduce) { .rise { animation: none; } }
  </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
  <div class="pointer-events-none fixed inset-x-0 top-0 h-72 bg-gradient-to-b from-emerald-900/40 to-transparent"></div>

  <main class="relative mx-auto max-w-xl px-4 py-10 sm:py-14">

    <!-- Header -->
    <div class="mb-8 flex items-center justify-between">
      <div class="flex items-center gap-2">
        <span class="rounded-lg bg-emerald-500 px-2 py-0.5 font-serif text-xl font-bold text-slate-950">KIIS</span>
        <span class="text-sm font-medium tracking-wide text-slate-400">Admin</span>
      </div>
      <a href="insert_menu.php"
         class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 ring-1 ring-white/10 transition hover:bg-white/5 hover:text-white">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Add Item
      </a>
    </div>

    <h1 class="font-serif text-3xl font-bold sm:text-4xl">Categories</h1>
    <p class="mt-2 text-slate-400">Organize the menu students see in the cafeteria app.</p>

    <!-- Messages -->
    <?php if (isset($_SESSION['success'])): ?>
      <div class="rise mt-6 flex items-start gap-3 rounded-2xl border border-emerald-500/20 bg-emerald-500/10 p-4 text-sm text-emerald-300">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <span><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
      </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
      <div class="rise mt-6 flex items-start gap-3 rounded-2xl border border-red-500/20 bg-red-500/10 p-4 text-sm text-red-300">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
        <span><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></span>
      </div>
    <?php endif; ?>

    <!-- Add form -->
    <section class="mt-6 rounded-3xl bg-slate-900 p-5 ring-1 ring-white/5 sm:p-6">
      <label for="category_name" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">New category</label>
      <form method="POST" class="flex flex-col gap-3 sm:flex-row">
        <input id="category_name" type="text" name="category_name" required maxlength="50" autocomplete="off"
               placeholder="e.g. dessert"
               class="flex-1 rounded-xl bg-slate-800 px-4 py-3 text-white placeholder-slate-500 ring-1 ring-white/10 transition focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <button type="submit" name="add_cat"
                class="flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 font-bold text-slate-950 shadow-lg shadow-emerald-500/20 transition hover:bg-emerald-400 active:scale-95">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
          Create
        </button>
      </form>
      <p class="mt-3 text-xs text-slate-500">Names are saved in lowercase.</p>
    </section>

    <!-- List -->
    <section class="mt-8">
      <div class="mb-3 flex items-center justify-between px-1">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Existing categories</h2>
        <span class="rounded-full bg-slate-800 px-2.5 py-0.5 text-xs font-semibold text-slate-300"><?php echo $total; ?></span>
      </div>

      <div class="space-y-2">
        <?php if ($total > 0): ?>
          <?php $i = 0; while ($cat = $cat_result->fetch_assoc()): $i++; ?>
            <div class="rise group flex items-center justify-between gap-3 rounded-2xl bg-slate-900 p-4 ring-1 ring-white/5 transition hover:ring-emerald-500/30"
                 style="animation-delay: <?php echo min($i, 8) * 40; ?>ms">
              <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 font-serif text-lg font-bold uppercase text-emerald-400">
                  <?php echo htmlspecialchars(mb_substr($cat['name'], 0, 1)); ?>
                </span>
                <div class="min-w-0">
                  <p class="truncate font-semibold capitalize"><?php echo htmlspecialchars($cat['name']); ?></p>
                  <p class="text-xs text-slate-500"><?php echo (int)$cat['item_count']; ?> item<?php echo (int)$cat['item_count'] === 1 ? '' : 's'; ?></p>
                </div>
              </div>

              <form method="POST"
                    onsubmit="return confirm('Delete this category? Items in it will still exist but won\'t show on the menu.');">
                <input type="hidden" name="delete_id" value="<?php echo (int)$cat['id']; ?>">
                <button type="submit" aria-label="Delete <?php echo htmlspecialchars($cat['name']); ?>"
                        class="flex items-center gap-1.5 rounded-lg bg-red-500/10 px-3 py-1.5 text-sm font-semibold text-red-400 transition hover:bg-red-500/20 hover:text-red-300">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.9 12.1A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/></svg>
                  Delete
                </button>
              </form>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="rounded-3xl bg-slate-900 p-10 text-center ring-1 ring-white/5">
            <p class="text-lg font-semibold">No categories yet</p>
            <p class="mt-1 text-sm text-slate-400">Create your first one above.</p>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
</body>
</html>