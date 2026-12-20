<?php
include 'db.php';
require 'auth_check.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- 1. DELETE (runs before the list is fetched) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];

    // Soft delete: hides the item from the menu but keeps order history intact
    $stmt = $conn->prepare("UPDATE menu_items SET is_available = 0 WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $_SESSION['success'] = "Item removed from the menu.";
    } else {
        $_SESSION['error'] = "Item not found or already removed.";
    }
    $stmt->close();

    header("Location: remove_menu.php");
    exit();
}

$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// --- 2. FETCH ITEMS ---
$result = $conn->query("SELECT id, name, price, image, stock FROM menu_items WHERE is_available = 1 ORDER BY name ASC");

$items = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $items[] = [
            'id'    => (int)$row['id'],
            'name'  => htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'),
            'price' => (float)$row['price'],
            'image' => htmlspecialchars($row['image'], ENT_QUOTES, 'UTF-8'),
            'stock' => max(0, (int)$row['stock']),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Remove Menu Items</title>
  <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">

  <header class="sticky top-0 z-30 border-b border-white/5 bg-slate-950/90 backdrop-blur-lg">
    <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3 sm:px-6">
      <div class="flex items-center gap-2">
        <span class="rounded-lg bg-emerald-500 px-2 py-0.5 font-serif text-xl font-bold text-slate-950">KIIS</span>
        <span class="text-sm font-medium tracking-wide text-slate-300">Cafeteria</span>
      </div>
      <span id="count" class="text-sm text-slate-400"><?php echo count($items); ?> item<?php echo count($items) === 1 ? '' : 's'; ?></span>
    </div>
  </header>

  <main class="mx-auto max-w-5xl px-4 pb-16 pt-6 sm:px-6">
    <h1 class="font-serif text-3xl font-bold">Remove menu items</h1>
    <p class="mt-1 text-sm text-slate-400">Removed items disappear from the student menu. Past orders are not affected.</p>

    <?php if ($success): ?>
      <div role="status" class="mt-4 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-300 ring-1 ring-emerald-500/30"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div role="alert" class="mt-4 rounded-xl bg-red-500/10 px-4 py-3 text-sm font-medium text-red-300 ring-1 ring-red-500/30"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($items)): ?>
      <input id="search" type="search" placeholder="Search items..." aria-label="Search items" class="mt-5 h-11 w-full rounded-xl bg-slate-900 px-4 text-base text-slate-100 ring-1 ring-white/10 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 sm:max-w-sm">

      <ul id="list" class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
        <?php foreach ($items as $item): ?>
          <li data-name="<?php echo $item['name']; ?>" class="flex items-center gap-3 rounded-2xl bg-slate-900 p-3 ring-1 ring-white/5">
            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-slate-800 sm:h-20 sm:w-20">
              <?php if (!empty($item['image'])): ?>
                <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" loading="lazy" class="h-full w-full object-cover" onerror="this.style.visibility='hidden'">
              <?php endif; ?>
            </div>

            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-semibold sm:text-base"><?php echo $item['name']; ?></p>
              <p class="text-sm font-bold text-emerald-300">￥<?php echo number_format($item['price']); ?></p>
              <p class="text-xs <?php echo $item['stock'] <= 0 ? 'text-red-400' : 'text-slate-400'; ?>">
                <?php echo $item['stock'] <= 0 ? 'Sold out' : 'Stock: ' . $item['stock']; ?>
              </p>
            </div>

            <form method="POST" class="shrink-0" onsubmit="return confirm('Remove this item from the menu?');">
              <input type="hidden" name="delete_id" value="<?php echo $item['id']; ?>">
              <button type="submit" aria-label="Remove <?php echo $item['name']; ?>"
                      class="flex h-10 items-center gap-1.5 rounded-lg bg-red-500/10 px-3 text-sm font-semibold text-red-400 transition hover:bg-red-500/20 hover:text-red-300">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.9 12.1A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/></svg>
                <span class="hidden sm:inline">Remove</span>
              </button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
      <p id="none" class="hidden py-12 text-center text-slate-400">No items match your search.</p>
    <?php else: ?>
      <div class="mx-auto mt-10 max-w-sm rounded-2xl bg-slate-900 p-10 text-center ring-1 ring-white/5">
        <p class="text-lg font-semibold">No items on the menu</p>
      </div>
    <?php endif; ?>
  </main>

  <script>
    const search = document.getElementById('search');
    if (search) {
      const rows = document.querySelectorAll('#list li');
      search.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase();
        let shown = 0;
        rows.forEach((li) => {
          const ok = li.dataset.name.toLowerCase().includes(q);
          li.classList.toggle('hidden', !ok);
          if (ok) shown++;
        });
        document.getElementById('none').classList.toggle('hidden', shown > 0);
      });
    }
  </script>
</body>
</html>