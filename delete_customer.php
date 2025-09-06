<?php
session_start();
require_once 'db.php'; // اتصال بقاعدة البيانات

// التحقق من وجود ID
if (!isset($_GET['id'])) {
    die("لم يتم تحديد العميل المطلوب.");
}

$customer_id = intval($_GET['id']);

// حذف العميل
$stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
if ($stmt->execute([$customer_id])) {
    header("Location: customers.php?msg=deleted");
    exit;
} else {
    echo "فشل الحذف.";
}
?>
