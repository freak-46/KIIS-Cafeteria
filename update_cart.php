<?php
session_start();

if (isset($_POST['item_id']) && isset($_POST['change'])) {
    $item_id = (int)$_POST['item_id'];
    $change = (int)$_POST['change']; // +1 or -1

    if (isset($_SESSION['cart'][$item_id])) {
        $_SESSION['cart'][$item_id] += $change;

        // If quantity drops to 0 or below, remove it
        if ($_SESSION['cart'][$item_id] <= 0) {
            unset($_SESSION['cart'][$item_id]);
        }
    }
}
// We don't need to echo anything because JS will reload the page.
?>