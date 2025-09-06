<?php
session_start();
require 'db.php'; // تأكد أن هذا الملف يُعرّف $mysqli كمُتغيّر mysqli

// تأكد ان المستخدم مُسجل والدور موجود
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_name'])) {
    header("Location: login.php");
    exit;
}

$owner_id = (int) $_SESSION['user_id'];
$role_name = $_SESSION['role_name'];

// دالة مساعدة للتحقق من الصلاحية
function hasRole($role) {
    return (isset($_SESSION['role_name']) && $_SESSION['role_name'] === $role);
}

// دالة لجلب قيمة رقمية من استعلام مع دعم معاملات وأنواعها تلقائياً
function getScalarValue($mysqli, $query, $params = []) {
    $stmt = $mysqli->prepare($query);
    if ($stmt === false) {
        // لو التحضير فشل، سجل الخطأ وارجع 0 بدل كسر الصفحة
        error_log("MySQL prepare failed: (" . $mysqli->errno . ") " . $mysqli->error . " -- Query: $query");
        return 0;
    }

    if (!empty($params)) {
        // حدد الأنواع تلقائياً (i = int, d = double, s = string)
        $types = '';
        foreach ($params as $p) {
            if (is_int($p)) $types .= 'i';
            elseif (is_float($p) || is_double($p)) $types .= 'd';
            else $types .= 's';
        }
        // bind_param يتطلب مَرْجِع للقيم عند استخدام call_user_func_array
        $bind_names[] = $types;
        for ($i=0; $i<count($params); $i++) {
            $bind_name = 'bind_' . $i;
            $$bind_name = $params[$i];
            $bind_names[] = &$$bind_name;
        }
        call_user_func_array([$stmt, 'bind_param'], $bind_names);
    }

    if (!$stmt->execute()) {
        error_log("MySQL execute failed: (" . $stmt->errno . ") " . $stmt->error);
        $stmt->close();
        return 0;
    }

    $res = $stmt->get_result();
    if ($res === false) {
        $stmt->close();
        return 0;
    }
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ? array_values($row)[0] : 0;
}

// === جلب إحصائيات المالك ===
$branches   = getScalarValue($mysqli, "SELECT COUNT(*) FROM pharmacies WHERE owner_id = ?", [$owner_id]);
$users      = getScalarValue($mysqli, "SELECT COUNT(*) FROM users WHERE role_id = 2 AND pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id=?)", [$owner_id]);
$sales_today= getScalarValue($mysqli, "SELECT IFNULL(SUM(total),0) FROM sales WHERE pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id=?) AND DATE(created_at) = CURDATE()", [$owner_id]);
$products   = getScalarValue($mysqli, "SELECT COUNT(*) FROM products WHERE pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id=?)", [$owner_id]);
$low_stock  = getScalarValue($mysqli, "SELECT COUNT(*) FROM products WHERE pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id=?) AND quantity < 10", [$owner_id]);

// سجل نشاط الموظفين (آخر 5 أحداث) — تحضير آمن
$activities = [];
$activity_log_q = "
    SELECT a.id, u.username, a.action, a.created_at 
    FROM activity_log a 
    JOIN users u ON a.user_id = u.id 
    WHERE u.pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id=?)
    ORDER BY a.created_at DESC LIMIT 5
";
if ($stmt = $mysqli->prepare($activity_log_q)) {
    $stmt->bind_param('i', $owner_id);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        if ($res) {
            while ($r = $res->fetch_assoc()) $activities[] = $r;
        }
    } else {
        error_log("Activity log execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }
    $stmt->close();
} else {
    error_log("Activity log prepare failed: (" . $mysqli->errno . ") " . $mysqli->error);
}

// جلب بيانات مبيعات آخر 7 أيام مجمعة حسب اليوم
$sales_dates = [];
for ($i=6; $i>=0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $sales_dates[$date] = 0.0;
}

$sales_chart_q = "
  SELECT DATE(created_at) as sale_date, IFNULL(SUM(total),0) as total_sales
  FROM sales 
  WHERE pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id=?) 
    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
  GROUP BY sale_date
  ORDER BY sale_date ASC
";
if ($stmt = $mysqli->prepare($sales_chart_q)) {
    $stmt->bind_param('i', $owner_id);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $sales_dates[$row['sale_date']] = (float)$row['total_sales'];
            }
        }
    } else {
        error_log("Sales chart execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }
    $stmt->close();
} else {
    error_log("Sales chart prepare failed: (" . $mysqli->errno . ") " . $mysqli->error);
}

$sales_values = array_values($sales_dates);
$sales_labels = array_keys($sales_dates);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8" />
<title> لوحة تحكم المالك</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-900 text-white font-sans min-h-screen">

<header class="bg-blue-700 p-4 flex justify-between items-center shadow">
  <h1 class="text-2xl font-bold"> مرحباً يا <?= htmlspecialchars($_SESSION['username'] ?? 'مستخدم') ?></h1>
  <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-1 rounded">🚪 تسجيل خروج</a>
</header>

<div class="max-w-7xl mx-auto p-6">

  <!-- إحصائيات مع روابط -->
  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-6 mb-8 text-center">
    <a href="manage_pharmacies.php" class="bg-gray-800 p-6 rounded-lg shadow hover:bg-gray-700 block transition">
      <h3 class="text-3xl font-bold mt-2"><?= (int)$branches ?></h3>
      <p class="text-gray-400 mt-1">عدد الصيدليات</p>
    </a>

    <a href="manage_employees.php" class="bg-gray-800 p-6 rounded-lg shadow hover:bg-gray-700 block transition">
      <h3 class="text-3xl font-bold mt-2"><?= (int)$users ?></h3>
      <p class="text-gray-400 mt-1">عدد الموظفين</p>
    </a>

    <a href="reports.php" class="bg-gray-800 p-6 rounded-lg shadow hover:bg-gray-700 block transition">
      <h3 class="text-3xl font-bold mt-2"><?= number_format((float)$sales_today, 2) ?> ج.م</h3>
      <p class="text-gray-400 mt-1">مبيعات اليوم</p>
    </a>

    <a href="manage_products.php" class="bg-gray-800 p-6 rounded-lg shadow hover:bg-gray-700 block transition">
      <h3 class="text-3xl font-bold mt-2"><?= (int)$products ?></h3>
      <p class="text-gray-400 mt-1">عدد المنتجات</p>
    </a>

    <a href="manage_products.php?filter=low_stock" class="bg-gray-800 p-6 rounded-lg shadow hover:bg-gray-700 block transition">
      <h3 class="text-3xl font-bold mt-2"><?= (int)$low_stock ?></h3>
      <p class="text-gray-400 mt-1">منتجات منخفضة المخزون</p>
    </a>
  </div>

  <!-- روابط الإدارة -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">

    <a href="manage_pharmacies.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">إدارة الصيدليات</b>
      <p class="text-gray-400 mt-1">إضافة، تعديل، حذف الفروع.</p>
    </a>

    <a href="manage_employees.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">إدارة الموظفين</b>
      <p class="text-gray-400 mt-1">إضافة وتعديل وحذف الموظفين وصلاحياتهم.</p>
    </a>

    <a href="manage_products.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">إدارة المنتجات</b>
      <p class="text-gray-400 mt-1">إضافة وتعديل وحذف المنتجات بكل الصيدليات.</p>
    </a>

    <a href="reports.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">التقارير والتحليلات</b>
      <p class="text-gray-400 mt-1">عرض تقارير المبيعات، الأرباح، المخزون.</p>
    </a>

    <a href="settings.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">إعدادات النظام</b>
      <p class="text-gray-400 mt-1">الضرائب، الفواتير، التنبيهات.</p>
    </a>

    <a href="backup.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">النسخ الاحتياطي</b>
      <p class="text-gray-400 mt-1">أخذ نسخة احتياطية من البيانات.</p>
    </a>

    <a href="activity_log.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">سجل الأنشطة</b>
      <p class="text-gray-400 mt-1">مراقبة عمليات الموظفين.</p>
    </a>
    <a href="manage_clients.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">إدارة العملاء</b>
     <p class="text-gray-400 mt-1">إضافة وتعديل وحذف العملاء وحدود الحساب والسداد.</p>
    </a>


    <a href="create_invoice.php" class="block bg-gray-800 p-6 rounded-xl shadow hover:bg-gray-700 transition text-center">
       <b class="block text-lg mt-2">إدارة الفواتير</b>
       <p class="text-gray-400 mt-1">عرض، إنشاء، تعديل، وحذف الفواتير.</p>
    </a>

  </div>

  <!-- سجل النشاطات -->
  <section class="bg-gray-800 p-6 rounded-lg shadow mb-12">
    <h2 class="text-xl font-semibold mb-4"> أحدث أنشطة الموظفين</h2>
    <table class="w-full text-right text-white text-sm">
      <thead class="border-b border-gray-600">
        <tr>
          <th class="p-2">الموظف</th>
          <th class="p-2">الحدث</th>
          <th class="p-2">التاريخ</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($activities)): ?>
          <?php foreach ($activities as $row): ?>
            <tr class="border-b border-gray-700 hover:bg-gray-700">
              <td class="p-2"><?= htmlspecialchars($row['username']) ?></td>
              <td class="p-2"><?= htmlspecialchars($row['action']) ?></td>
              <td class="p-2"><?= htmlspecialchars($row['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="3" class="p-4 text-center text-gray-400">لا توجد أنشطة حتى الآن.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </section>

  <!-- رسم بياني لمبيعات 7 أيام -->
  <section class="bg-gray-800 p-6 rounded-lg shadow">
    <h2 class="text-xl font-semibold mb-4">مبيعات آخر 7 أيام</h2>
    <canvas id="salesChart" class="w-full" height="150"></canvas>
  </section>

</div>

<script>
  const salesData = {
    labels: [<?= "'" . implode("','", $sales_labels) . "'" ?>],
    datasets: [{
      label: 'المبيعات (ج.م)',
      backgroundColor: 'rgba(37, 99, 235, 0.5)',
      borderColor: 'rgba(37, 99, 235, 1)',
      borderWidth: 2,
      fill: true,
      data: [<?= implode(',', $sales_values) ?>],
      tension: 0.3
    }]
  };

  const config = {
    type: 'line',
    data: salesData,
    options: {
      scales: {
        y: { beginAtZero: true }
      },
      responsive: true,
      plugins: { legend: { display: true } }
    }
  };

  new Chart(document.getElementById('salesChart'), config);
</script>

</body>
</html>
