<?php
// manage_customers.php
session_start();
require_once __DIR__ . '/db.php'; // يجب أن يُعرّف $conn أو $mysqli

// دعم إذا كان اتصالك فى $mysqli بدل $conn
if (!isset($conn)) {
    if (isset($mysqli)) $conn = $mysqli;
}

// إذا لم نوجد اتصال صالح نوقف التنفيذ برسالة واضحة
if (!isset($conn) || !($conn instanceof mysqli)) {
    die("خطأ: لم يتم العثور على اتصال قاعدة البيانات. عدّل file db.php ليعرّف \$conn (mysqli) أو \$mysqli.");
}

// فلاش ميسج
$flash = $_SESSION['flash'] ?? null;
if ($flash) unset($_SESSION['flash']);

// ==== إضافة عميل ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $account_limit = (float)($_POST['account_limit'] ?? 0);
    $balance = (float)($_POST['balance'] ?? 0);

    if ($name === '') {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => '⚠️ من فضلك أدخل اسم العميل.'];
        header("Location: manage_customers.php");
        exit;
    }

    // حالة الحساب تعتمد على المقارنة
    $status = ($balance > $account_limit) ? 'موقوف' : 'نشط';

    // إدراج باستخدام prepare
    $stmt = $conn->prepare("INSERT INTO customers (name, phone, address, account_limit, balance, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('sssdds', $name, $phone, $address, $account_limit, $balance, $status);
    if ($stmt->execute()) {
        $_SESSION['flash'] = ['type' => 'success', 'msg' => ($status === 'موقوف' ? '⚠️ تم إضافة العميل لكن تم إيقاف الحساب لأن الرصيد تجاوز الحد الأقصى.' : '✅ تم إضافة العميل بنجاح.')];
    } else {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => '❌ فشل الإضافة: ' . htmlspecialchars($stmt->error)];
    }
    $stmt->close();
    header("Location: manage_customers.php");
    exit;
}

// ==== تعديل عميل ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $account_limit = (float)($_POST['account_limit'] ?? 0);
    $balance = (float)($_POST['balance'] ?? 0);

    if ($id <= 0 || $name === '') {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => '⚠️ بيانات غير كاملة للتعديل.'];
        header("Location: manage_customers.php");
        exit;
    }

    $status = ($balance > $account_limit) ? 'موقوف' : 'نشط';

    $stmt = $conn->prepare("UPDATE customers SET name=?, phone=?, address=?, account_limit=?, balance=?, status=? WHERE id=?");
    $stmt->bind_param('sssddsi', $name, $phone, $address, $account_limit, $balance, $status, $id);
    if ($stmt->execute()) {
        $_SESSION['flash'] = ['type' => 'success', 'msg' => ($status === 'موقوف' ? '⚠️ تم تعديل العميل وتم إيقاف الحساب لتجاوز الحد الأقصى.' : '✅ تم تحديث بيانات العميل.')];
    } else {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => '❌ فشل التحديث: ' . htmlspecialchars($stmt->error)];
    }
    $stmt->close();
    header("Location: manage_customers.php");
    exit;
}

// ==== حذف عميل ====
if (isset($_GET['delete'])) {
    $delId = intval($_GET['delete']);
    if ($delId > 0) {
        $stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->bind_param('i', $delId);
        if ($stmt->execute()) {
            $_SESSION['flash'] = ['type' => 'success', 'msg' => '✅ تم حذف العميل.'];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => '❌ فشل الحذف: ' . htmlspecialchars($stmt->error)];
        }
        $stmt->close();
    }
    header("Location: manage_customers.php");
    exit;
}

// ==== جلب كل العملاء ====
$rows = [];
$res = $conn->query("SELECT * FROM customers ORDER BY id DESC");
if ($res) {
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $res->free();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>إدارة العملاء</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen">

<header class="bg-blue-700 p-4">
  <div class="max-w-6xl mx-auto flex justify-between items-center">
    <h1 class="text-xl font-bold">إدارة العملاء</h1>
    <a href="dashboard_admin.php" class="bg-gray-800 px-3 py-1 rounded">🏠 لوحة التحكم</a>
  </div>
</header>

<main class="max-w-6xl mx-auto p-6 space-y-6">

  <!-- فلاش ميسج -->
  <?php if (!empty($flash)): ?>
    <div class="p-3 rounded <?= $flash['type'] === 'success' ? 'bg-green-600' : 'bg-amber-600' ?>">
      <?= htmlspecialchars($flash['msg']) ?>
    </div>
  <?php endif; ?>

  <!-- نموذج الإضافة -->
  <section class="bg-gray-800 p-6 rounded-lg shadow">
    <h2 class="text-lg font-semibold mb-4">إضافة عميل جديد</h2>
    <form method="post" class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <input type="hidden" name="action" value="add">
      <input name="name" placeholder="الاسم" required class="p-2 rounded bg-gray-700 text-white">
      <input name="phone" placeholder="الهاتف" class="p-2 rounded bg-gray-700 text-white">
      <input name="address" placeholder="العنوان" class="p-2 rounded bg-gray-700 text-white">
      <input type="number" step="0.01" name="account_limit" placeholder="الحد الأقصى للحساب" value="0.00" class="p-2 rounded bg-gray-700 text-white">
      <input type="number" step="0.01" name="balance" placeholder="الرصيد الحالي" value="0.00" class="p-2 rounded bg-gray-700 text-white">
      <button type="submit" class="bg-green-600 hover:bg-green-700 text-white p-2 rounded col-span-full">إضافة العميل</button>
    </form>
  </section>

  <!-- قائمة العملاء -->
  <section class="bg-gray-800 p-6 rounded-lg shadow">
    <h2 class="text-lg font-semibold mb-4">قائمة العملاء (<?= count($rows) ?>)</h2>

    <div class="overflow-x-auto">
      <table class="w-full text-sm text-right">
        <thead class="bg-gray-700">
          <tr>
            <th class="p-2 border border-gray-600">#</th>
            <th class="p-2 border border-gray-600">الاسم</th>
            <th class="p-2 border border-gray-600">الهاتف</th>
            <th class="p-2 border border-gray-600">الحد الأقصى</th>
            <th class="p-2 border border-gray-600">الرصيد</th>
            <th class="p-2 border border-gray-600">الحالة</th>
            <th class="p-2 border border-gray-600 no-print">إجراءات</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($rows) === 0): ?>
            <tr><td colspan="7" class="p-4 text-center text-gray-400">لا يوجد عملاء</td></tr>
          <?php else: ?>
            <?php foreach ($rows as $r): ?>
              <tr class="hover:bg-gray-700">
                <td class="p-2 border border-gray-600"><?= (int)$r['id'] ?></td>
                <td class="p-2 border border-gray-600"><?= htmlspecialchars($r['name']) ?></td>
                <td class="p-2 border border-gray-600"><?= htmlspecialchars($r['phone']) ?></td>
                <td class="p-2 border border-gray-600"><?= number_format((float)$r['account_limit'],2) ?></td>
                <td class="p-2 border border-gray-600"><?= number_format((float)$r['balance'],2) ?></td>
                <td class="p-2 border border-gray-600"><?= htmlspecialchars($r['status']) ?></td>
                <td class="p-2 border border-gray-600">
                  <button class="editBtn bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded"
                          data-client='<?= htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'>✏️ تعديل</button>
                  <a class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded" href="?delete=<?= (int)$r['id'] ?>" onclick="return confirm('هل تريد حذف هذا العميل؟')">🗑️ حذف</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

</main>

<!-- مودال التعديل -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-60 hidden items-center justify-center z-50">
  <div class="bg-gray-800 rounded-lg w-96 p-6">
    <h3 class="text-lg font-bold mb-3">تعديل بيانات العميل</h3>
    <form method="post" id="editForm" class="space-y-3">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit_id">
      <div><input id="edit_name" name="name" required class="w-full p-2 rounded bg-gray-700 text-white"></div>
      <div><input id="edit_phone" name="phone" class="w-full p-2 rounded bg-gray-700 text-white"></div>
      <div><input id="edit_address" name="address" class="w-full p-2 rounded bg-gray-700 text-white"></div>
      <div><input id="edit_account_limit" name="account_limit" type="number" step="0.01" class="w-full p-2 rounded bg-gray-700 text-white"></div>
      <div><input id="edit_balance" name="balance" type="number" step="0.01" class="w-full p-2 rounded bg-gray-700 text-white"></div>
      <div>
        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white p-2 rounded">حفظ التعديلات</button>
      </div>
    </form>
    <div class="mt-3">
      <button onclick="closeEdit()" class="w-full bg-gray-600 hover:bg-gray-700 p-2 rounded text-white">إلغاء</button>
    </div>
  </div>
</div>

<script>
  // فتح مودال وتعبئة الحقول من data-client
  document.querySelectorAll('.editBtn').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const data = JSON.parse(btn.getAttribute('data-client'));
      document.getElementById('edit_id').value = data.id;
      document.getElementById('edit_name').value = data.name || '';
      document.getElementById('edit_phone').value = data.phone || '';
      document.getElementById('edit_address').value = data.address || '';
      document.getElementById('edit_account_limit').value = parseFloat(data.account_limit || 0).toFixed(2);
      document.getElementById('edit_balance').value = parseFloat(data.balance || 0).toFixed(2);
      document.getElementById('editModal').classList.remove('hidden');
      document.getElementById('editModal').classList.add('flex');
    });
  });

  function closeEdit(){
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
  }

  // اغلاق عند الضغط خارح المودال
  document.getElementById('editModal').addEventListener('click', function(e){
    if (e.target === this) closeEdit();
  });

  // اغلاق بمفتاح Esc
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') closeEdit();
  });
</script>

</body>
</html>
