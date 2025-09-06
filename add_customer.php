<?php
session_start();
require_once 'db.php'; // ملف الاتصال بقاعدة البيانات

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $limit   = (float)($_POST['account_limit'] ?? 0);
    $status  = $_POST['status'] ?? 'نشط';

    if ($name && $phone) {
        try {
            $stmt = $pdo->prepare("INSERT INTO customers (name, phone, address, account_limit, balance, status, created_at) 
                                   VALUES (?, ?, ?, ?, 0, ?, NOW())");
            $stmt->execute([$name, $phone, $address, $limit, $status]);

            $_SESSION['success'] = "تمت إضافة العميل بنجاح.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "خطأ أثناء إضافة العميل: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "الاسم ورقم الهاتف مطلوبان.";
    }
}

header("Location: customers.php");
exit;
