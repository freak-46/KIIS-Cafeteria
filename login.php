<?php
session_start();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = trim($_POST['staff_id'] ?? '');
    $pass     = $_POST['password'] ?? '';

    if ($staff_id === "kiisstaff" && $pass === "Kiis2060") {
        session_regenerate_id(true);
        $_SESSION['staff_logged_in'] = true;
        $_SESSION['staff_id'] = $staff_id;
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Invalid ID or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Login - KIIS Express</title>
  <link href="src/output.css" rel="stylesheet">
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-950 p-4 text-slate-100">
  <form method="POST" class="w-full max-w-sm space-y-4 rounded-2xl border border-white/10 bg-slate-900 p-6 shadow-xl">
    <h1 class="text-xl font-bold text-white">KIIS Express Admin Login</h1>

    <?php if ($error !== ''): ?>
      <p class="rounded-xl border border-red-500/40 bg-red-500/10 px-3 py-2 text-sm text-red-300">
        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
      </p>
    <?php endif; ?>

    <div>
      <label for="staff_id" class="mb-1 block text-sm text-slate-300">Staff ID</label>
      <input id="staff_id" type="text" name="staff_id" required autocomplete="username"
             class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
    </div>

    <div>
      <label for="password" class="mb-1 block text-sm text-slate-300">Password</label>
      <input id="password" type="password" name="password" required autocomplete="current-password"
             class="w-full rounded-xl border border-slate-700 bg-slate-800 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
    </div>


    <button type="submit"
            class="w-full rounded-xl bg-emerald-600 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500">
      Sign In to Dashboard
    </button>
  </form>
</body>
</html>