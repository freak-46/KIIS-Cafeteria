<?php
session_start();
include 'db.php';
date_default_timezone_set('Asia/Tokyo');

// Only accept the form from cart.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit();
}
if (empty($_SESSION['cart'])) {
    header("Location: menu.php");
    exit();
}

// --- 1. VALIDATE PICKUP TIME ---
$pickup = $_POST['pickup_time'] ?? 'ASAP';

if ($pickup !== 'ASAP') {
    if (!preg_match('/^\d{2}:\d{2}$/', $pickup)) {
        header("Location: cart.php?error=time");
        exit();
    }
    $slot = $pickup . ':00';
$stmt = $conn->prepare("SELECT id FROM pickup_slots WHERE slot_start = ? AND is_active = 1");
    $stmt->bind_param("s", $slot);
    $stmt->execute();
    $valid = $stmt->get_result()->num_rows > 0;

    // slot must exist, be active, and still be in the future
    if (!$valid || $slot <= date('H:i:s')) {
        header("Location: cart.php?error=time");
        exit();
    }
}

// --- 1b. VALIDATE PAYMENT METHOD ---
include 'payment_methods.php';
$payment = $_POST['payment_method'] ?? 'cash';
if (!isset($payment_methods[$payment]) || !$payment_methods[$payment]['enabled']) {
    header("Location: cart.php?error=payment");
    exit();
}

// --- 2. RE-READ PRICES & STOCK FROM DATABASE ---
$stmt = $conn->prepare("SELECT id, name, price, stock FROM menu_items WHERE id = ? AND is_available = 1");
$lines = [];
$total = 0;
$removed = false;

foreach ($_SESSION['cart'] as $item_id => $qty) {
    $item_id = (int)$item_id;
    $qty = max(1, (int)$qty);
    
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row) {
        $db_stock = (int)$row['stock'];
        
        // Safety check: If they somehow bypassed the cart JS, don't let them buy more than stock
        if ($qty > $db_stock) {
            header("Location: cart.php?error=unavailable");
            exit();
        }

        $price = (int)round($row['price']);
        $lines[] = ['id' => $item_id, 'name' => $row['name'], 'price' => $price, 'qty' => $qty];
        $total += $price * $qty;
    } else {
        // Sold out or deleted since it was added
        unset($_SESSION['cart'][$item_id]);
        $removed = true;
    }
}

if ($removed) {
    if (empty($_SESSION['cart'])) unset($_SESSION['cart']);
    header("Location: cart.php?error=unavailable");
    exit();
}
if (empty($lines)) {
    header("Location: menu.php");
    exit();
}

// --- 3. SAVE THE ORDER + GENERATE TOKEN + DEDUCT STOCK (in one transaction) ---
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$today    = date('Y-m-d');
$order_id = null;
$token    = null;

for ($attempt = 0; $attempt < 5 && !$order_id; $attempt++) {
    try {
        $conn->begin_transaction();

              // --- SLOT CAPACITY CHECK ---
              if ($pickup !== 'ASAP') {
                $slot_full = $pickup . ':00';
                // FOR UPDATE locks the row so two students can't take the last spot at once
                $slot_check = $conn->prepare("SELECT id, max_orders, current_orders FROM pickup_slots WHERE slot_start = ? AND is_active = 1 FOR UPDATE");
                $slot_check->bind_param("s", $slot_full);
                $slot_check->execute();
                $slot_row = $slot_check->get_result()->fetch_assoc();
    
                if (!$slot_row || (int)$slot_row['current_orders'] >= (int)$slot_row['max_orders']) {
                    $conn->rollback();
                    header("Location: cart.php?error=time");
                    exit();
                }
    
                // Increment the slot order count
                $slot_update = $conn->prepare("UPDATE pickup_slots SET current_orders = current_orders + 1 WHERE id = ?");
                $slot_update->bind_param("i", $slot_row['id']);
                $slot_update->execute();
            }
        // Next token for today (1, 2, 3 ...)
        $r = $conn->query("SELECT COALESCE(MAX(token_no), 0) + 1 AS next_token FROM orders WHERE order_date = '$today'");
        $token = (int)$r->fetch_assoc()['next_token'];

        // Insert the main order
        $ins = $conn->prepare("INSERT INTO orders (token_no, order_date, pickup_time, total, payment_method) VALUES (?, ?, ?, ?, ?)");
        $ins->bind_param("issis", $token, $today, $pickup, $total, $payment);
        $ins->execute();
        $new_id = $conn->insert_id;

        // Insert items and deduct stock
        $ins_item = $conn->prepare("INSERT INTO order_items (order_id, menu_item_id, name, price, quantity) VALUES (?, ?, ?, ?, ?)");
        $update_stock = $conn->prepare("UPDATE menu_items SET stock = GREATEST(0, stock - ?), is_available = IF(stock - ? <= 0, 0, is_available) WHERE id = ?");
        
        foreach ($lines as $l) {
            // 1. Save order item
            $ins_item->bind_param("iisii", $new_id, $l['id'], $l['name'], $l['price'], $l['qty']);
            $ins_item->execute();

            // 2. Deduct stock
            $update_stock->bind_param("iii", $l['qty'], $l['qty'], $l['id']);
            $update_stock->execute();
        }

        $conn->commit();
        $order_id = $new_id;
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        // 1062 = two students got the same token at the same moment: just try again
        if ($e->getCode() != 1062) {
            break;
        }
    }
}

if (!$order_id) {
    header("Location: cart.php?error=failed");
    exit();
}

// --- 4. CLEAR CART, REMEMBER THIS ORDER FOR THIS STUDENT, SHOW TOKEN ---
unset($_SESSION['cart']);
$_SESSION['my_orders'][] = $order_id;

header("Location: token.php?id=" . $order_id);
exit();
?>