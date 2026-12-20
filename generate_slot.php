<?php
session_start();
include 'db.php';
require 'auth_check.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $open_time  = $_POST['open_time'] ?? '';
    $close_time = $_POST['close_time'] ?? '';
    $duration   = (int)($_POST['duration'] ?? '');
    $max_orders = (int)($_POST['max_orders'] ?? 20);

    if ($open_time && $close_time && $duration > 0 && $max_orders > 0) {
        $start = strtotime($open_time);
        $end   = strtotime($close_time);

        if ($start >= $end) {
            $message = "Close time must be after open time.";
        } else {
            // 1. Save the rule (optional)
            $rule_stmt = $conn->prepare("INSERT INTO slot_rules (open_time, close_time, duration, max_orders) VALUES (?, ?, ?, ?)");
            $rule_stmt->bind_param("ssii", $open_time, $close_time, $duration, $max_orders);
            $rule_stmt->execute();

            // 2. Generate the slots
            $slot_stmt = $conn->prepare("INSERT IGNORE INTO pickup_slots (slot_start, slot_end, max_orders, current_orders) VALUES (?, ?, ?, 0)");
            
            $current = $start;
            $count = 0;

            while ($current < $end) {
                $slot_end_ts = $current + ($duration * 60);
                
                // Stop if the slot would go past close time
                if ($slot_end_ts > $end) {
                    break;
                }

                $slot_start_str = date('H:i:s', $current);
                $slot_end_str   = date('H:i:s', $slot_end_ts);

                $slot_stmt->bind_param("ssi", $slot_start_str, $slot_end_str, $max_orders);
                $slot_stmt->execute();
                $count++;

                $current = $slot_end_ts;
            }

            $message = "Generated $count slots successfully!";
        }
    } else {
        $message = "Please fill in all fields correctly.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generate Time Slots</title>
    <link href="src/output.css" rel="stylesheet">
</head>
<body class="bg-slate-950 text-white p-8 min-h-screen">
    <div class="max-w-md mx-auto bg-slate-900 p-6 rounded-2xl ring-1 ring-white/10">
        <h1 class="text-2xl font-bold mb-4">Generate Time Slots</h1>

        <?php if ($message): ?>
            <div class="mb-4 rounded-xl bg-emerald-500/10 p-3 text-sm text-emerald-400">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm mb-1">Open Time</label>
                    <input type="time" name="open_time" required class="w-full p-3 bg-slate-800 rounded-xl">
                </div>
                <div>
                    <label class="block text-sm mb-1">Close Time</label>
                    <input type="time" name="close_time" required class="w-full p-3 bg-slate-800 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm mb-1">Duration (min)</label>
                    <input type="number" name="duration" value="30" min="5" required class="w-full p-3 bg-slate-800 rounded-xl">
                </div>
                <div>
                    <label class="block text-sm mb-1">Max Orders</label>
                    <input type="number" name="max_orders" value="20" min="1" required class="w-full p-3 bg-slate-800 rounded-xl">
                </div>
            </div>
            <button type="submit" class="w-full bg-emerald-500 text-slate-950 font-bold py-3 rounded-xl">
                Generate Slots
            </button>
        </form>
    </div>
</body>
</html>