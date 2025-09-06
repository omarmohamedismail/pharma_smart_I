<?php
session_start();
require 'db.php';

// ✅ تحقق من أن المستخدم هو المالك
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] != 'admin') {
    header("Location: login.php");
    exit;
}

$owner_id = $_SESSION['user_id'];
$message = '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// 🟢 تحميل قائمة الصيدليات للمالك
$pharmacies_result = $mysqli->prepare("SELECT id, name FROM pharmacies WHERE owner_id = ?");
$pharmacies_result->bind_param("i", $owner_id);
$pharmacies_result->execute();
$pharmacies = $pharmacies_result->get_result()->fetch_all(MYSQLI_ASSOC);

// 🟢 وظيفة لجلب اسم الصيدلية بالآي دي
function getPharmacyName($pharmacies, $id) {
    foreach ($pharmacies as $p) {
        if ($p['id'] == $id) return $p['name'];
    }
    return '';
}

/* 🟢 إضافة منتج جديد */
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $pharmacy_id = intval($_POST['pharmacy_id']);

    $valid_pharmacy = false;
    foreach ($pharmacies as $p) {
        if ($p['id'] == $pharmacy_id) $valid_pharmacy = true;
    }

    if ($name === '' || !$valid_pharmacy || $price < 0 || $quantity < 0) {
        $message = "⚠️ بيانات غير صحيحة للإضافة";
    } else {
        $stmt = $mysqli->prepare("INSERT INTO products (name, price, quantity, pharmacy_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sdii", $name, $price, $quantity, $pharmacy_id);
        $message = $stmt->execute() ? "✅ تم إضافة المنتج بنجاح" : "❌ حدث خطأ أثناء الإضافة";
    }
}

/* 🟢 حذف منتج */
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = $mysqli->prepare("DELETE p FROM products p JOIN pharmacies ph ON p.pharmacy_id = ph.id WHERE p.id = ? AND ph.owner_id = ?");
    $stmt->bind_param("ii", $delete_id, $owner_id);
    if ($stmt->execute()) {
        header("Location: manage_products.php");
        exit;
    } else {
        $message = "❌ خطأ أثناء الحذف";
    }
}

/* 🟢 تعديل منتج */
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $mysqli->prepare("SELECT id, name, price, quantity, pharmacy_id FROM products WHERE id = ? AND pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id = ?)");
    $stmt->bind_param("ii", $edit_id, $owner_id);
    $stmt->execute();
    $edit_product = $stmt->get_result()->fetch_assoc();
}

if (isset($_POST['action']) && $_POST['action'] === 'update') {
    $prod_id = intval($_POST['product_id']);
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $pharmacy_id = intval($_POST['pharmacy_id']);

    $valid_pharmacy = false;
    foreach ($pharmacies as $p) {
        if ($p['id'] == $pharmacy_id) $valid_pharmacy = true;
    }

    if ($name === '' || !$valid_pharmacy || $price < 0 || $quantity < 0) {
        $message = "⚠️ بيانات غير صحيحة للتعديل";
    } else {
        $stmt = $mysqli->prepare("UPDATE products SET name=?, price=?, quantity=?, pharmacy_id=? WHERE id=? AND pharmacy_id IN (SELECT id FROM pharmacies WHERE owner_id=?)");
        $stmt->bind_param("sdiiii", $name, $price, $quantity, $pharmacy_id, $prod_id, $owner_id);
        if ($stmt->execute()) {
            header("Location: manage_products.php");
            exit;
        } else {
            $message = "❌ حدث خطأ أثناء التعديل";
        }
    }
}

/* 🟢 جلب المنتجات مع دعم الفلترة */
if ($filter === 'low_stock') {
    $products_stmt = $mysqli->prepare("
        SELECT p.id, p.name, p.price, p.quantity, p.pharmacy_id 
        FROM products p JOIN pharmacies ph ON p.pharmacy_id = ph.id 
        WHERE ph.owner_id = ? AND p.quantity < 10 ORDER BY p.quantity ASC");
} else {
    $products_stmt = $mysqli->prepare("
        SELECT p.id, p.name, p.price, p.quantity, p.pharmacy_id 
        FROM products p JOIN pharmacies ph ON p.pharmacy_id = ph.id 
        WHERE ph.owner_id = ? ORDER BY p.id DESC");
}
$products_stmt->bind_param("i", $owner_id);
$products_stmt->execute();
$products = $products_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>📦 إدارة المنتجات</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white min-h-screen">

<header class="bg-blue-700 p-4 flex justify-between items-center">
  <h1 class="text-2xl font-bold">📦 إدارة المنتجات</h1>
  <a href="dashboard_admin.php" class="bg-gray-600 hover:bg-gray-700 px-3 py-1 rounded">⬅️ عودة</a>
</header>

<div class="max-w-6xl mx-auto p-6 space-y-6">

<?php if ($message): ?>
  <div class="p-3 bg-green-600 rounded"><?= $message ?></div>
<?php endif; ?>

<!-- ✅ أزرار الفلترة -->
<div class="flex gap-3 mb-4">
  <a href="manage_products.php" class="px-4 py-2 rounded <?= $filter=='all'?'bg-blue-600':'bg-gray-700 hover:bg-gray-600' ?>">📋 جميع المنتجات</a>
  <a href="manage_products.php?filter=low_stock" class="px-4 py-2 rounded <?= $filter=='low_stock'?'bg-red-600':'bg-gray-700 hover:bg-gray-600' ?>">⚠️ منخفضة المخزون</a>
</div>

<!-- ✅ نموذج إضافة/تعديل -->
<div class="bg-gray-800 p-6 rounded">
<h2 class="text-xl font-semibold mb-4"><?= $edit_product ? "✏️ تعديل المنتج" : "➕ إضافة منتج" ?></h2>
<form method="post" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
  <input type="hidden" name="action" value="<?= $edit_product?'update':'add' ?>">
  <?php if ($edit_product): ?><input type="hidden" name="product_id" value="<?= $edit_product['id'] ?>"><?php endif; ?>
  <input name="name" value="<?= $edit_product['name']??'' ?>" placeholder="اسم المنتج" class="p-2 rounded text-black" required>
  <input type="number" name="price" step="0.01" value="<?= $edit_product['price']??'' ?>" placeholder="السعر" class="p-2 rounded text-black" required>
  <input type="number" name="quantity" value="<?= $edit_product['quantity']??'' ?>" placeholder="الكمية" class="p-2 rounded text-black" required>
  <select name="pharmacy_id" class="p-2 rounded text-black" required>
    <option value="">اختر الصيدلية</option>
    <?php foreach($pharmacies as $ph): ?>
      <option value="<?= $ph['id'] ?>" <?=($edit_product && $edit_product['pharmacy_id']==$ph['id'])?'selected':''?>><?= htmlspecialchars($ph['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded"><?= $edit_product?"💾 تحديث":"➕ إضافة" ?></button>
</form>
</div>

<!-- ✅ جدول المنتجات -->
<div class="bg-gray-800 p-4 rounded overflow-x-auto">
<table class="w-full text-center">
<thead><tr class="bg-gray-700">
  <th class="p-2">#</th><th class="p-2">📦 المنتج</th><th class="p-2">💰 السعر</th><th class="p-2">📉 الكمية</th><th class="p-2">🏥 الصيدلية</th><th class="p-2">⚙️ إجراءات</th>
</tr></thead>
<tbody>
<?php if($products->num_rows==0): ?>
<tr><td colspan="6" class="p-3 text-gray-400">❌ لا توجد منتجات</td></tr>
<?php else: $c=1; while($prod=$products->fetch_assoc()): ?>
<tr class="border-b border-gray-700 hover:bg-gray-700">
<td class="p-2"><?= $c++ ?></td>
<td class="p-2"><?= htmlspecialchars($prod['name']) ?></td>
<td class="p-2"><?= number_format($prod['price'],2) ?> ج.م</td>
<td class="p-2 <?= $prod['quantity']<10?'text-red-400 font-bold':'' ?>"><?= $prod['quantity'] ?></td>
<td class="p-2"><?= getPharmacyName($pharmacies,$prod['pharmacy_id']) ?></td>
<td class="p-2">
  <a href="?edit=<?= $prod['id'] ?>" class="bg-yellow-500 px-3 py-1 rounded">✏️</a>
  <a href="?delete=<?= $prod['id'] ?>" onclick="return confirm('⚠️ تأكيد الحذف؟')" class="bg-red-600 px-3 py-1 rounded">🗑</a>
</td>
</tr>
<?php endwhile; endif; ?>
</tbody>
</table>
</div>
</div>
</body>
</html>
