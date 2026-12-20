<?php
require 'auth_check.php';
include 'db.php';


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - KIIS Express</title>
  <link href="src/output.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-950 p-4 text-slate-100 sm:p-6">
  <div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between rounded-2xl border border-white/10 bg-slate-900 p-5">
      <div>
        <h1 class="text-xl font-bold text-white">KIIS Express Dashboard</h1>
        <p class="text-xs text-slate-400">
          Signed in as <?php echo htmlspecialchars($_SESSION['staff_id'] ?? 'Staff', ENT_QUOTES, 'UTF-8'); ?>
        </p>
      </div>
      <a href="logout.php"
         class="rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-200 hover:bg-slate-700">
        Logout
      </a>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
      <a href="staff.php" class="rounded-2xl border border-white/10 bg-slate-900 p-5 transition hover:border-emerald-500/50">
        <h2 class="font-semibold text-white">Order Monitor</h2>
        <p class="mt-1 text-xs text-slate-400">View incoming tokens and order status.</p>
      </a>

      <a href="insert_menu.php" class="rounded-2xl border border-white/10 bg-slate-900 p-5 transition hover:border-emerald-500/50">
        <h2 class="font-semibold text-white">Add Menu Item</h2>
        <p class="mt-1 text-xs text-slate-400">Create dishes, set prices, and upload photos.</p>
      </a>

      <a href="add_cat.php" class="rounded-2xl border border-white/10 bg-slate-900 p-5 transition hover:border-emerald-500/50">
        <h2 class="font-semibold text-white">Manage Categories</h2>
        <p class="mt-1 text-xs text-slate-400">Add categories like Udon, Rice, or Curry.</p>
      </a>

      
      <a href="generate_slot.php" class="rounded-2xl border border-white/10 bg-slate-900 p-5 transition hover:border-emerald-500/50">
        <h2 class="font-semibold text-white">Pick up Slot</h2>
      </a>

      <a href="remove_menu.php" class="rounded-2xl border border-white/10 bg-slate-900 p-5 transition hover:border-emerald-500/50">
        <h2 class="font-semibold text-white">Manage Menu</h2>
      </a>

        <a href="order_history.php" class="rounded-2xl border border-white/10 bg-slate-900 p-5 transition hover:border-emerald-500/50">
        <h2 class="font-semibold text-white">Order history</h2>
      </a>
    </div>
  </div>
</body>
</html>