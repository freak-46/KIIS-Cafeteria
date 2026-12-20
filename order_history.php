<?php
include 'db.php';
require 'auth_check.php';

date_default_timezone_set('Asia/Tokyo');

/*
 * ASSUMED TABLES (rename here if yours differ):
 *   orders       (id, total, status, created_at)
 *   order_items  (order_id, item_id, quantity, price)
 *   menu_items   (id, name)
 */
$ORDERS_TOTAL_COL = 'total';

// --- 1. PICK THE DAY (defaults to today, ?date=YYYY-MM-DD) ---
$today = date('Y-m-d');
$date  = $_GET['date'] ?? $today;
$dt    = DateTime::createFromFormat('Y-m-d', $date);
if (!$dt || $dt->format('Y-m-d') !== $date) {
    $date = $today;
    $dt   = new DateTime($today);
}
$start = $dt->format('Y-m-d') . ' 00:00:00';
$end   = (clone $dt)->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
$prev  = (clone $dt)->modify('-1 day')->format('Y-m-d');
$next  = (clone $dt)->modify('+1 day')->format('Y-m-d');
$is_today = ($date === $today);

$db_error = null;
$orders   = [];
$lines    = [];

// --- 2. FETCH ORDERS FOR THAT DAY ---
$stmt = $conn->prepare("SELECT id, `$ORDERS_TOTAL_COL` AS total, status, created_at FROM orders WHERE created_at >= ? AND created_at < ? ORDER BY created_at DESC");
if (!$stmt) {
    $db_error = $conn->error;
} else {
    $stmt->bind_param('ss', $start, $end);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $orders[(int)$r['id']] = [
            'id'     => (int)$r['id'],
            'total'  => (float)$r['total'],
            'status' => strtolower((string)$r['status']),
            'time'   => date('H:i', strtotime($r['created_at'])),
            'items'  => [],
        ];
    }
    $stmt->close();

    // --- 3. FETCH ITEMS OF THOSE ORDERS ---
    if ($orders) {
        $stmt = $conn->prepare("SELECT oi.order_id, oi.quantity, oi.price, m.name
                                FROM order_items oi
                                JOIN orders o ON o.id = oi.order_id
                                LEFT JOIN menu_items m ON m.id = oi.menu_item_id
                                WHERE o.created_at >= ? AND o.created_at < ?");
        if ($stmt) {
            $stmt->bind_param('ss', $start, $end);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $oid = (int)$r['order_id'];
                if (!isset($orders[$oid])) continue;
                $orders[$oid]['items'][] = [
                    'name'  => htmlspecialchars($r['name'] ?? 'Removed item', ENT_QUOTES, 'UTF-8'),
                    'qty'   => (int)$r['quantity'],
                    'price' => (float)$r['price'],
                ];
            }
            $stmt->close();
        } else {
            $db_error = $conn->error;
        }
    }
}

// --- 4. SUMMARY (cancelled orders are not counted) ---
$revenue = 0;
$counted = 0;
$items_sold = 0;
$top = [];
foreach ($orders as $o) {
    if ($o['status'] === 'cancelled' || $o['status'] === 'canceled') continue;
    $counted++;
    $revenue += $o['total'];
    foreach ($o['items'] as $it) {
        $items_sold += $it['qty'];
        $top[$it['name']] = ($top[$it['name']] ?? 0) + $it['qty'];
    }
}
arsort($top);
$top = array_slice($top, 0, 3, true);

function status_class($s) {
    switch ($s) {
        case 'completed': case 'picked_up': case 'done': return 'bg-emerald-500/10 text-emerald-400 ring-emerald-500/30';
        case 'ready':     return 'bg-sky-500/10 text-sky-400 ring-sky-500/30';
        case 'pending': case 'preparing': return 'bg-amber-500/10 text-amber-400 ring-amber-500/30';
        case 'cancelled': case 'canceled': return 'bg-red-500/10 text-red-400 ring-red-500/30';
        default: return 'bg-slate-800 text-slate-300 ring-white/10';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order History</title>
  <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">

  <header class="sticky top-0 z-30 border-b border-white/5 bg-slate-950/90 backdrop-blur-lg">
    <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3 sm:px-6">
      <div class="flex items-center gap-2">
        <span class="rounded-lg bg-emerald-500 px-2 py-0.5 font-serif text-xl font-bold text-slate-950">KIIS</span>
        <span class="text-sm font-medium tracking-wide text-slate-300">Order history</span>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-5xl px-4 pb-16 pt-6 sm:px-6">

    <!-- DAY PICKER -->
    <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <h1 class="font-serif text-3xl font-bold"><?php echo $dt->format('M j, Y'); ?></h1>
        <p class="mt-1 text-sm text-slate-400"><?php echo $dt->format('l'); ?><?php echo $is_today ? ' · Today' : ''; ?></p>
      </div>

      <form method="GET" class="flex flex-wrap items-center gap-2">
        <a href="?date=<?php echo $prev; ?>" aria-label="Previous day" class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-900 text-lg text-slate-300 ring-1 ring-white/10 transition hover:text-white hover:ring-emerald-500/50">&larr;</a>
        <input type="date" name="date" value="<?php echo $date; ?>" max="<?php echo $today; ?>" onchange="this.form.submit()" aria-label="Pick a day" class="h-11 rounded-xl bg-slate-900 px-3 text-base text-slate-100 ring-1 ring-white/10 [color-scheme:dark] focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <?php if ($is_today): ?>
          <span aria-hidden="true" class="flex h-11 w-11 cursor-not-allowed items-center justify-center rounded-xl bg-slate-900 text-lg text-slate-600 ring-1 ring-white/5">&rarr;</span>
        <?php else: ?>
          <a href="?date=<?php echo $next; ?>" aria-label="Next day" class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-900 text-lg text-slate-300 ring-1 ring-white/10 transition hover:text-white hover:ring-emerald-500/50">&rarr;</a>
        <?php endif; ?>
        <a href="order_history.php" class="flex h-11 items-center rounded-xl px-4 text-sm font-bold transition <?php echo $is_today ? 'bg-slate-800 text-slate-500' : 'bg-emerald-500 text-slate-950 hover:bg-emerald-400'; ?>">Today</a>
      </form>
    </section>

    <?php if ($db_error): ?>
      <div role="alert" class="mt-5 rounded-xl bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/30">
        Database error: <?php echo htmlspecialchars($db_error); ?><br>
        Check the table and column names at the top of this file.
      </div>
    <?php endif; ?>

    <!-- SUMMARY -->
    <section class="mt-6 grid grid-cols-3 gap-3">
      <div class="rounded-2xl bg-slate-900 p-3 ring-1 ring-white/5 sm:p-4">
        <p class="text-xs text-slate-400">Orders</p>
        <p class="mt-1 text-xl font-bold sm:text-2xl"><?php echo $counted; ?></p>
      </div>
      <div class="rounded-2xl bg-slate-900 p-3 ring-1 ring-white/5 sm:p-4">
        <p class="text-xs text-slate-400">Items sold</p>
        <p class="mt-1 text-xl font-bold sm:text-2xl"><?php echo $items_sold; ?></p>
      </div>
      <div class="rounded-2xl bg-slate-900 p-3 ring-1 ring-white/5 sm:p-4">
        <p class="text-xs text-slate-400">Revenue</p>
        <p class="mt-1 text-xl font-bold text-emerald-300 sm:text-2xl">￥<?php echo number_format($revenue); ?></p>
      </div>
    </section>

    <?php if ($top): ?>
      <p class="mt-4 text-sm text-slate-400">
        Top items:
        <?php
          $parts = [];
          foreach ($top as $name => $qty) $parts[] = '<span class="font-semibold text-slate-200">' . $name . '</span> ×' . $qty;
          echo implode(' · ', $parts);
        ?>
      </p>
    <?php endif; ?>

    <!-- ORDERS -->
    <section class="mt-6">
      <?php if ($orders): ?>
        <ul class="space-y-3">
          <?php foreach ($orders as $o): ?>
            <li>
              <details class="group rounded-2xl bg-slate-900 ring-1 ring-white/5 transition open:ring-emerald-500/30">
                <summary class="flex cursor-pointer list-none items-center gap-3 p-4 [&::-webkit-details-marker]:hidden">
                  <div class="min-w-0 flex-1">
                    <p class="font-semibold">Order #<?php echo $o['id']; ?> <span class="font-normal text-slate-400">· <?php echo $o['time']; ?></span></p>
                    <p class="mt-0.5 truncate text-sm text-slate-400"><?php echo count($o['items']); ?> item<?php echo count($o['items']) === 1 ? '' : 's'; ?></p>
                  </div>
                  <span class="rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 <?php echo status_class($o['status']); ?>"><?php echo htmlspecialchars($o['status'] ?: 'unknown'); ?></span>
                  <span class="w-20 text-right font-bold text-emerald-300 sm:w-24">￥<?php echo number_format($o['total']); ?></span>
                  <svg class="h-4 w-4 shrink-0 text-slate-500 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="border-t border-white/5 px-4 pb-4 pt-3">
                  <?php if ($o['items']): ?>
                    <ul class="space-y-1.5 text-sm">
                      <?php foreach ($o['items'] as $it): ?>
                        <li class="flex justify-between gap-3">
                          <span class="min-w-0 truncate text-slate-200"><?php echo $it['name']; ?> <span class="text-slate-500">×<?php echo $it['qty']; ?></span></span>
                          <span class="shrink-0 text-slate-400">￥<?php echo number_format($it['price'] * $it['qty']); ?></span>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php else: ?>
                    <p class="text-sm text-slate-500">No item details.</p>
                  <?php endif; ?>
                </div>
              </details>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php elseif (!$db_error): ?>
        <div class="mx-auto mt-10 max-w-sm rounded-2xl bg-slate-900 p-10 text-center ring-1 ring-white/5">
          <p class="text-lg font-semibold">No orders on this day</p>
          <p class="mt-1 text-sm text-slate-400">Try another date.</p>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>