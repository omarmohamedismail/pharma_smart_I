<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] != 'admin') { header("Location: login.php"); exit; }
require 'db.php';

$error=''; $success='';
$pharmacies=$mysqli->query("SELECT * FROM pharmacies WHERE owner_id=".$_SESSION['user_id']);

if($_SERVER['REQUEST_METHOD']=='POST'){
    $name=$_POST['name']; $email=$_POST['email']; $phone=$_POST['phone'];
    $pass=password_hash($_POST['password'],PASSWORD_DEFAULT);
    $pharmacy_id=intval($_POST['pharmacy_id']);
    $permissions=implode(',',$_POST['permissions']??[]);

    $stmt=$mysqli->prepare("INSERT INTO users(username,email,phone,password_hash,role_id,pharmacy_id,permissions) VALUES(?,?,?,?,2,?,?)");
    $stmt->bind_param("ssssss",$name,$email,$phone,$pass,$pharmacy_id,$permissions);
    if($stmt->execute()) $success="✅ تمت إضافة الموظف بنجاح"; else $error="❌ خطأ أثناء الإضافة";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>➕ إضافة موظف</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans">

<header class="bg-blue-700 p-4 flex justify-between items-center shadow">
  <h1 class="text-xl font-bold">➕ إضافة موظف جديد</h1>
  <a href="dashboard_admin.php" class="bg-gray-600 hover:bg-gray-700 px-3 py-1 rounded">⬅️ عودة</a>
</header>

<div class="max-w-lg mx-auto p-6">
<?php if($error) echo "<p class='text-red-400'>$error</p>"; ?>
<?php if($success) echo "<p class='text-green-400'>$success</p>"; ?>

<form method="post" class="bg-gray-800 p-4 rounded shadow space-y-3">
    <input name="name" placeholder="اسم الموظف" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
    <input name="email" type="email" placeholder="البريد الإلكتروني" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
    <input name="phone" placeholder="رقم الهاتف" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
    <input name="password" type="password" placeholder="كلمة المرور" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
    
    <select name="pharmacy_id" class="w-full p-2 rounded bg-gray-700 border border-gray-600">
        <?php while($p=$pharmacies->fetch_assoc()): ?>
        <option value="<?=$p['id']?>"><?=$p['name']?></option>
        <?php endwhile; ?>
    </select>

    <div class="bg-gray-700 p-3 rounded">
        <label><input type="checkbox" name="permissions[]" value="sales"> 💰 إدارة المبيعات</label><br>
        <label><input type="checkbox" name="permissions[]" value="inventory"> 📦 المخزون</label><br>
        <label><input type="checkbox" name="permissions[]" value="customers"> 👥 العملاء</label>
    </div>

    <button class="w-full bg-green-600 hover:bg-green-700 py-2 rounded">✅ إضافة الموظف</button>
</form>
</div>

</body>
</html>
