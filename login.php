<?php
session_start();
require 'db.php';

$error = '';
$pharmacies = $mysqli->query("SELECT * FROM pharmacies ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = $_POST['role']; // employee or owner
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $pharmacy_id = ($role == 'employee') ? intval($_POST['pharmacy_id']) : null;

    // ✅ جلب المستخدم حسب نوع الحساب
    if ($role == 'owner') {
        $stmt = $mysqli->prepare("SELECT * FROM users WHERE email=? AND role_id=1 LIMIT 1");
        $stmt->bind_param("s", $email);
    } else {
        $stmt = $mysqli->prepare("SELECT u.*, p.name AS pharmacy_name FROM users u 
                                  JOIN pharmacies p ON u.pharmacy_id=p.id 
                                  WHERE u.email=? AND u.role_id=2 AND u.pharmacy_id=? LIMIT 1");
        $stmt->bind_param("si", $email, $pharmacy_id);
    }

    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows == 1) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role_name'] = ($role == 'owner') ? 'admin' : 'employee';
            $_SESSION['pharmacy'] = ($role == 'employee') ? $user['pharmacy_name'] : null;

            header("Location: " . ($role == 'owner' ? 'dashboard_admin.php' : 'dashboard_employee.php'));
            exit;
        } else {
            $error = "❌ كلمة المرور غير صحيحة.";
        }
    } else {
        $error = "⚠️ بيانات الدخول غير صحيحة.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>🔐 تسجيل الدخول</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
function togglePharmacy(role){
    document.getElementById("pharmacy_section").style.display = (role==='employee')?'block':'none';
}
</script>
</head>
<body class="bg-gray-900 text-white font-sans flex justify-center items-center h-screen">

<div class="bg-gray-800 p-6 rounded-xl shadow-xl w-full max-w-md">
    <h2 class="text-2xl font-bold text-center mb-4">🔐 تسجيل الدخول</h2>

    <?php if($error) echo "<p class='text-red-400 text-center mb-3'>$error</p>"; ?>

    <form method="post" class="space-y-3">
        <!-- اختيار نوع الحساب -->
        <label class="block">نوع الحساب:</label>
        <select name="role" onchange="togglePharmacy(this.value)" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
            <option value="owner">👑 مالك الصيدلية</option>
            <option value="employee">👤 موظف</option>
        </select>

        <!-- اختيار الصيدلية للموظف -->
        <div id="pharmacy_section" class="hidden">
            <label class="block mt-2">🏥 اختر الصيدلية:</label>
            <select name="pharmacy_id" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
                <?php while($ph=$pharmacies->fetch_assoc()): ?>
                <option value="<?=$ph['id']?>"><?=$ph['name']?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <!-- البريد وكلمة المرور -->
        <input type="email" name="email" placeholder="📧 البريد الإلكتروني" class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>
        <input type="password" name="password" placeholder="🔑 كلمة المرور" class="w-full p-2 rounded bg-gray-700 border border-gray-600" required>

        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 py-2 rounded">✅ دخول</button>
    </form>

    <p class="text-center mt-4 text-gray-400">مالك جديد؟ 
        <a href="register.php" class="text-blue-400 hover:underline">سجل حساب مالك</a>
    </p>
</div>

<script>togglePharmacy("owner");</script>
</body>
</html>
