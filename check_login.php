<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: text/html; charset=utf-8");
require "config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit;
}

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if ($username === "" || $password === "") {
    die("กรุณากรอกข้อมูลให้ครบ <a href='login.html'>กลับ</a>");
}

$stmt = $conn->prepare("SELECT user_id, username, password FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user["password"])) {
    die("ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง <a href='login.html'>กลับ</a>");
}

session_regenerate_id(true);
$_SESSION["user_id"]  = (int)$user["user_id"];
$_SESSION["username"] = $user["username"];

header("Location: home.php");
exit;