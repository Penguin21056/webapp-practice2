<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: text/html; charset=utf-8");
require "config.php";

// รับข้อมูลได้เฉพาะจากฟอร์ม (POST) เท่านั้น
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.html");
    exit;
}

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";
$confirm  = $_POST["confirm_password"] ?? "";

// ตรวจข้อมูล
if ($username === "" || $password === "") {
    die("กรุณากรอกข้อมูลให้ครบ <a href='register.html'>กลับ</a>");
}
if ($password !== $confirm) {
    die("รหัสผ่านไม่ตรงกัน <a href='register.html'>กลับ</a>");
}
if (strlen($password) < 6) {
    die("รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร <a href='register.html'>กลับ</a>");
}

// เช็คว่าชื่อผู้ใช้ซ้ำไหม
$stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    die("ชื่อผู้ใช้นี้ถูกใช้แล้ว <a href='register.html'>กลับ</a>");
}

// เข้ารหัสผ่านแล้วบันทึก
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
$stmt->bind_param("ss", $username, $hash);
$stmt->execute();

// สมัครเสร็จ ไปหน้า Login
header("Location: login.html");
exit;