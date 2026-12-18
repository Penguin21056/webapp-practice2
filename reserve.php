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

$stmt = prep($conn, "INSERT INTO reservations (user_id, book_id, status) SELECT ?, ?, 'reserved' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM reservations WHERE book_id = ? AND status = 'reserved')");
$stmt->bind_param("iss", $user_id, $book_id, $book_id);
$stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

$encodedId = urlencode($book_id);
if ($affected === 0) {
    header("Location: book.php?book_id=" . $encodedId . "&msg=taken");
    exit;
}

header("Location: book.php?book_id=" . $encodedId . "&msg=ok");
exit;