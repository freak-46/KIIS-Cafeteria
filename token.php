<?php
session_start();
include 'db.php';
date_default_timezone_set('Asia/Tokyo');

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$id = (int)($_GET['id'] ?? 0);

// A student can only see orders placed from their own session
if (!in_array($id, $_SESSION['my_orders'] ?? [], true)) {
    header("Location: menu.php");
    exit();
}

$stmt = $conn->prepare("SELECT id, token_no, order_date, pickup_time, total, payment_method, payment_status, status FROM orders WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: menu.php");
    exit();
}

// Small JSON endpoint used by the page to check the status every few seconds
if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => $order['status']]);
    exit();
}

$items = [];
$stmt = $conn->prepare("SELECT name, price, quantity FROM order_items WHERE order_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $items[] = $r; }

$status = $order['status'];
$step = ['pending' => 0, 'preparing' => 1, 'ready' => 2, 'completed' => 2][$status] ?? 0;
$is_ready = ($status === 'ready');
$is_done = ($status === 'completed');
$is_cancelled = ($status === 'cancelled');
$token_text = sprintf('%03d', $order['token_no']);
$pickup_label = $order['pickup_time'] === 'ASAP' ? 'As soon as possible' : $order['pickup_time'];

include 'payment_methods.php';
$pay_label = $payment_methods[$order['payment_method']]['label'] ?? ucfirst($order['payment_method']);
$is_paid = ($order['payment_status'] === 'paid');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Token #<?php echo $token_text; ?></title>
    <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">

    <header class="border-b border-white/5 bg-slate-950/80">
        <div class="mx-auto flex max-w-lg items-center justify-between px-4 py-4">
            <a href="index.php" class="inline-flex items-center gap-2 text-sm font-medium text-slate-400 transition hover:text-white">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Menu
            </a>
            <div class="flex items-center gap-2 text-sm text-slate-400">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500 text-xs font-bold text-slate-950">✓</span> Cart
                <span class="mx-1 h-px w-6 bg-emerald-500"></span>
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500 text-xs font-bold text-slate-950">2</span> Token
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-lg px-4 py-8">

        <!-- Status banner -->
        <?php if ($is_ready): ?>
            <div class="mb-6 animate-pulse rounded-2xl bg-emerald-500 px-5 py-4 text-center font-bold text-slate-950 shadow-lg shadow-emerald-500/30">
                🎉 Your order is ready! Show this token at the counter.
            </div>
        <?php elseif ($is_done): ?>
            <div class="mb-6 rounded-2xl bg-slate-800 px-5 py-4 text-center font-semibold text-slate-300">
                ✓ Order completed. Thank you!
            </div>
        <?php elseif ($is_cancelled): ?>
            <div class="mb-6 rounded-2xl bg-red-500/10 px-5 py-4 text-center font-semibold text-red-400 ring-1 ring-red-500/30">
                This order was cancelled. Please ask at the counter.
            </div>
        <?php endif; ?>

        <!-- Token card -->
        <section class="overflow-hidden rounded-3xl bg-slate-900 ring-1 ring-white/5">
            <div class="px-6 pb-6 pt-8 text-center">
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-slate-400">Your token</p>
                <p class="mt-2 font-mono text-8xl font-extrabold tracking-wider <?php echo $is_ready ? 'text-emerald-400' : 'text-white'; ?>">
                    #<?php echo $token_text; ?>
                </p>
                <p class="mt-3 text-slate-400">Pickup: <span class="font-semibold text-slate-200"><?php echo e($pickup_label); ?></span></p>
                <p class="mt-1 text-slate-400">
                    Payment: <span class="font-semibold text-slate-200"><?php echo e($pay_label); ?></span>
                    ·
                    <?php if ($is_paid): ?>
                        <span class="font-semibold text-emerald-400">Paid</span>
                    <?php elseif ($is_cancelled): ?>
                        <span class="text-slate-500">No payment needed</span>
                    <?php else: ?>
                        <span class="font-semibold text-amber-300">Pay ￥<?php echo number_format($order['total']); ?> at the counter</span>
                    <?php endif; ?>
                </p>
            </div>

            <!-- Dashed ticket divider -->
            <div class="relative">
                <div class="absolute -left-3 -top-3 h-6 w-6 rounded-full bg-slate-950"></div>
                <div class="absolute -right-3 -top-3 h-6 w-6 rounded-full bg-slate-950"></div>
                <div class="mx-6 border-t-2 border-dashed border-slate-700"></div>
            </div>

            <!-- Progress -->
            <?php if (!$is_cancelled): ?>
            <div class="px-6 py-6">
                <div class="flex items-center">
                    <?php
                    $steps = ['Received', 'Preparing', 'Ready'];
                    foreach ($steps as $i => $label):
                        $reached = $i <= $step;
                    ?>
                        <div class="flex flex-col items-center">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold <?php echo $reached ? 'bg-emerald-500 text-slate-950' : 'bg-slate-800 text-slate-500'; ?>">
                                <?php echo $reached ? '✓' : ($i + 1); ?>
                            </span>
                            <span class="mt-2 text-xs <?php echo $reached ? 'text-emerald-300' : 'text-slate-500'; ?>"><?php echo $label; ?></span>
                        </div>
                        <?php if ($i < count($steps) - 1): ?>
                            <div class="mx-2 mb-5 h-0.5 flex-1 <?php echo $i < $step ? 'bg-emerald-500' : 'bg-slate-800'; ?>"></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Items -->
            <div class="space-y-2 border-t border-white/5 px-6 py-5 text-sm">
                <?php foreach ($items as $it): ?>
                    <div class="flex justify-between text-slate-300">
                        <span><?php echo (int)$it['quantity']; ?> × <?php echo e($it['name']); ?></span>
                        <span class="tabular-nums">￥<?php echo number_format($it['price'] * $it['quantity']); ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="flex justify-between border-t border-white/10 pt-3 text-base font-bold">
                    <span>Total</span>
                    <span class="tabular-nums text-emerald-400">￥<?php echo number_format($order['total']); ?></span>
                </div>
            </div>
        </section>

        <p class="mt-4 text-center text-xs text-slate-500">Pay at the counter when you pick up. Keep this page open — it updates automatically.</p>

        <a href="index.php" class="mt-6 block rounded-xl bg-slate-900 py-3 text-center font-semibold text-slate-300 ring-1 ring-white/5 transition hover:bg-slate-800">
            Order something else
        </a>
    </main>

    <?php if (!$is_done && !$is_cancelled): ?>
    <script>
        // Check the order status every 5 seconds; reload when it changes
        var currentStatus = <?php echo json_encode($status); ?>;
        setInterval(function () {
            fetch('token.php?id=<?php echo $id; ?>&json=1')
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.status !== currentStatus) {
                        if (data.status === 'ready' && navigator.vibrate) {
                            navigator.vibrate([200, 100, 200]);
                        }
                        window.location.reload();
                    }
                })
                .catch(function () {});
        }, 5000);
    </script>
    <?php endif; ?>
</body>
</html>