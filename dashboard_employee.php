<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'employee') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8" />
<title>👨‍💼 لوحة تحكم الموظف</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans min-h-screen">

<!-- الهيدر -->
<header class="bg-indigo-700 p-4 flex justify-between items-center shadow">
  <h1 class="text-2xl font-bold">
    👨‍💼 مرحباً يا <?= htmlspecialchars($_SESSION['username'] ?? 'موظف') ?>
  </h1>
  <a href="logout.php" 
     class="bg-red-500 hover:bg-red-600 text-white px-4 py-1 rounded transition">
     🚪 تسجيل خروج
  </a>
</header>

<!-- المحتوى -->
<div class="p-6 max-w-5xl mx-auto">

  <!-- اسم الصيدلية -->
  <h2 class="text-xl font-semibold mb-4">
    إدارة الصيدلية: 
    <span class="text-indigo-300">
      <?= htmlspecialchars($_SESSION['pharmacy'] ?? 'غير محددة') ?>
    </span>
  </h2>

  <p class="text-gray-300 mb-8">
    من هنا يمكنك متابعة المنتجات والمبيعات الخاصة بالصيدلية التي تعمل بها.
  </p>

  <!-- الشبكة -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

    <!-- عرض المنتجات -->
    <a href="view_products.php" 
       class="block bg-gray-800 hover:bg-gray-700 p-6 rounded-xl shadow transition text-center">
      🛒 
      <b class="block text-lg mt-2">عرض المنتجات</b>
      <p class="text-gray-400 mt-1">استعرض المنتجات المتوفرة بالصيدلية.</p>
    </a>

    <!-- إنشاء فاتورة جديدة -->
    <a href="create_invoice.php" 
       class="block bg-gray-800 hover:bg-gray-700 p-6 rounded-xl shadow transition text-center">
      🧾 
      <b class="block text-lg mt-2">إنشاء فاتورة</b>
      <p class="text-gray-400 mt-1">إصدار فاتورة بيع جديدة للعميل.</p>
    </a>

    <!-- تقارير المبيعات -->
    <a href="sales_report.php" 
       class="block bg-gray-800 hover:bg-gray-700 p-6 rounded-xl shadow transition text-center">
      📈 
      <b class="block text-lg mt-2">تقارير المبيعات</b>
      <p class="text-gray-400 mt-1">عرض تقارير المبيعات اليومية والشهرية.</p>
    </a>

    <!-- إدارة العملاء -->
    <a href="manage_clients.php" 
       class="block bg-gray-800 hover:bg-gray-700 p-6 rounded-xl shadow transition text-center">
      👥 
      <b class="block text-lg mt-2">إدارة العملاء</b>
      <p class="text-gray-400 mt-1">إضافة وتعديل بيانات العملاء.</p>
    </a>

    <!-- ملفي الشخصي -->
    <a href="profile.php" 
       class="block bg-gray-800 hover:bg-gray-700 p-6 rounded-xl shadow transition text-center">
      👤 
      <b class="block text-lg mt-2">ملفي الشخصي</b>
      <p class="text-gray-400 mt-1">تعديل بيانات الحساب.</p>
    </a>

    <!-- تغيير كلمة المرور -->
    <a href="change_password.php" 
       class="block bg-gray-800 hover:bg-gray-700 p-6 rounded-xl shadow transition text-center">
      🔒 
      <b class="block text-lg mt-2">تغيير كلمة المرور</b>
      <p class="text-gray-400 mt-1">قم بتحديث كلمة المرور الخاصة بك.</p>
    </a>

  </div>

</div>

</body>
</html>
