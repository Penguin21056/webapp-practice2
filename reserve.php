<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
header("Content-Type: text/html; charset=utf-8");
require "config.php";

function prep($conn, $sql) {
    $s = $conn->prepare($sql);
    if (!$s) { die("SQL ผิดพลาด: " . $conn->error); }
    return $s;
}

// รับข้อมูลได้เฉพาะจากฟอร์ม (POST) เท่านั้น
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: home.php");
    exit;
}

$book_id = (int)($_POST["book_id"] ?? 0);
$user_id = (int)$_SESSION["user_id"];

// 1) เช็คว่ามีหนังสือเล่มนี้จริง
$stmt = prep($conn, "SELECT id FROM books WHERE id = ?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    die("ไม่พบหนังสือเล่มนี้ <a href='home.php'>กลับหน้าแรก</a>");
}

// 2) เช็คว่ามีคนจองไปแล้วหรือยัง
$stmt = prep($conn, "SELECT reservation_id FROM reservations WHERE book_id = ? AND status = 'reserved'");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    header("Location: book.php?id=" . $book_id . "&msg=taken");
    exit;
}

// 3) บันทึกการจอง
$stmt = prep($conn, "INSERT INTO reservations (user_id, book_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $book_id);
$stmt->execute();

header("Location: book.php?id=" . $book_id . "&msg=ok");
exit;
