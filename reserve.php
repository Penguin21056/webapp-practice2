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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: home.php");
    exit;
}

$book_id = trim((string)($_POST["book_id"] ?? ""));
$user_id = (int)$_SESSION["user_id"];

if ($book_id === "") {
    die("ไม่พบหนังสือเล่มนี้ <a href='home.php'>กลับหน้าแรก</a>");
}

$stmt = prep($conn, "SELECT book_id FROM books WHERE book_id = ?");
$stmt->bind_param("s", $book_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $stmt->close();
    die("ไม่พบหนังสือเล่มนี้ <a href='home.php'>กลับหน้าแรก</a>");
}
$stmt->close();

// ใช้ transaction + ล็อกแถวของหนังสือเล่มนี้ กันสองคนจองเล่มสุดท้ายพร้อมกัน
$conn->begin_transaction();

// ดูจำนวนทั้งหมด (stock) ของเล่มนี้ FOR UPDATE = ล็อกไว้ คนอื่นต้องรอจนเราเสร็จ
$stmt = prep($conn, "SELECT stock FROM books WHERE book_id = ? FOR UPDATE");
$stmt->bind_param("s", $book_id);
$stmt->execute();
$stock = (int)$stmt->get_result()->fetch_assoc()["stock"];
$stmt->close();

// นับที่ถูกจองอยู่ทั้งหมด และนับของคนนี้เอง
$stmt = prep($conn, "SELECT COUNT(*) AS n, SUM(user_id = ?) AS mine FROM reservations WHERE book_id = ? AND status = 'reserved'");
$stmt->bind_param("is", $user_id, $book_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
$count = (int)$row["n"];
$mine  = (int)$row["mine"];

if ($mine > 0) {
    $result = "dup";      // คนนี้จองเล่มนี้ไว้แล้ว
} elseif ($count >= $stock) {
    $result = "taken";    // ไม่เหลือแล้ว
} else {
    $stmt = prep($conn, "INSERT INTO reservations (user_id, book_id, status) VALUES (?, ?, 'reserved')");
    $stmt->bind_param("is", $user_id, $book_id);
    $stmt->execute();
    $stmt->close();
    $result = "ok";
}

if ($result === "ok") { $conn->commit(); } else { $conn->rollback(); }

header("Location: book.php?book_id=" . urlencode($book_id) . "&msg=" . $result);
exit;
