<?php
session_start();
include 'db.php';

// --- 1. HANDLE DELETE (must be at the top) ---
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];

    if (isset($_SESSION['cart'][$delete_id])) {
        unset($_SESSION['cart'][$delete_id]);
    }
    if (empty($_SESSION['cart'])) {
        unset($_SESSION['cart']);
    }

    header("Location: cart.php");
    exit();
}

// --- 2. LOAD CART ITEMS ---
$cart_empty = !isset($_SESSION['cart']) || empty($_SESSION['cart']);
$items = [];
$total_price = 0;
$total_qty = 0;

if (!$cart_empty) {
    $stmt = $conn->prepare("SELECT name, price, image FROM menu_items WHERE id = ?");
    foreach ($_SESSION['cart'] as $item_id => $quantity) {
        $item_id = (int)$item_id;
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();

        if ($item) {
            $item['id'] = $item_id;
            $item['qty'] = (int)$quantity;
            $item['line_total'] = $item['price'] * $quantity;
            $total_price += $item['line_total'];
            $total_qty += $quantity;
            $items[] = $item;
        }
    }
    if (empty($items)) {
        $cart_empty = true;
    }
}

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

include 'payment_methods.php';

// --- PICKUP TIME SLOTS (managed by the owner in the admin dashboard) ---
date_default_timezone_set('Asia/Tokyo');
$now = date('H:i:s');
$slots = [];
$slot_result = $conn->query("SELECT id, slot_start, slot_end, max_orders, current_orders FROM pickup_slots WHERE is_active = 1 ORDER BY slot_start ASC");
if ($slot_result) {
    while ($s = $slot_result->fetch_assoc()) {
        if ($s['slot_start'] > $now) {
            $slots[] = [
                'time'  => $s['slot_start'],
                'max'   => (int)$s['max_orders'],
                'cur'   => (int)$s['current_orders'],
                'full'  => ((int)$s['current_orders'] >= (int)$s['max_orders'])
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart</title>
    <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">

    <!-- Top bar -->
    <header class="sticky top-0 z-20 border-b border-white/5 bg-slate-950/80 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
            <a href="index.php" class="group inline-flex items-center gap-2 text-sm font-medium text-slate-400 transition hover:text-white">
                <svg class="h-4 w-4 transition group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Back to menu
            </a>
            <div class="flex items-center gap-2 text-sm text-slate-400">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500 text-xs font-bold text-slate-950">1</span> Cart
                <span class="mx-1 h-px w-6 bg-slate-700"></span>
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-800 text-xs font-bold">2</span> Token
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">

    <?php if ($cart_empty): ?>

        <!-- EMPTY STATE -->
        <div class="mx-auto mt-16 max-w-md text-center">
            <div class="mx-auto mb-6 flex h-24 w-24 items-center justify-center rounded-full bg-slate-900 ring-1 ring-white/10">
                <svg class="h-11 w-11 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
            </div>
            <h1 class="text-2xl font-bold">Your cart is empty</h1>
            <p class="mt-2 text-slate-400">Looks like you haven't added anything yet. Pick something tasty from the menu.</p>
            <a href="index.php" class="mt-8 inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-6 py-3 font-semibold text-slate-950 shadow-lg shadow-emerald-500/20 transition hover:bg-emerald-400">
                Browse the menu
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

    <?php else: ?>

        <div class="mb-8">
            <h1 class="text-3xl font-bold tracking-tight">Your Order</h1>
            <p class="mt-1 text-slate-400"><?php echo $total_qty; ?> item<?php echo $total_qty > 1 ? 's' : ''; ?> ready for pickup</p>
        </div>

        <?php
        $errors = [
            'time'        => 'That pickup time is no longer available. Please choose another one.',
            'unavailable' => 'An item in your cart just sold out and was removed. Please check your order.',
            'payment'     => 'That payment method is not available yet. Please choose another one.',
            'failed'      => 'Something went wrong while placing your order. Please try again.',
        ];
        if (isset($_GET['error'], $errors[$_GET['error']])): ?>
            <div class="mb-6 rounded-xl bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/30">
                <?php echo e($errors[$_GET['error']]); ?>
            </div>
        <?php endif; ?>

        <div class="grid gap-8 lg:grid-cols-3">

            <!-- ITEMS -->
            <section class="space-y-4 lg:col-span-2">
                <?php foreach ($items as $item): ?>
                    <article id="item-<?php echo $item['id']; ?>" class="flex flex-col gap-4 rounded-2xl bg-slate-900 p-4 ring-1 ring-white/5 transition hover:ring-white/10 sm:flex-row sm:items-center">

                        <!-- Image + name -->
                        <div class="flex flex-1 items-center gap-4">
                            <img src="<?php echo e($item['image']); ?>" alt="<?php echo e($item['name']); ?>"
                                 class="h-20 w-20 shrink-0 rounded-xl bg-slate-800 object-cover shadow-md"
                                 onerror="this.style.visibility='hidden'">
                            <div class="min-w-0">
                                <h3 class="truncate text-lg font-semibold"><?php echo e($item['name']); ?></h3>
                                <p class="text-sm text-slate-400">￥<?php echo number_format($item['price']); ?> each</p>
                            </div>
                        </div>

                        <!-- Controls -->
                        <div class="flex items-center justify-between gap-4 sm:justify-end sm:gap-6">

                            <div class="flex items-center rounded-xl bg-slate-800 p-1 ring-1 ring-white/5">
                                <button type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, -1, this)"
                                        aria-label="Decrease quantity"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-lg font-bold text-slate-300 transition hover:bg-slate-700 hover:text-white active:scale-95">&minus;</button>
                                <span class="w-9 text-center font-semibold tabular-nums"><?php echo $item['qty']; ?></span>
                                <button type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, 1, this)"
                                        aria-label="Increase quantity"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-lg font-bold text-slate-300 transition hover:bg-slate-700 hover:text-white active:scale-95">&plus;</button>
                            </div>

                            <span class="min-w-[84px] text-right text-lg font-bold tabular-nums text-emerald-400">
                                ￥<?php echo number_format($item['line_total']); ?>
                            </span>

                            <a href="cart.php?delete_id=<?php echo $item['id']; ?>"
                               onclick="return confirm('Remove this item from your cart?');"
                               aria-label="Remove <?php echo e($item['name']); ?>"
                               class="rounded-lg p-2 text-slate-500 transition hover:bg-red-500/10 hover:text-red-400">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <!-- SUMMARY / CHECKOUT -->
            <aside class="lg:col-span-1">
                <form action="checkout.php" method="POST" class="space-y-6 rounded-2xl bg-slate-900 p-6 ring-1 ring-white/5 lg:sticky lg:top-24">

                    <h2 class="text-xl font-bold">Order Summary</h2>

                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between text-slate-400">
                            <dt>Items (<?php echo $total_qty; ?>)</dt>
                            <dd class="tabular-nums">￥<?php echo number_format($total_price); ?></dd>
                        </div>
                        <div class="flex justify-between text-slate-400">
                            <dt>Service fee</dt>
                            <dd class="text-emerald-400">Free</dd>
                        </div>
                        <div class="flex items-baseline justify-between border-t border-white/10 pt-4">
                            <dt class="text-base font-semibold text-white">Total</dt>
                            <dd class="text-2xl font-bold tabular-nums text-emerald-400">￥<?php echo number_format($total_price); ?></dd>
                        </div>
                    </dl>

                    <fieldset>
                        <legend class="mb-3 text-sm font-semibold text-slate-300">Pickup time</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <!-- Fixed option: always available -->
                            <label class="col-span-2 cursor-pointer">
                                <input type="radio" name="pickup_time" value="ASAP" class="peer sr-only" checked>
                                <span class="block rounded-xl bg-slate-800 px-3 py-3 text-center text-sm font-medium text-slate-300 ring-1 ring-white/5 transition hover:bg-slate-700 peer-checked:bg-emerald-500/15 peer-checked:text-emerald-300 peer-checked:ring-2 peer-checked:ring-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400">
                                    As soon as possible
                                </span>
                            </label>

                            <!-- Time slots from the database -->
                            <?php foreach ($slots as $slot): 
    $label = substr($slot['time'], 0, 5);
    $left = $slot['max'] - $slot['cur'];
?>
    <label class="<?php echo $slot['full'] ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'; ?>">
        <input type="radio" name="pickup_time" value="<?php echo e($label); ?>" class="peer sr-only" <?php echo $slot['full'] ? 'disabled' : ''; ?>>
        <span class="block rounded-xl bg-slate-800 px-3 py-2 text-center text-sm font-medium text-slate-300 ring-1 ring-white/5 transition hover:bg-slate-700 peer-checked:bg-emerald-500/15 peer-checked:text-emerald-300 peer-checked:ring-2 peer-checked:ring-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400">
            <?php echo e($label); ?>
            <span class="block text-[10px] <?php echo $slot['full'] ? 'text-red-400 font-bold' : 'text-slate-500'; ?>">
                <?php echo $slot['full'] ? 'FULL' : "$left left"; ?>
            </span>
        </span>
    </label>
<?php endforeach; ?>

                            <?php if (empty($slots)): ?>
                                <p class="col-span-2 text-center text-xs text-slate-500">No scheduled time slots left today.</p>
                            <?php endif; ?>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-3 text-sm font-semibold text-slate-300">Payment method</legend>
                        <div class="space-y-2">
                            <?php foreach ($payment_methods as $key => $pm): ?>
                                <label class="block <?php echo $pm['enabled'] ? 'cursor-pointer' : 'cursor-not-allowed'; ?>">
                                    <input type="radio" name="payment_method" value="<?php echo e($key); ?>" class="peer sr-only"
                                           <?php echo $pm['enabled'] ? '' : 'disabled'; ?> <?php echo $key === 'cash' ? 'checked' : ''; ?>>
                                    <span class="flex items-center gap-3 rounded-xl px-4 py-3 ring-1 transition
                                        <?php echo $pm['enabled']
                                            ? 'bg-slate-800 ring-white/5 hover:bg-slate-700 peer-checked:bg-emerald-500/15 peer-checked:ring-2 peer-checked:ring-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400'
                                            : 'bg-slate-800/40 ring-white/5 opacity-50'; ?>">
                                        <span class="text-2xl"><?php echo $pm['icon']; ?></span>
                                        <span class="flex-1">
                                            <span class="block text-sm font-semibold text-slate-200"><?php echo e($pm['label']); ?></span>
                                            <span class="block text-xs text-slate-400"><?php echo e($pm['desc']); ?></span>
                                        </span>
                                        <?php if (!$pm['enabled']): ?>
                                            <span class="rounded-full bg-slate-700 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Soon</span>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <button type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 py-4 font-bold text-slate-950 shadow-lg shadow-emerald-500/20 transition hover:bg-emerald-400 active:scale-[0.99]">
                        Confirm &amp; Get Token
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </button>

                    <p class="text-center text-xs text-slate-500">Pay at the counter when you pick up your order.</p>
                </form>
            </aside>
        </div>

    <?php endif; ?>
    </main>

    <script>
    function updateQuantity(itemId, change, btn) {
        // Disable the buttons in this row while the request runs
        var row = document.getElementById('item-' + itemId);
        if (row) {
            row.classList.add('opacity-60', 'pointer-events-none');
        }

        fetch('update_cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'item_id=' + itemId + '&change=' + change
        })
        .then(function (response) { return response.text(); })
        .then(function () { window.location.reload(); })
        .catch(function () {
            if (row) row.classList.remove('opacity-60', 'pointer-events-none');
            alert('Could not update the cart. Please try again.');
        });
    }
    </script>

</body>
</html>