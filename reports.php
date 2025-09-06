<?php
session_start();
require 'db.php';

// ✅ التحقق من أن المستخدم مالك
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] != 'admin') {
    header("Location: login.php");
    exit;
}

$owner_id = $_SESSION['user_id'];

/* 🟢 جلب بيانات المبيعات اليومية لآخر 30 يوم */
$sales_data = [];
$dates = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dates[] = $date;

    $stmt = $mysqli->prepare("
        SELECT IFNULL(SUM(total),0) AS total_sales
        FROM sales
        WHERE pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id = ?) 
        AND DATE(created_at) = ?
    ");
    $stmt->bind_param("is", $owner_id, $date);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $sales_data[] = floatval($result['total_sales']);
}

/* 🟢 حساب إجمالي الإيرادات الكلية من جميع المنتجات المباعة */
$stmt_total = $mysqli->prepare("
    SELECT IFNULL(SUM(si.price * si.quantity),0) AS total_revenue
    FROM sales_items si
    JOIN sales s ON si.sale_id = s.id
    WHERE s.pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id = ?)
");
$stmt_total->bind_param("i", $owner_id);
$stmt_total->execute();
$total_result = $stmt_total->get_result()->fetch_assoc();
$total_revenue_all = $total_result ? floatval($total_result['total_revenue']) : 0;

/* 🟢 جلب قائمة المنتجات المباعة */
$query_products = $mysqli->prepare("
    SELECT p.name AS product_name, SUM(si.quantity) AS total_qty, SUM(si.price * si.quantity) AS total_revenue
    FROM sales_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    WHERE s.pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id = ?)
    GROUP BY p.id
    ORDER BY total_revenue DESC
");
$query_products->bind_param("i", $owner_id);
$query_products->execute();
$sold_products = $query_products->get_result();

/* 🟢 إجمالي مبيعات آخر 30 يوم */
$total_sales_period = array_sum($sales_data);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>📊 تقارير المبيعات</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-900 text-white font-sans">

<header class="bg-blue-700 p-4 flex justify-between items-center shadow">
    <h1 class="text-2xl font-bold">📊 تقارير المبيعات</h1>
    <a href="dashboard_admin.php" class="bg-gray-600 hover:bg-gray-700 px-3 py-1 rounded">⬅️ عودة</a>
</header>

<div class="max-w-7xl mx-auto p-6 space-y-10">

    <!-- 🟢 ملخص إحصائيات -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-center">
        <div class="bg-gray-800 p-6 rounded-lg shadow">
            <h3 class="text-3xl font-bold"><?= number_format($total_sales_period, 2) ?> ج.م</h3>
            <p class="text-gray-400 mt-1">إجمالي المبيعات آخر 30 يوم</p>
        </div>
        <div class="bg-gray-800 p-6 rounded-lg shadow">
            <h3 class="text-3xl font-bold"><?= count($dates) ?></h3>
            <p class="text-gray-400 mt-1">عدد الأيام</p>
        </div>
        <div class="bg-gray-800 p-6 rounded-lg shadow">
           <h3 class="text-3xl font-bold"><?= number_format($total_revenue_all, 2) ?> ج.م</h3>
           <p class="text-gray-400 mt-1">إجمالي الإيرادات الكلية</p>
        </div>
    </div>

    <!-- 🟢 رسم بياني للمبيعات اليومية -->
    <section class="bg-gray-800 p-6 rounded-lg shadow">
        <h2 class="text-xl font-semibold mb-4">📈 المبيعات اليومية خلال آخر 30 يوم</h2>
        <canvas id="salesChart" class="w-full" height="150"></canvas>
    </section>

    <!-- 🟢 جدول المنتجات المباعة -->
    <section class="bg-gray-800 p-6 rounded-lg shadow">
        <h2 class="text-xl font-semibold mb-4">🛒 المنتجات المباعة</h2>
        <table class="w-full text-right border-collapse">
            <thead class="border-b border-gray-600 bg-gray-700">
                <tr>
                    <th class="p-2">📦 المنتج</th>
                    <th class="p-2">🔢 الكمية المباعة</th>
                    <th class="p-2">💰 الإيراد الكلي</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row = $sold_products->fetch_assoc()): ?>
                <tr class="border-b border-gray-700 hover:bg-gray-700">
                    <td class="p-2"><?= htmlspecialchars($row['product_name']) ?></td>
                    <td class="p-2"><?= $row['total_qty'] ?></td>
                    <td class="p-2"><?= number_format($row['total_revenue'], 2) ?> ج.م</td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </section>

</div>

<script>
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($dates) ?>,
        datasets: [{
            label: '📈 المبيعات (0 - 60,000 ج.م)',
            data: <?= json_encode($sales_data) ?>,
            fill: true,
            backgroundColor: 'rgba(37, 99, 235, 0.3)',
            borderColor: 'rgba(37, 99, 235, 1)',
            borderWidth: 2,
            tension: 0.3,
            pointRadius: 3,
            pointHoverRadius: 6
        }]
    },
    options: {
        scales: {
            y: {
                beginAtZero: true,
                suggestedMax: 60000 // ✅ ضبط نطاق 0 إلى 60,000
            }
        }
    }
});
</script>

</body>
</html>
