<?php
session_start();
include 'db.php';

// --- 1. CART LOGIC (unchanged) ---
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
        $msg  = $left > 0
            ? "You can add only $left more."
            : "All available stock is already in your cart.";
        json_reply(['ok' => false, 'message' => $msg]);
    }

    $_SESSION['cart'][$item_id] = $in_cart + $quantity;

    json_reply(['ok' => true, 'count' => cart_count()]);
}

$cart_count = cart_count();

// --- 2. FETCH RECOMMENDED ITEMS ---
$sql = "SELECT id, name, price, image, stock FROM menu_items WHERE is_available = 1 AND LOWER(category) = 'recommend'";
$result = $conn->query($sql);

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>KIIS Express — Recommended</title>
  <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-dvh overflow-x-clip bg-cream font-sans text-ink antialiased">

  <!-- ================= HEADER ================= -->
  <header class="sticky top-0 z-40 border-b border-line bg-cream/90 backdrop-blur-lg">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">

      <!-- Mobile: drawer trigger -->
      <button id="menu-toggle" type="button" aria-label="Open menu" aria-haspopup="dialog" aria-controls="drawer"
              class="icon-btn md:hidden">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
      </button>

      <a href="index.php" class="mr-auto flex min-h-11 items-center gap-2">
        <span class="rounded-lg bg-accent px-2.5 py-0.5 font-display text-lg font-bold text-white">KIIS</span>
        <span class="text-sm font-medium text-ink-muted min-[420px]:inline">Cafeteria</span>
      </a>

      <!-- Desktop nav (max 5 links) -->
      <nav aria-label="Primary" class="hidden md:block">
        <ul class="flex items-center gap-1">
          <li><a href="index.php" aria-current="page" class="nav-pill nav-pill-active">Recommended</a></li>
          <li><a href="my_order.php" class="nav-pill">My Orders</a></li>
          <li> <a href="cart.php" aria-label="Cart" class="icon-btn relative ">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
        <span class="cart-badge absolute -right-1.5 -top-1.5 h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[11px] font-bold text-white ring-2 ring-cream <?php echo $cart_count > 0 ? 'flex' : 'hidden'; ?>"><?php echo $cart_count; ?></span>
      </a></li>
        </ul>
      </nav>

    </div>


  </header>

  <!-- ================= DRAWER (focus-trapped, Esc to close) ================= -->
  <div id="overlay" class="pointer-events-none fixed inset-0 z-50 bg-stone-900/45 opacity-0 backdrop-blur-sm transition-opacity duration-200"></div>
  <nav id="drawer" role="dialog" aria-modal="true" aria-label="Menu" tabindex="-1" inert
       class="fixed inset-y-0 left-0 z-[60] flex w-72 max-w-[85vw] -translate-x-full flex-col overflow-y-auto border-r border-line bg-surface p-6 transition-transform duration-300 ease-out motion-reduce:transition-none">
    <div class="mb-8 flex items-center justify-between">
      <span class="flex items-center gap-2">
        <span class="rounded-lg bg-accent px-2 py-0.5 font-display text-base font-bold text-white">KIIS</span>
        <span class="text-sm text-ink-muted">Cafeteria</span>
      </span>
      <button id="menu-close" type="button" aria-label="Close menu" class="icon-btn">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>

    <p class="mb-3 px-3 text-xs font-bold tracking-widest text-ink-muted uppercase">Categories</p>
    <div class="flex flex-col gap-0.5">
      <a href="index.php" class="flex min-h-12 items-center rounded-xl bg-accent-soft px-3 text-sm font-semibold text-accent">Recommended</a>
      <?php foreach ($categories as $cat): ?>
        <a href="menu.php?category=<?php echo urlencode(strtolower($cat)); ?>" class="flex min-h-12 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-surface-2">
          <?php echo ucfirst(htmlspecialchars($cat)); ?>
        </a>
      <?php endforeach; ?>
    </div>
  </nav>

  <!-- ================= MAIN ================= -->
  <main class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">

    <!-- HERO: primary CTA message above the fold -->
    <section class="mt-4 rounded-2xl border border-line bg-surface-2 p-6 sm:p-10"
             style="background-image: radial-gradient(120% 160% at 85% -20%, rgba(15,118,110,.14), transparent 55%);">
      <p class="text-xs font-bold tracking-[0.16em] text-accent uppercase sm:text-sm">Order ahead · Skip the line</p>
      <h1 class="mt-2 font-display text-[clamp(1.75rem,1.2rem+3vw,3rem)] leading-tight font-bold">おすすめメニュー</h1>
      <p class="mt-2 text-sm text-ink-muted sm:text-base"><?php echo count($items); ?> items today</p>
    </section>

    <!-- ITEMS -->
    <section aria-label="Recommended items" class="pt-6">

      <!-- Skeleton state: shown only when ?preview=skeleton (demo), or reuse this markup for client-fetched pages -->
      <div id="skeleton-grid" class="hidden grid-cols-1 gap-4 min-[420px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4" aria-hidden="true">
        <?php for ($i = 0; $i < 4; $i++): ?>
          <div class="overflow-hidden rounded-2xl border border-line bg-surface">
            <div class="skeleton aspect-[4/3] rounded-none"></div>
            <div class="space-y-3 p-4">
              <div class="skeleton h-4 w-3/5"></div>
              <div class="skeleton h-4 w-2/5"></div>
              <div class="skeleton h-12 w-full rounded-xl"></div>
            </div>
          </div>
        <?php endfor; ?>
      </div>

      <?php if (!empty($items)): ?>
        <div id="menu-grid" class="grid grid-cols-1 gap-4 min-[420px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
          <?php foreach ($items as $it):
            $stock = $it['stock'];
            $sold  = $stock <= 0;
            $low   = !$sold && $stock <= 5;

            if ($sold)      { $stock_text = 'Sold out';         $stock_color = 'text-danger';  $dot_color = 'bg-danger';  }
            elseif ($low)   { $stock_text = "Only $stock left"; $stock_color = 'text-warning'; $dot_color = 'bg-warning'; }
            else            { $stock_text = "In stock: $stock"; $stock_color = 'text-success'; $dot_color = 'bg-success'; }
          ?>
            <article class="group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-line bg-surface transition duration-300 hover:-translate-y-1 hover:shadow-soft hover:border-accent/40 motion-reduce:hover:translate-y-0">

              <div class="relative aspect-[4/3] overflow-hidden bg-surface-2">
                <img src="<?php echo $it['image']; ?>" alt="<?php echo $it['name']; ?>" loading="lazy"
                     class="h-full w-full object-cover transition duration-500 group-hover:scale-105 motion-reduce:group-hover:scale-100 <?php echo $sold ? 'opacity-40 grayscale' : ''; ?>"
                     onerror="this.style.visibility='hidden'">
                <?php if ($sold): ?>
                  <span class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-stone-900/90 px-4 py-1.5 text-xs font-bold tracking-widest text-red-300">SOLD OUT</span>
                <?php endif; ?>
              </div>

              <div class="flex grow flex-col gap-2 p-4">
                <h2 class="line-clamp-2 min-h-10 text-sm leading-snug font-semibold sm:text-base"><?php echo $it['name']; ?></h2>

                <p class="text-lg font-bold text-accent tabular-nums">¥<?php echo number_format($it['price']); ?></p>

                <p class="flex items-center gap-1.5 text-xs font-semibold <?php echo $stock_color; ?>">
                  <span class="h-2 w-2 shrink-0 rounded-full <?php echo $dot_color; ?>"></span>
                  <?php echo $stock_text; ?>
                </p>

                <form action="javascript:void(0);" class="add-form mt-auto flex flex-col gap-2" data-stock="<?php echo $stock; ?>">
                  <input type="hidden" name="item_id" value="<?php echo $it['id']; ?>">
                  <input type="hidden" name="quantity" value="1" class="qty-input">
                  <input type="hidden" name="add_to_cart" value="1">

                  <div class="flex items-center justify-between rounded-xl border border-line bg-surface-2 p-1 <?php echo $sold ? 'pointer-events-none opacity-50' : ''; ?>">
                    <button type="button" data-step="-1" aria-label="Decrease quantity"
                            class="flex h-11 w-11 items-center justify-center rounded-lg text-lg font-bold text-ink transition hover:bg-surface disabled:opacity-40"
                            <?php echo $sold ? 'disabled' : ''; ?>>&minus;</button>
                    <span class="qty-label text-sm font-semibold tabular-nums">1</span>
                    <button type="button" data-step="1" aria-label="Increase quantity"
                            class="flex h-11 w-11 items-center justify-center rounded-lg text-lg font-bold text-ink transition hover:bg-surface disabled:opacity-40"
                            <?php echo $sold ? 'disabled' : ''; ?>>&plus;</button>
                  </div>

                  <button type="submit" class="add-text btn-primary <?php echo $sold ? 'pointer-events-none' : ''; ?>" <?php echo $sold ? 'disabled' : ''; ?>>
                    <?php echo $sold ? 'Sold Out' : 'Add to Cart'; ?>
                  </button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <!-- Empty state -->
        <div class="mx-auto mt-10 max-w-sm rounded-2xl border border-dashed border-line bg-surface p-10 text-center">
          <p class="text-lg font-semibold">Nothing on the menu right now</p>
          <p class="mt-2 text-sm text-ink-muted">Check back soon — the kitchen updates daily.</p>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <!-- ================= FOOTER (clears mobile bottom nav) ================= -->
  <footer class="border-t border-line pb-28 md:pb-8">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <p class="text-sm text-ink-muted">© 2026 KIIS Cafeteria · Made fresh daily</p>
    </div>
  </footer>

  <!-- ================= MOBILE BOTTOM NAV (core app actions) ================= -->
  <nav aria-label="Quick actions" class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-line bg-surface/95 pt-1.5 backdrop-blur-lg md:hidden pb-[max(6px,env(safe-area-inset-bottom))]">
    <a href="index.php" class="relative flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-accent">
      <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
      Home
    </a>
    <a href="<?php echo $categories ? 'menu.php?category=' . urlencode(strtolower($categories[0])) : 'index.php'; ?>" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-ink-muted">
      <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 8.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
      Menu
    </a>
    <a href="my_order.php" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-ink-muted">
      <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
      Orders
    </a>
    <a href="cart.php" class="relative flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-ink-muted">
      <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
      Cart
      <span class="cart-badge absolute top-0.5 right-[calc(50%-22px)] h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white <?php echo $cart_count > 0 ? 'flex' : 'hidden'; ?>"><?php echo $cart_count; ?></span>
    </a>
  </nav>

  <!-- ================= TOAST ================= -->
  <div id="toast" role="status" aria-live="polite"
       class="pointer-events-none fixed bottom-24 left-1/2 z-[70] w-max max-w-[90vw] -translate-x-1/2 translate-y-2 rounded-xl bg-stone-800 px-5 py-3 text-center text-sm font-semibold text-emerald-300 opacity-0 ring-1 ring-emerald-500/30 transition duration-300 md:bottom-6"></div>

  <script>
    /* ============ Drawer: focus trap, Esc, overlay ============ */
    const drawer  = document.getElementById('drawer');
    drawer.inert = true;
    const overlay = document.getElementById('overlay');
    const menuToggle = document.getElementById('menu-toggle');
    let lastFocused = null;

    function setMenu(open) {
      if (open) {
        lastFocused = document.activeElement;
        drawer.inert = false;
        drawer.classList.remove('-translate-x-full');
        overlay.classList.remove('pointer-events-none', 'opacity-0');
        document.body.style.overflow = 'hidden';
        drawer.focus();
      } else {
        drawer.classList.add('-translate-x-full');
        drawer.inert = true;
        overlay.classList.add('pointer-events-none', 'opacity-0');
        document.body.style.overflow = '';
        if (lastFocused) lastFocused.focus();
      }
    }
    menuToggle.addEventListener('click', () => setMenu(true));
    document.getElementById('menu-close').addEventListener('click', () => setMenu(false));
    overlay.addEventListener('click', () => setMenu(false));
    document.addEventListener('keydown', (e) => {
      if (drawer.classList.contains('-translate-x-full')) return;
      if (e.key === 'Escape') setMenu(false);
      if (e.key === 'Tab') {
        const f = drawer.querySelectorAll('a[href], button:not([disabled])');
        const first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });

    /* ============ Skeleton preview (?preview=skeleton) ============ */
    if (new URLSearchParams(location.search).get('preview') === 'skeleton') {
      const sk = document.getElementById('skeleton-grid');
      const grid = document.getElementById('menu-grid');
      if (sk && grid) {
        sk.classList.remove('hidden'); sk.classList.add('grid');
        grid.classList.add('hidden');
        setTimeout(() => { sk.classList.add('hidden'); sk.classList.remove('grid'); grid.classList.remove('hidden'); }, 900);
      }
    }

    /* ============ Cart badge + toast (updates header AND bottom nav) ============ */
    const badges = document.querySelectorAll('.cart-badge');
    const toast = document.getElementById('toast');
    let toastTimer;

    function setCartCount(n) {
      badges.forEach(b => {
        b.textContent = n;
        b.classList.toggle('hidden', n <= 0);
        b.classList.toggle('flex', n > 0);
        b.classList.add('scale-125');
        setTimeout(() => b.classList.remove('scale-125'), 200);
      });
    }

    function showToast(msg, isError = false) {
      toast.textContent = msg;
      toast.classList.toggle('text-emerald-300', !isError);
      toast.classList.toggle('text-red-300', isError);
      toast.classList.remove('opacity-0', 'translate-y-2');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => toast.classList.add('opacity-0', 'translate-y-2'), 2200);
    }

    /* ============ Add-to-cart (server-authoritative, unchanged) ============ */
    document.querySelectorAll('.add-form').forEach((form) => {
      const input = form.querySelector('.qty-input');
      const label = form.querySelector('.qty-label');
      const btn   = form.querySelector('.add-text');
      const max   = Math.min(99, Math.max(1, parseInt(form.dataset.stock, 10)));

      function setQty(n) { input.value = n; label.textContent = n; }

      form.querySelectorAll('[data-step]').forEach((b) => {
        b.addEventListener('click', () => {
          const next = parseInt(input.value, 10) + parseInt(b.dataset.step, 10);
          if (next > max) showToast('Only ' + max + ' available', true);
          setQty(Math.max(1, Math.min(max, next)));
        });
      });

      form.addEventListener('submit', (e) => {
        e.preventDefault();
        btn.disabled = true;
        const qty = input.value;
        const original = btn.textContent;

        fetch(window.location.pathname, {
          method: 'POST',
          headers: { 'X-Requested-With': 'fetch' },
          body: new FormData(form)
        })
        .then((r) => r.json())
        .then((data) => {
          if (!data.ok) { showToast(data.message || 'Could not add to cart', true); return; }
          setCartCount(data.count);
          showToast('✓ Added ' + qty + ' to cart');
          setQty(1);
          btn.textContent = 'Added!';
          setTimeout(() => { btn.textContent = original; }, 1200);
        })
        .catch((err) => {
          console.error('Fetch error:', err);
          showToast('Error adding to cart. Please try again.', true);
        })
        .finally(() => { btn.disabled = false; });
      });
    });
  </script>
</body>
</html>