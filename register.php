<?php
session_start();
require 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $pharmacy_name = trim($_POST['pharmacy_name']);
    $pharmacy_count = intval($_POST['pharmacy_count']);

    if (empty($username) || empty($email) || empty($phone) || empty($password) || empty($pharmacy_name)) {
        $error = "❌ يرجى ملء جميع الحقول المطلوبة.";
    } else {
        // ✅ تحقق من عدم تكرار اسم المستخدم
        $check = $mysqli->prepare("SELECT id FROM users WHERE username=?");
        $check->bind_param("s", $username);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "⚠️ اسم المستخدم موجود بالفعل.";
        } else {
            // ✅ إضافة الصيدلية
            $stmt = $mysqli->prepare("INSERT IGNORE INTO pharmacies (name) VALUES (?)");
            $stmt->bind_param("s", $pharmacy_name);
            $stmt->execute();

            $pharmacy_id = $mysqli->insert_id ?: $mysqli->query("SELECT id FROM pharmacies WHERE name='$pharmacy_name'")->fetch_assoc()['id'];

            // ✅ إضافة المالك
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role_id = 1; // Admin Role
            $stmt = $mysqli->prepare("INSERT INTO users (username,email,phone,password_hash,full_name,role_id,pharmacy_id,pharmacy_count) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param("sssssiis", $username, $email, $phone, $hash, $username, $role_id, $pharmacy_id, $pharmacy_count);

            if ($stmt->execute()) {
                $success = "✅ تم تسجيل المالك بنجاح. يمكنك تسجيل الدخول الآن.";
            } else {
                $error = "❌ حدث خطأ أثناء إنشاء الحساب.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>📝 تسجيل مالك جديد</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans flex justify-center items-center min-h-screen">

<div class="bg-gray-800 p-6 rounded-xl shadow-xl w-full max-w-md">
    <h2 class="text-2xl font-bold text-center mb-4">📝 تسجيل حساب مالك الصيدلية</h2>

    <?php if($error) echo "<p class='text-red-400 text-center mb-3'>$error</p>"; ?>
    <?php if($success) echo "<p class='text-green-400 text-center mb-3'>$success</p>"; ?>

    <form method="post" class="space-y-3">
        <input type="text" name="username" placeholder="👤 اسم المالك" class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
        <input type="email" name="email" placeholder="📧 البريد الإلكتروني" class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
        <input type="text" name="phone" placeholder="📞 رقم الهاتف" class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
        <input type="password" name="password" placeholder="🔑 كلمة المرور" class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
        <input type="text" name="pharmacy_name" placeholder="🏥 اسم الصيدلية الأولى" class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
        <input type="number" name="pharmacy_count" min="1" placeholder="📍 عدد الصيدليات" class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>

        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 py-2 rounded">✅ تسجيل</button>
    </form>

    <p class="text-center mt-4 text-gray-400">لديك حساب؟ 
        <a href="login.php" class="text-blue-400 hover:underline">تسجيل الدخول</a>
    </p>
</div>

</body>
</html>
