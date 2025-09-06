<?php
session_start();
require 'db.php';

// تأكد أن المستخدم مالك (admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] != 'admin') {
    header("Location: login.php");
    exit;
}

$owner_id = $_SESSION['user_id'];
$error = '';
$success = '';

// حذف صيدلية
if (isset($_GET['delete'])) {
    $pharmacy_id = intval($_GET['delete']);
    // حذف فقط إذا كانت الصيدلية تخص المالك الحالي
    $stmt = $mysqli->prepare("DELETE FROM pharmacies WHERE id = ? AND owner_id = ?");
    $stmt->bind_param("ii", $pharmacy_id, $owner_id);
    if ($stmt->execute()) {
        $success = "✅ تم حذف الصيدلية بنجاح.";
    } else {
        $error = "⚠️ حدث خطأ أثناء حذف الصيدلية.";
    }
}

// تعديل صيدلية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id = intval($_POST['edit_id']);
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);

    if (empty($name) || empty($address) || empty($phone)) {
        $error = "❌ يرجى ملء جميع الحقول المطلوبة.";
    } else {
        $stmt = $mysqli->prepare("UPDATE pharmacies SET name=?, address=?, phone=? WHERE id=? AND owner_id=?");
        $stmt->bind_param("sssii", $name, $address, $phone, $edit_id, $owner_id);
        if ($stmt->execute()) {
            $success = "✅ تم تحديث بيانات الصيدلية بنجاح.";
        } else {
            $error = "⚠️ حدث خطأ أثناء تحديث الصيدلية.";
        }
    }
}

// جلب الصيدليات الخاصة بالمالك
$stmt = $mysqli->prepare("SELECT * FROM pharmacies WHERE owner_id = ?");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$pharmacies = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8" />
<title>🏥 إدارة الصيدليات</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans min-h-screen">

<header class="bg-blue-700 p-4 flex justify-between items-center shadow">
    <h1 class="text-2xl font-bold">🏥 إدارة الصيدليات</h1>
    <div>
        <a href="add_pharmacy.php" class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded ml-2">➕ إضافة صيدلية جديدة</a>
        <a href="dashboard_admin.php" class="bg-gray-600 hover:bg-gray-700 px-4 py-2 rounded">⬅️ رجوع للوحة التحكم</a>
    </div>
</header>

<div class="max-w-4xl mx-auto p-6">

    <?php if ($error): ?>
        <div class="bg-red-600 text-white p-3 rounded mb-4"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-600 text-white p-3 rounded mb-4"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($pharmacies->num_rows == 0): ?>
        <p class="text-gray-400 text-center">لا توجد صيدليات مضافة حتى الآن.</p>
    <?php else: ?>
        <table class="min-w-full bg-gray-800 rounded shadow overflow-hidden">
            <thead class="bg-gray-700 text-gray-300 text-right">
                <tr>
                    <th class="p-3">#</th>
                    <th class="p-3">اسم الصيدلية</th>
                    <th class="p-3">العنوان</th>
                    <th class="p-3">رقم الهاتف</th>
                    <th class="p-3">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php $count = 1; ?>
                <?php while ($row = $pharmacies->fetch_assoc()): ?>
                <tr class="border-b border-gray-700 hover:bg-gray-700 transition">
                    <td class="p-3 text-center"><?= $count++ ?></td>
                    <td class="p-3"><?= htmlspecialchars($row['name']) ?></td>
                    <td class="p-3"><?= htmlspecialchars($row['address']) ?></td>
                    <td class="p-3"><?= htmlspecialchars($row['phone']) ?></td>
                    <td class="p-3 flex justify-center space-x-2 rtl:space-x-reverse">

                        <!-- زر التعديل: يظهر فورم داخل الجدول -->
                        <button 
                          onclick="document.getElementById('edit-form-<?=$row['id']?>').classList.toggle('hidden')"
                          class="bg-yellow-500 hover:bg-yellow-600 px-3 py-1 rounded text-black"
                          >
                          ✏️ تعديل
                        </button>

                        <!-- زر الحذف -->
                        <a 
                          href="?delete=<?= $row['id'] ?>" 
                          onclick="return confirm('هل أنت متأكد من حذف الصيدلية؟');"
                          class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded"
                          >
                          🗑️ حذف
                        </a>
                    </td>
                </tr>

                <!-- نموذج التعديل مخفي -->
                <tr id="edit-form-<?=$row['id']?>" class="hidden bg-gray-700">
                    <td colspan="5" class="p-3">
                        <form method="post" class="flex flex-col space-y-2 text-black">
                            <input type="hidden" name="edit_id" value="<?= $row['id'] ?>">
                            <input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>" placeholder="اسم الصيدلية" class="p-2 rounded" required>
                            <input type="text" name="address" value="<?= htmlspecialchars($row['address']) ?>" placeholder="العنوان" class="p-2 rounded" required>
                            <input type="text" name="phone" value="<?= htmlspecialchars($row['phone']) ?>" placeholder="رقم الهاتف" class="p-2 rounded" required>
                            <div class="flex space-x-2 rtl:space-x-reverse">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded">حفظ التعديلات</button>
                                <button type="button" onclick="document.getElementById('edit-form-<?=$row['id']?>').classList.add('hidden')" class="bg-gray-500 hover:bg-gray-600 px-4 py-2 rounded">إلغاء</button>
                            </div>
                        </form>
                    </td>
                </tr>

                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>

</div>

<script>
// فورم التعديل يظهر ويخفي عند الضغط على زر التعديل
</script>

</body>
</html>
