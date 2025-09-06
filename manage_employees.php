<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] != 'admin') { header("Location: login.php"); exit; }
require 'db.php';

if(isset($_GET['delete'])){
    $id=intval($_GET['delete']);
    $mysqli->query("DELETE FROM users WHERE id=$id AND role_id=2");
    header("Location: manage_employees.php");
}

$employees=$mysqli->query("SELECT u.id,u.username,u.email,u.phone,p.name AS pharmacy,u.permissions 
                           FROM users u JOIN pharmacies p ON u.pharmacy_id=p.id WHERE u.role_id=2");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>👥 إدارة الموظفين</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans">

<header class="bg-blue-700 p-4 flex justify-between items-center shadow">
  <h1 class="text-xl font-bold">👥 إدارة الموظفين</h1>
  <a href="dashboard_admin.php" class="bg-gray-600 hover:bg-gray-700 px-3 py-1 rounded">⬅️ عودة</a>
</header>

<div class="p-6 max-w-5xl mx-auto">

  <!-- زر إضافة موظف جديد -->
  <div class="mb-4 text-left">
    <a href="add_employee.php" class="inline-block bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded shadow transition">
      ➕ إضافة موظف جديد
    </a>
  </div>

  <table class="w-full text-center border-collapse">
  <thead class="bg-gray-800">
  <tr>
  <th class="p-2">👤 الاسم</th>
  <th class="p-2">📧 البريد</th>
  <th class="p-2">📱 الهاتف</th>
  <th class="p-2">🏥 الصيدلية</th>
  <th class="p-2">🔐 الصلاحيات</th>
  <th class="p-2">إجراء</th>
  </tr>
  </thead>
  <tbody>
  <?php while($e=$employees->fetch_assoc()): ?>
  <tr class="bg-gray-700 border-b border-gray-600">
  <td class="p-2"><?=$e['username']?></td>
  <td class="p-2"><?=$e['email']?></td>
  <td class="p-2"><?=$e['phone']?></td>
  <td class="p-2"><?=$e['pharmacy']?></td>
  <td class="p-2 text-sm text-gray-300"><?=$e['permissions']?></td>
  <td class="p-2">
    <a href="?delete=<?=$e['id']?>" onclick="return confirm('حذف الموظف؟')" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded">🗑 حذف</a>
  </td>
  </tr>
  <?php endwhile; ?>
  </tbody>
  </table>
</div>

</body>
</html>
