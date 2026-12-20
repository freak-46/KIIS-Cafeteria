<?php
session_start();
include 'db.php';
require 'auth_check.php';

// 1. Handle the "Mark as Ready" button
if (isset($_GET['ready_id'])) {
    $order_id = (int)$_GET['ready_id'];
    $sql = "UPDATE orders SET status = 'ready' WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    header("Location: staff.php");
    exit();
}

// 2. Fetch all pending orders
$sql = "SELECT * FROM orders WHERE status = 'pending' ORDER BY created_at ASC";
$result = $conn->query($sql);


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Dashboard</title>
    <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased p-4 sm:p-8">

    <div class="mx-auto max-w-6xl">
        <header class="mb-8 flex items-center justify-between border-b border-white/10 pb-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-white">Kitchen Dashboard</h1>
                <p class="mt-1 text-slate-400">Live pending orders for the cafeteria.</p>
            </div>
            <div class="flex items-center gap-2 rounded-full bg-emerald-500/10 px-4 py-2 text-sm font-medium text-emerald-400 ring-1 ring-emerald-500/20">
                <span class="relative flex h-2 w-2">
                  <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                  <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                </span>
                Live
            </div>
        </header>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($order = $result->fetch_assoc()): ?>
                    
                    <?php 
                   
                    $token_text = sprintf('%03d', $order['token_no']); 
                    ?>

                    <div class="flex flex-col rounded-2xl bg-slate-900 p-6 ring-1 ring-white/10 border-t-4 border-t-amber-500 shadow-xl">
                        
                        <div class="mb-4 flex items-start justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-amber-500">Pending</p>
                                <!-- Added the semicolon here -->
                                <h2 class="text-4xl font-extrabold text-white">#<?php echo $token_text; ?></h2>
                            </div>
                            <div class="text-right">
                                <p class="text-sm text-slate-400">Ordered at</p>
                                <p class="font-bold"><?php echo date('H:i', strtotime($order['created_at'])); ?></p>
                            </div>
                        </div>

                        <!-- Pickup Time -->
                        <div class="mb-4 inline-flex w-max items-center gap-2 rounded-lg bg-slate-800 px-3 py-1.5 text-sm">
                            <svg class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="font-medium text-slate-200">Pickup: <?php echo htmlspecialchars($order['pickup_time']); ?></span>
                        </div>
                        <!-- Items List -->
                        <div class="mb-6 grow rounded-xl bg-slate-950/50 p-4">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Items to prepare</p>
                            <?php
                            $item_sql = "SELECT oi.quantity, m.name 
                                         FROM order_items oi 
                                         JOIN menu_items m ON oi.menu_item_id = m.id 
                                         WHERE oi.order_id = ?";
                            $item_stmt = $conn->prepare($item_sql);
                            $item_stmt->bind_param("i", $order['id']);
                            $item_stmt->execute();
                            $item_result = $item_stmt->get_result();
                            
                            while($item = $item_result->fetch_assoc()) {
                                echo "<div class='flex justify-between py-1 border-b border-white/5 last:border-0'>";
                                echo "<span class='font-semibold text-slate-200'>" . $item['quantity'] . "x " . htmlspecialchars($item['name']) . "</span>";
                                echo "</div>";
                            }
                            ?>
                        </div>

                        <a href="staff.php?ready_id=<?php echo $order['id']; ?>" 
                           class="block w-full rounded-xl bg-emerald-500 py-3 text-center font-bold text-slate-950 transition hover:bg-emerald-400">
                            Mark as Ready
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-full rounded-2xl border border-dashed border-white/10 bg-slate-900/50 p-12 text-center">
                    <h3 class="text-lg font-bold text-white">No pending orders</h3>
                    <p class="text-slate-400">When a student places an order, it will appear here.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>