<?php
session_start();
include 'db.php';

$my_orders = $_SESSION['my_orders'] ?? [];

if (empty($my_orders)) {
    header("Location: index.php");
    exit();
}

// Fetch all orders for this session
$placeholders = implode(',', array_fill(0, count($my_orders), '?'));
$types = str_repeat('i', count($my_orders));

$stmt = $conn->prepare("SELECT id, token_no, status, created_at FROM orders WHERE id IN ($placeholders) ORDER BY id DESC");
$stmt->bind_param($types, ...$my_orders);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - KIIS Express</title>
    <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">

    <header class="sticky top-0 z-30 border-b border-white/5 bg-slate-950/85 backdrop-blur-lg">
        <div class="mx-auto flex max-w-4xl items-center justify-between px-4 py-4 sm:px-6">
            <a href="index.php" class="flex items-center gap-2 text-sm font-medium text-slate-400 hover:text-white transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Back to Menu
            </a>
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-emerald-500 px-2 py-0.5 font-serif text-xl font-bold text-slate-950">KIIS</span>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <h1 class="text-3xl font-bold font-serif mb-6">My Orders</h1>
        
        <div class="grid gap-4 sm:grid-cols-2">
            <?php while($row = $result->fetch_assoc()): 
                $status = strtolower($row['status']);
                $is_ready = ($status === 'ready');
                $is_done = ($status === 'completed');
                $is_cancelled = ($status === 'cancelled');
                
                // Colors based on status
                if ($is_ready) {
                    $badge_class = 'bg-emerald-500 text-slate-950';
                    $ring_class = 'ring-emerald-500/50';
                } elseif ($is_done) {
                    $badge_class = 'bg-slate-700 text-slate-300';
                    $ring_class = 'ring-white/10';
                } elseif ($is_cancelled) {
                    $badge_class = 'bg-red-500/20 text-red-400';
                    $ring_class = 'ring-red-500/30';
                } else {
                    $badge_class = 'bg-amber-500/20 text-amber-400';
                    $ring_class = 'ring-amber-500/30';
                }
            ?>
                <a href="token.php?id=<?php echo $row['id']; ?>" class="group block rounded-2xl bg-slate-900 p-5 ring-1 <?php echo $ring_class; ?> transition hover:-translate-y-1 hover:shadow-lg">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <p class="text-xs text-slate-400 uppercase tracking-wider font-semibold">Token</p>
                            <p class="text-4xl font-mono font-bold text-white group-hover:text-emerald-400 transition">
                                #<?php echo sprintf('%03d', $row['token_no']); ?>
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider <?php echo $badge_class; ?>">
                            <?php echo $status; ?>
                        </span>
                    </div>
                    <div class="mt-4 flex items-center justify-between text-sm text-slate-400">
                        <span>Order #<?php echo $row['id']; ?></span>
                        <span><?php echo date('h:i A', strtotime($row['created_at'])); ?></span>
                    </div>
                </a>
            <?php endwhile; ?>
        </div>

        <?php if ($result->num_rows === 0): ?>
            <div class="text-center mt-10 p-10 bg-slate-900 rounded-2xl ring-1 ring-white/5">
                <p class="text-slate-400">No orders found in this session.</p>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>