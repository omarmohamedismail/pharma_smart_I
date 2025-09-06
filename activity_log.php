<?php
session_start();
require_once  '/db.php'; // تأكد إن المسار صحيح

// لو لسه مفيش اتصال بقاعدة البيانات
if (!isset($pdo)) {
    die("خطأ: الاتصال بقاعدة البيانات غير متوفر.");
}

// جلب آخر 50 نشاط مثلاً
$stmt = $pdo->query("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 50");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>سجل النشاطات</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-200 font-sans">
  <div class="container mx-auto p-6">
    <h1 class="text-2xl font-bold mb-6">📜 سجل النشاطات</h1>

    <div class="overflow-x-auto">
      <table class="min-w-full bg-gray-800 rounded-lg shadow-lg">
        <thead>
          <tr class="bg-gray-700 text-gray-300">
            <th class="px-4 py-2">#</th>
            <th class="px-4 py-2">المستخدم</th>
            <th class="px-4 py-2">النشاط</th>
            <th class="px-4 py-2">الوقت</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($logs): ?>
            <?php foreach ($logs as $log): ?>
              <tr class="border-b border-gray-700 hover:bg-gray-700">
                <td class="px-4 py-2"><?= htmlspecialchars($log['id']) ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($log['user_id']) ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($log['action']) ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($log['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" class="text-center py-4">لا يوجد نشاط مسجل</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
