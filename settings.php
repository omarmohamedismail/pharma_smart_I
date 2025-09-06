<?php
session_start();
require 'db.php';

// ✅ تأكد أن المستخدم مالك
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] != 'admin') {
    header("Location: login.php");
    exit;
}

$owner_id = $_SESSION['user_id'];
$message = "";

/* 🟢 جلب بيانات المالك */
$stmt = $mysqli->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* 🟢 جلب بيانات الصيدلية الخاصة بالمالك */
$stmt_ph = $mysqli->prepare("SELECT id, name, address, logo FROM pharmacies WHERE owner_id = ?");
$stmt_ph->bind_param("i", $owner_id);
$stmt_ph->execute();
$pharmacy = $stmt_ph->get_result()->fetch_assoc();

/* 🟢 تحديث بيانات الحساب */
if (isset($_POST['update_account'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($username === "" || $email === "") {
        $message = "⚠️ يرجى إدخال جميع الحقول المطلوبة";
    } else {
        if ($password !== "") {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("UPDATE users SET username=?, email=?, password=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $email, $hashed, $owner_id);
        } else {
            $stmt = $mysqli->prepare("UPDATE users SET username=?, email=? WHERE id=?");
            $stmt->bind_param("ssi", $username, $email, $owner_id);
        }
        $stmt->execute();
        $message = "✅ تم تحديث بيانات الحساب";
    }
}

/* 🟢 تحديث بيانات الصيدلية */
if (isset($_POST['update_pharmacy'])) {
    $ph_name = trim($_POST['pharmacy_name']);
    $ph_address = trim($_POST['pharmacy_address']);
    $logo_path = $pharmacy['logo'];

    // رفع الشعار إذا تم اختياره
    if (!empty($_FILES['logo']['name'])) {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) mkdir($upload_dir);
        $file_name = time() . "_" . basename($_FILES['logo']['name']);
        $target = $upload_dir . $file_name;
        move_uploaded_file($_FILES['logo']['tmp_name'], $target);
        $logo_path = $target;
    }

    $stmt = $mysqli->prepare("UPDATE pharmacies SET name=?, address=?, logo=? WHERE owner_id=?");
    $stmt->bind_param("sssi", $ph_name, $ph_address, $logo_path, $owner_id);
    $stmt->execute();

    $message = "✅ تم تحديث بيانات الصيدلية";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title> الإعدادات</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans min-h-screen">

<header class="bg-blue-700 p-4 flex justify-between items-center">
  <h1 class="text-2xl font-bold"> الإعدادات</h1>
  <a href="dashboard_admin.php" class="bg-gray-600 hover:bg-gray-700 px-3 py-1 rounded">⬅️ عودة</a>
</header>

<div class="max-w-4xl mx-auto p-6 space-y-6">

<?php if ($message): ?>
<div class="p-3 bg-green-600 rounded"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- 🟢 تحديث بيانات الحساب -->
<section class="bg-gray-800 p-6 rounded shadow">
<h2 class="text-xl font-semibold mb-4"> بيانات الحساب</h2>
<form method="post" class="space-y-4">
  <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" placeholder="اسم المستخدم" class="w-full p-2 rounded text-black" required>
  <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" placeholder="البريد الإلكتروني" class="w-full p-2 rounded text-black" required>
  <input type="password" name="password" placeholder="كلمة المرور الجديدة (اتركه فارغًا إذا لا تريد التغيير)" class="w-full p-2 rounded text-black">
  <button name="update_account" class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded"> تحديث الحساب</button>
</form>
</section>

<!-- 🟢 تحديث بيانات الصيدلية -->
<section class="bg-gray-800 p-6 rounded shadow">
<h2 class="text-xl font-semibold mb-4"> بيانات الصيدلية</h2>
<form method="post" enctype="multipart/form-data" class="space-y-4">
  <input type="text" name="pharmacy_name" value="<?= htmlspecialchars($pharmacy['name']) ?>" placeholder="اسم الصيدلية" class="w-full p-2 rounded text-black" required>
  <input type="text" name="pharmacy_address" value="<?= htmlspecialchars($pharmacy['address']) ?>" placeholder="عنوان الصيدلية" class="w-full p-2 rounded text-black" required>

  <label> شعار الصيدلية:</label>
  <?php if (!empty($pharmacy['logo'])): ?>
    <img src="<?= $pharmacy['logo'] ?>" alt="Logo" class="h-16 mb-2 rounded shadow">
  <?php endif; ?>
  <input type="file" name="logo" class="w-full p-2 bg-gray-100 text-black rounded">

  <button name="update_pharmacy" class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded"> تحديث بيانات الصيدلية</button>
</form>
</section>

</div>
</body>
</html>
