<?php
session_start();
require 'db.php';

// ✅ تأكد أن المستخدم مالك
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] != 'admin') {
    header("Location: login.php");
    exit;
}

$owner_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);

    if (empty($name) || empty($address) || empty($phone)) {
        $error = "❌ يرجى ملء جميع الحقول المطلوبة.";
    } else {
        $stmt = $mysqli->prepare("INSERT INTO pharmacies (owner_id, name, address, phone) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $owner_id, $name, $address, $phone);
        if ($stmt->execute()) {
            $success = "✅ تم إضافة الصيدلية بنجاح!";
            header("refresh:2;url=manage_pharmacies.php");
        } else {
            $error = "⚠️ فشل إضافة الصيدلية.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>➕ إضافة صيدلية جديدة</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans">

<header class="bg-blue-700 p-4 flex justify-between items-center shadow">
  <h1 class="text-2xl font-bold">➕ إضافة صيدلية جديدة</h1>
  <a href="dashboard_admin.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-1 rounded">⬅️ رجوع</a>
</header>

<div class="max-w-md mx-auto mt-10 bg-gray-800 p-6 rounded shadow">
    <?php if($error): ?><p class="bg-red-600 p-2 rounded mb-2 text-center"><?= $error ?></p><?php endif; ?>
    <?php if($success): ?><p class="bg-green-600 p-2 rounded mb-2 text-center"><?= $success ?></p><?php endif; ?>

    <form method="post" class="space-y-4">
        <input type="text" name="name" placeholder="🏥 اسم الصيدلية" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
        <input type="text" name="address" placeholder="📍 عنوان الصيدلية" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
        <input type="text" name="phone" placeholder="📞 رقم الهاتف" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 p-2 rounded">✅ إضافة</button>
    </form>
</div>

</body>
</html>
