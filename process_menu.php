<?php
session_start();
include 'db.php'; // 1. Connect to the database

// 2. Make sure they actually submitted the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: insert_menu.php");
    exit();
}

// 3. Get the data from the form
$name     = trim($_POST['name'] ?? '');
$price    = isset($_POST['price']) ? (int)$_POST['price'] : 0;
$category = trim($_POST['category'] ?? '');
$stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;

// 4. Validate the data
if ($name === '' || $price <= 0 || $category === '') {
    die("Please fill in all fields with valid values.");
}

// 5. Handle the Image Upload
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    die("Error uploading image.");
}

$max_bytes = 2 * 1024 * 1024; // 2MB limit
if ($_FILES['image']['size'] > $max_bytes) {
    die("File size exceeds the limit of 2MB.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime_type = $finfo->file($_FILES['image']['tmp_name']);

$allowed_types = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

if (!array_key_exists($mime_type, $allowed_types)) {
    die("Only JPG, PNG, and WebP images are allowed.");
}

// 6. Create the folder if it doesn't exist
$upload_dir = __DIR__ . '/uploads/images';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// 7. Move the image to the folder
$ext = $allowed_types[$mime_type];
$filename = 'dish_' . bin2hex(random_bytes(8)) . '.' . $ext;
$destination = $upload_dir . '/' . $filename;
$db_image_path = 'uploads/images/' . $filename;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
    die("Failed to save uploaded image.");
}

// 8. Insert into the Database
$sql = "INSERT INTO menu_items (name, price, image, category, stock, is_available) VALUES (?, ?, ?, ?, ?, 1)";
$stmt = $conn->prepare($sql);
// Notice the "sissi" -> s (name) i (price) s (image) s (category) i (stock)
$stmt->bind_param("sissi", $name, $price, $db_image_path, $category, $stock);
// 9. Execute and redirect
if ($stmt->execute()) {
    $stmt->close();
    $_SESSION['success'] = "Menu item added successfully.";
    header("Location: insert_menu.php");
    exit();
} else {
    // If database fails, delete the uploaded image so we don't have junk files
    if (is_file($destination)) {
        unlink($destination);
    }
    $error = $stmt->error;
    $stmt->close();
    die("Error inserting menu item: " . htmlspecialchars($error, ENT_QUOTES, 'UTF-8'));
}
?>