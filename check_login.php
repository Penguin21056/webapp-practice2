<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: text/html; charset=utf-8");
require "config.php";

// รับข้อมูลได้เฉพาะจากฟอร์ม (POST) เท่านั้น
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit;
}

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if ($username === "" || $password === "") {
    die("กรุณากรอกข้อมูลให้ครบ <a href='login.html'>กลับ</a>");
}

// หาผู้ใช้จากชื่อ
$stmt = $conn->prepare("SELECT user_id, username, password FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// เทียบรหัสที่พิมพ์กับรหัสที่เข้ารหัสไว้ (ข้อความเดียวกันทั้งสองกรณี เพื่อไม่บอกใบ้ว่าผิดที่ชื่อหรือรหัส)
if (!$user || !password_verify($password, $user["password"])) {
    die("ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง <a href='login.html'>กลับ</a>");
}

// ล็อกอินสำเร็จ: เปลี่ยน session id แล้วจำว่าใครล็อกอินอยู่
session_regenerate_id(true);
$_SESSION["user_id"]  = (int)$user["user_id"];
$_SESSION["username"] = $user["username"];

header("Location: home.php");
exit;
