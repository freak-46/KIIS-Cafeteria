<?php
session_start();
include 'db.php';

// --- 1. CART LOGIC ---
function cart_count() {
    return isset($_SESSION['cart']) ? (int)array_sum($_SESSION['cart']) : 0;
}

function json_reply($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

if (isset($_POST['add_to_cart'])) {
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'fetch') {
        header("Location: index.php");
        exit();
    }

    $item_id  = (int)($_POST['item_id'] ?? 0);
    $quantity = max(1, min(99, (int)($_POST['quantity'] ?? 1)));

    $stmt = $conn->prepare("SELECT stock FROM menu_items WHERE id = ? AND is_available = 1");
    $stmt->bind_param('i', $item_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        json_reply(['ok' => false, 'message' => 'This item is not available.']);
    }

    $stock   = (int)$row['stock'];
    $in_cart = (int)($_SESSION['cart'][$item_id] ?? 0);

    if ($stock <= 0) {
        json_reply(['ok' => false, 'message' => 'Sorry, this item is sold out.']);
    }
    if ($in_cart + $quantity > $stock) {
        $left = max(0, $stock - $in_cart);
        $msg  = $left > 0 ? "You can add only $left more." : "All available stock is already in your cart.";
        json_reply(['ok' => false, 'message' => $msg]);
    }

    $_SESSION['cart'][$item_id] = $in_cart + $quantity;
    json_reply(['ok' => true, 'count' => cart_count()]);
}

$cart_count = cart_count();

// --- 2. CATEGORY LOGIC ---
if (!isset($_GET['category'])) {
    header("Location: index.php");
    exit();
}

$selected_category = strtolower(trim($_GET['category']));
$cat_title = htmlspecialchars(ucfirst($selected_category), ENT_QUOTES, 'UTF-8');
$cat_safe  = htmlspecialchars($selected_category, ENT_QUOTES, 'UTF-8');

$sql = "SELECT id, name, price, image, stock FROM menu_items WHERE is_available = 1 AND LOWER(category) = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $selected_category);
$stmt->execute();
$result = $stmt->get_result();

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

// --- 3. FETCH CATEGORIES ---
$categories = [];
$cat_result = $conn->query("SELECT name FROM categories ORDER BY name ASC");
if ($cat_result) {
    while ($c = $cat_result->fetch_assoc()) {
        if (strtolower($c['name']) === 'recommend') continue;
        $categories[] = $c['name'];
    }
}

$item_total = count($items);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#f7f6f2">
  <title>KIIS Express - <?php echo $cat_title; ?></title>
  <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-dvh">

  <a href="#main" class="sr-only z-50 rounded-lg bg-ink px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to menu</a>

  <!-- ============ HEADER ============ -->
  <header class="sticky top-0 z-30 border-b border-line bg-surface/90 backdrop-blur-lg">
    <div class="mx-auto flex h-14 max-w-[1280px] items-center gap-3 px-4 md:h-16 md:px-6 xl:px-8">

      <a href="index.php" class="flex shrink-0 items-center gap-2 rounded-lg" aria-label="KIIS Cafeteria home">
        <span class="rounded-lg bg-accent px-2 py-0.5 font-display text-xl font-bold text-white">KIIS</span>
        <span class="text-sm font-medium text-muted min-[420px]:inline">Cafeteria</span>
      </a>

      <!-- Desktop / tablet primary nav -->
      <nav aria-label="Primary" class="ml-4 hidden items-center gap-1 md:flex">
        <a href="index.php" aria-current="page"
           class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-semibold text-muted transition hover:bg-bg hover:text-ink aria-[current=page]:bg-accent-soft aria-[current=page]:text-accent-strong">Menu</a>
        <a href="my_order.php"
           class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-semibold text-muted transition hover:bg-bg hover:text-ink">My Orders</a>
      </nav>

      <div class="ml-auto flex min-w-0 items-center gap-2">
        <!-- Mobile: current category + drawer trigger -->
        <button type="button" id="open-cats" aria-haspopup="dialog" aria-controls="cats-drawer"
                class="inline-flex h-11 min-w-0 items-center gap-2 rounded-xl border border-line bg-surface px-3 text-sm font-semibold text-ink transition hover:bg-bg md:hidden">
          <span class="truncate"><?php echo $cat_title; ?></span>
          <svg class="size-4 shrink-0 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>

        <!-- Tablet / desktop cart -->
        <a href="cart.php"
           class="relative hidden h-11 items-center gap-2 rounded-xl bg-accent px-4 text-sm font-semibold text-white transition hover:bg-accent-strong md:inline-flex">
          <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
          Cart
          <span class="cart-badge flex h-5 min-w-5 items-center justify-center rounded-full bg-white px-1.5 text-xs font-bold tabular-nums text-accent-strong transition-transform <?php echo $cart_count > 0 ? '' : 'hidden'; ?>"><?php echo $cart_count; ?></span>
        </a>
      </div>
    </div>

    <!-- Tablet category chips (md to xl) -->
    <div class="hidden border-t border-line md:block xl:hidden">
      <nav aria-label="Categories" class="mx-auto max-w-[1280px] px-6">
        <ul id="chips" class="-mx-1 flex gap-2 overflow-x-auto px-1 py-2.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
          <li class="shrink-0">
            <a href="index.php" data-nav
               class="inline-flex h-10 items-center rounded-full border border-line bg-surface px-4 text-sm font-semibold text-muted transition hover:bg-bg hover:text-ink">Recommended</a>
          </li>
          <?php foreach ($categories as $cat):
            $is_active = $selected_category === strtolower($cat); ?>
            <li class="shrink-0">
              <a href="menu.php?category=<?php echo urlencode($cat); ?>" data-nav
                 <?php echo $is_active ? 'data-active aria-current="page"' : ''; ?>
                 class="inline-flex h-10 items-center rounded-full border px-4 text-sm font-semibold transition <?php echo $is_active ? 'border-accent bg-accent text-white' : 'border-line bg-surface text-muted hover:bg-bg hover:text-ink'; ?>">
                <?php echo ucfirst(htmlspecialchars($cat)); ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </div>
  </header>

  <!-- ============ LAYOUT ============ -->
  <div id="layout" data-sidebar="open"
       class="group/layout mx-auto max-w-[1280px] px-4 pb-28 pt-6 md:px-6 md:pb-12 xl:grid xl:grid-cols-[13rem_minmax(0,1fr)] xl:gap-10 xl:px-8 xl:data-[sidebar=closed]:grid-cols-1">

    <!-- Desktop sidebar (collapsible) -->
    <aside id="sidebar" class="hidden xl:block xl:group-data-[sidebar=closed]/layout:hidden">
      <nav aria-label="Categories" class="sticky top-24">
        <p class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-muted">Categories</p>
        <ul class="space-y-1">
          <li>
            <a href="index.php" data-nav
               class="flex h-11 items-center rounded-xl px-3 text-sm font-semibold text-muted transition hover:bg-surface hover:text-ink">Recommended</a>
          </li>
          <?php foreach ($categories as $cat):
            $is_active = $selected_category === strtolower($cat); ?>
            <li>
              <a href="menu.php?category=<?php echo urlencode($cat); ?>" data-nav
                 <?php echo $is_active ? 'aria-current="page"' : ''; ?>
                 class="flex h-11 items-center rounded-xl px-3 text-sm font-semibold transition <?php echo $is_active ? 'bg-accent-soft text-accent-strong' : 'text-muted hover:bg-surface hover:text-ink'; ?>">
                <?php echo ucfirst(htmlspecialchars($cat)); ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </aside>

    <!-- ============ MAIN ============ -->
    <main id="main" class="min-w-0">
      <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
          <p class="text-sm font-semibold text-accent">Menu</p>
          <h1 class="font-display text-h1 font-bold"><?php echo $cat_title; ?></h1>
          <p id="count" class="mt-1 text-sm text-muted tabular-nums" aria-live="polite">
            <?php echo $item_total; ?> item<?php echo $item_total === 1 ? '' : 's'; ?> available
          </p>
        </div>

        <button type="button" id="toggle-sidebar" aria-controls="sidebar" aria-expanded="true"
                class="hidden h-11 items-center gap-2 rounded-xl border border-line bg-surface px-4 text-sm font-semibold text-ink transition hover:bg-bg xl:inline-flex">
          <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/></svg>
          <span id="toggle-label">Hide categories</span>
        </button>
      </div>

      <?php if (!empty($items)): ?>
        <ul id="grid" role="list" class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5 xl:grid-cols-3 xl:group-data-[sidebar=closed]/layout:grid-cols-4">
          <?php foreach ($items as $it):
            $stock = $it['stock'];
            $sold  = $stock <= 0;
            $low   = !$sold && $stock <= 5;

            if ($sold) {
                $stock_text  = 'Sold out';
                $stock_color = 'text-error';
                $dot_color   = 'bg-error';
            } elseif ($low) {
                $stock_text  = "Only $stock left";
                $stock_color = 'text-warning';
                $dot_color   = 'bg-warning';
            } else {
                $stock_text  = "In stock: $stock";
                $stock_color = 'text-success';
                $dot_color   = 'bg-success';
            }
          ?>
            <li>
              <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-card transition duration-200 hover:-translate-y-0.5 hover:border-accent/40 hover:shadow-card-hover">

                <div class="media skeleton relative aspect-[16/10] w-full overflow-hidden">
                  <!-- fallback glyph sits under the photo; visible only if the image fails -->
                  <div class="absolute inset-0 flex items-center justify-center text-muted/40" aria-hidden="true">
                    <svg class="size-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
                  </div>
                  <img src="<?php echo $it['image']; ?>" alt="<?php echo $it['name']; ?>" loading="lazy" width="640" height="400"
                       class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105 <?php echo $sold ? 'opacity-40 grayscale' : ''; ?>"
                       onload="this.parentNode.classList.remove('skeleton')"
                       onerror="this.parentNode.classList.remove('skeleton');this.remove()">
                  <?php if ($sold): ?>
                    <span class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 whitespace-nowrap rounded-full bg-ink px-4 py-1.5 text-xs font-bold tracking-wide text-white">SOLD OUT</span>
                  <?php endif; ?>
                  <span class="absolute right-3 top-3 rounded-full bg-surface px-3 py-1 text-sm font-bold tabular-nums text-ink shadow-card">
                    ¥<?php echo number_format($it['price']); ?>
                  </span>
                </div>

                <div class="flex grow flex-col p-4">
                  <h2 class="line-clamp-2 text-h2 font-semibold"><?php echo $it['name']; ?></h2>

                  <p class="mb-4 mt-1.5 flex items-center gap-2 text-sm font-semibold tabular-nums <?php echo $stock_color; ?>">
                    <span class="size-2 shrink-0 rounded-full <?php echo $dot_color; ?>" aria-hidden="true"></span>
                    <?php echo $stock_text; ?>
                  </p>

                  <form method="POST" action="menu.php?category=<?php echo urlencode($selected_category); ?>" class="add-form mt-auto" data-stock="<?php echo $stock; ?>" novalidate>
                    <input type="hidden" name="item_id" value="<?php echo $it['id']; ?>">
                    <input type="hidden" name="quantity" value="1" class="qty-input">
                    <input type="hidden" name="add_to_cart" value="1">

                    <div class="flex items-center gap-2">
                      <div role="group" aria-label="Quantity for <?php echo $it['name']; ?>"
                           class="flex shrink-0 items-center rounded-xl border border-line bg-bg p-0.5 <?php echo $sold ? 'opacity-50' : ''; ?>">
                        <button type="button" data-step="-1" aria-label="Decrease quantity" <?php echo $sold ? 'disabled' : ''; ?>
                                class="flex size-11 items-center justify-center rounded-lg text-xl font-semibold transition hover:bg-surface disabled:cursor-not-allowed">&minus;</button>
                        <span class="qty-label w-9 text-center text-base font-semibold tabular-nums" aria-live="polite">1</span>
                        <button type="button" data-step="1" aria-label="Increase quantity" <?php echo $sold ? 'disabled' : ''; ?>
                                class="flex size-11 items-center justify-center rounded-lg text-xl font-semibold transition hover:bg-surface disabled:cursor-not-allowed">&plus;</button>
                      </div>

                      <button type="submit" <?php echo $sold ? 'disabled' : ''; ?>
                              class="add-btn inline-flex h-12 min-w-0 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold transition active:scale-[.98] aria-busy:opacity-80 <?php echo $sold ? 'cursor-not-allowed bg-line text-muted' : 'bg-accent text-white hover:bg-accent-strong'; ?>">
                        <svg class="spinner hidden size-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                        <span class="add-text truncate"><?php echo $sold ? 'Sold out' : 'Add to cart'; ?></span>
                      </button>
                    </div>

                    <p class="field-error mt-3 hidden rounded-lg bg-error-soft px-3 py-2 text-sm font-medium text-error" role="alert"></p>
                  </form>
                </div>
              </article>
            </li>
          <?php endforeach; ?>
        </ul>

        <!-- Loading skeleton (shown while navigating between categories) -->
        <ul id="grid-skeleton" hidden aria-hidden="true" class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5 xl:grid-cols-3 xl:group-data-[sidebar=closed]/layout:grid-cols-4">
          <?php for ($i = 0; $i < 6; $i++): ?>
            <li class="overflow-hidden rounded-2xl border border-line bg-surface">
              <div class="skeleton aspect-[16/10] w-full"></div>
              <div class="space-y-3 p-4">
                <div class="skeleton h-5 w-3/4 rounded-md"></div>
                <div class="skeleton h-4 w-1/3 rounded-md"></div>
                <div class="skeleton mt-4 h-12 w-full rounded-xl"></div>
              </div>
            </li>
          <?php endfor; ?>
        </ul>
      <?php else: ?>
        <!-- Empty state -->
        <div class="mx-auto mt-6 max-w-md rounded-3xl border border-dashed border-line bg-surface px-6 py-12 text-center">
          <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-accent-soft text-accent" aria-hidden="true">
            <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
          </div>
          <h2 class="mt-4 text-h2 font-semibold">No items found</h2>
          <p class="mt-1 text-sm text-muted">Nothing in &ldquo;<?php echo $cat_safe; ?>&rdquo; is available right now. Try another category.</p>
          <a href="index.php" class="mt-6 inline-flex h-12 items-center rounded-xl bg-accent px-6 text-sm font-semibold text-white transition hover:bg-accent-strong">Back to menu</a>
        </div>
      <?php endif; ?>
    </main>
  </div>

  <!-- ============ MOBILE BOTTOM NAV ============ -->
  <nav aria-label="Main" class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-lg md:hidden">
    <ul class="mx-auto grid max-w-md grid-cols-3">
      <li>
        <a href="index.php" aria-current="page" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-accent-strong">
          <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V20h5v-5h4v5h5V9.5"/></svg>
          Menu
        </a>
      </li>
      <li>
        <a href="my_order.php" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
          <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 12h6M9 16h4"/></svg>
          My Orders
        </a>
      </li>
      <li>
        <a href="cart.php" class="relative flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
          <span class="relative">
            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
            <span class="cart-badge absolute -right-3 -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1.5 text-[11px] font-bold tabular-nums text-white transition-transform <?php echo $cart_count > 0 ? '' : 'hidden'; ?>"><?php echo $cart_count; ?></span>
          </span>
          Cart
        </a>
      </li>
    </ul>
  </nav>

  <!-- ============ CATEGORY DRAWER (mobile) ============ -->
  <dialog id="cats-drawer" class="sheet" aria-labelledby="cats-title">
    <div class="flex items-center justify-between border-b border-line px-5 py-3">
      <h2 id="cats-title" class="text-h2 font-semibold">Categories</h2>
      <button type="button" id="close-cats" aria-label="Close categories"
              class="flex size-11 items-center justify-center rounded-xl text-muted transition hover:bg-bg hover:text-ink">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>
    <nav aria-label="Categories" class="max-h-[60dvh] overflow-y-auto p-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
      <ul class="space-y-1">
        <li>
          <a href="index.php" data-nav class="flex min-h-12 items-center rounded-xl px-4 text-base font-semibold text-muted transition hover:bg-bg hover:text-ink">Recommended</a>
        </li>
        <?php foreach ($categories as $cat):
          $is_active = $selected_category === strtolower($cat); ?>
          <li>
            <a href="menu.php?category=<?php echo urlencode($cat); ?>" data-nav
               <?php echo $is_active ? 'aria-current="page"' : ''; ?>
               class="flex min-h-12 items-center justify-between rounded-xl px-4 text-base font-semibold transition <?php echo $is_active ? 'bg-accent-soft text-accent-strong' : 'text-muted hover:bg-bg hover:text-ink'; ?>">
              <?php echo ucfirst(htmlspecialchars($cat)); ?>
              <?php if ($is_active): ?>
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
              <?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </dialog>

  <!-- ============ TOAST ============ -->
  <div class="pointer-events-none fixed inset-x-0 bottom-20 z-50 flex justify-center px-4 md:bottom-6" role="status" aria-live="polite">
    <div id="toast" class="translate-y-2 rounded-xl bg-ink px-5 py-3 text-sm font-medium text-white opacity-0 shadow-toast transition duration-300"></div>
  </div>

  <script>
    (() => {
      const $  = (s, r = document) => r.querySelector(s);
      const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

      // ---------- Active chip into view ----------
      const activeChip = $('#chips [data-active]');
      if (activeChip) activeChip.scrollIntoView({ inline: 'center', block: 'nearest' });

      // ---------- Cart badge + toast ----------
      const badges = $$('.cart-badge');
      const toast  = $('#toast');
      let toastTimer;

      function setCartCount(n) {
        badges.forEach((b) => {
          b.textContent = n;
          b.classList.toggle('hidden', n <= 0);
          b.classList.add('scale-125');
          setTimeout(() => b.classList.remove('scale-125'), 200);
        });
      }

      function showToast(msg) {
        toast.textContent = msg;
        toast.classList.remove('opacity-0', 'translate-y-2');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('opacity-0', 'translate-y-2'), 2000);
      }

      // ---------- Category drawer (native <dialog>: focus trap + Esc built in) ----------
      const drawer = $('#cats-drawer');
      const openBtn = $('#open-cats');
      if (drawer && openBtn) {
        openBtn.addEventListener('click', () => drawer.showModal());
        $('#close-cats').addEventListener('click', () => drawer.close());
        drawer.addEventListener('click', (e) => { if (e.target === drawer) drawer.close(); }); // backdrop click
      }

      // ---------- Desktop sidebar collapse ----------
      const layout = $('#layout');
      const toggle = $('#toggle-sidebar');
      const toggleLabel = $('#toggle-label');

      function setSidebar(open) {
        layout.dataset.sidebar = open ? 'open' : 'closed';
        toggle.setAttribute('aria-expanded', String(open));
        toggleLabel.textContent = open ? 'Hide categories' : 'Show categories';
      }
      try { if (localStorage.getItem('kiis-sidebar') === 'closed') setSidebar(false); } catch (_) {}
      toggle.addEventListener('click', () => {
        const open = layout.dataset.sidebar !== 'open';
        setSidebar(open);
        try { localStorage.setItem('kiis-sidebar', open ? 'open' : 'closed'); } catch (_) {}
      });

      // ---------- Skeleton while switching category ----------
      const grid = $('#grid');
      const skeleton = $('#grid-skeleton');
      const count = $('#count');
      const countText = count.textContent;

      function setLoading(on) {
        if (!grid || !skeleton) return;
        grid.hidden = on;
        skeleton.hidden = !on;
        count.textContent = on ? 'Loading…' : countText;
      }
      $$('[data-nav]').forEach((a) => a.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0 || a.getAttribute('aria-current')) return;
        setLoading(true);
      }));
      window.addEventListener('pageshow', (e) => { if (e.persisted) setLoading(false); });

      // ---------- Add-to-cart forms ----------
      $$('.add-form').forEach((form) => {
        const input   = $('.qty-input', form);
        const label   = $('.qty-label', form);
        const btn     = $('.add-btn', form);
        const text    = $('.add-text', form);
        const spinner = $('.spinner', form);
        const error   = $('.field-error', form);
        const max     = Math.max(1, Math.min(99, parseInt(form.dataset.stock, 10) || 1));
        let busy = false;

        const setQty = (n) => { input.value = n; label.textContent = n; };
        const setError = (msg) => {
          error.textContent = msg || '';
          error.classList.toggle('hidden', !msg);
        };

        $$('[data-step]', form).forEach((b) => b.addEventListener('click', () => {
          const next = parseInt(input.value, 10) + parseInt(b.dataset.step, 10);
          setError(next > max ? `Only ${max} available.` : '');
          setQty(Math.max(1, Math.min(max, next)));
        }));

        form.addEventListener('submit', async (e) => {
          e.preventDefault();
          if (busy || btn.disabled) return;
          busy = true;
          setError('');
          btn.setAttribute('aria-busy', 'true');
          spinner.classList.remove('hidden');
          text.textContent = 'Adding…';
          const qty = input.value;

          try {
            const r = await fetch(window.location.pathname + window.location.search, {
              method: 'POST',
              headers: { 'X-Requested-With': 'fetch' },
              body: new FormData(form)
            });
            const data = await r.json();

            if (!data.ok) {
              setError(data.message || 'Could not add to cart.');
              text.textContent = 'Add to cart';
            } else {
              setCartCount(data.count);
              showToast(`Added ${qty} to cart`);
              setQty(1);
              text.textContent = 'Added ✓';
              setTimeout(() => { text.textContent = 'Add to cart'; }, 1400);
            }
          } catch (err) {
            console.error('Fetch error:', err);
            setError('Something went wrong. Please try again.');
            text.textContent = 'Add to cart';
          } finally {
            busy = false;
            btn.removeAttribute('aria-busy');
            spinner.classList.add('hidden');
          }
        });
      });
    })();
  </script>
</body>
</html>