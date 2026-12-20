<?php
session_start();
include 'db.php';
require 'auth_check.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Fix $_POST typos
    $open_time  = trim($_POST["open_time"] ?? '');
    $close_time = trim($_POST["close_time"] ?? '');
    $gap   = trim($_POST["gap"] ?? '');

    if ($open_time && $close_time && $gap) {
        // 2. Fix SQL syntax (use backticks for `interval`)
        $sql = "INSERT INTO slot (open_time, close_time, gap) VALUES (?, ?, ?)";
        
        // 3. Use $conn (from db.php) instead of "new mqsqli"
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("sss", $open_time, $close_time, $gap);
            if ($stmt->execute()) {
                $message = "Time slot added successfully!";
            } else {
                $message = "Error: " . $stmt->error;
            }
        } else {
            $message = "Database Error: " . $conn->error;
        }
    } else {
        $message = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slot Input</title>
    <link href="src/output.css" rel="stylesheet">
</head>
<body class="bg-slate-950 text-white p-8">
    <h1 class="text-2xl font-bold mb-4">Create Time Slot</h1>

    <?php if ($message): ?>
        <p class="mb-4 text-emerald-400"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form action="" method="POST" class="space-y-4 max-w-sm">
        <div>
            <label class="block text-sm mb-1">Open Time</label>
            <input type="time" name="open_time" required class="w-full p-2 bg-slate-800 rounded">
        </div>
        <div>
            <label class="block text-sm mb-1">Close Time</label>
            <input type="time" name="close_time" required class="w-full p-2 bg-slate-800 rounded">
        </div>
        <div>
            <label class="block text-sm mb-1">Interval (minutes)</label>
            <input type="number" name="gap" required min="5" class="w-full p-2 bg-slate-800 rounded">
        </div>
        <button type="submit" name="submit" class="w-full bg-emerald-500 text-slate-950 font-bold py-2 rounded">
            Add Time
        </button>
    </form>
</body>
</html>