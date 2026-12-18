<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
header("Content-Type: text/html; charset=utf-8");
require "config.php";

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8"); }
function cover_src($img) { return strpos($img, "/") !== false ? $img : "covers/" . $img; }
function prep($conn, $sql) {
    $s = $conn->prepare($sql);
    if (!$s) { die("SQL ผิดพลาด: " . $conn->error); }
    return $s;
}

$book_id = trim((string)($_GET["book_id"] ?? $_GET["id"] ?? ""));
if ($book_id === "") {
    die("ไม่พบหนังสือเล่มนี้ <a href='home.php'>กลับหน้าแรก</a>");
}

$stmt = prep($conn, "SELECT book_id, title, author, image, stock FROM books WHERE book_id = ?");
$stmt->bind_param("s", $book_id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$book) {
    die("ไม่พบหนังสือเล่มนี้ <a href='home.php'>กลับหน้าแรก</a>");
}

// นับว่ามีกี่เล่มที่ถูกจองอยู่ แล้วคำนวณจำนวนที่เหลือ
$stmt = prep($conn, "SELECT COUNT(*) AS n FROM reservations WHERE book_id = ? AND status = 'reserved'");
$stmt->bind_param("s", $book_id);
$stmt->execute();
$count = (int)$stmt->get_result()->fetch_assoc()["n"];
$stmt->close();

$total_copies = (int)$book["stock"];
$remaining = max(0, $total_copies - $count);

// เช็คว่าผู้ใช้คนนี้จองเล่มนี้ไว้แล้วหรือยัง
$stmt = prep($conn, "SELECT 1 FROM reservations WHERE book_id = ? AND user_id = ? AND status = 'reserved' LIMIT 1");
$stmt->bind_param("si", $book_id, $_SESSION["user_id"]);
$stmt->execute();
$mine = (bool)$stmt->get_result()->fetch_assoc();
$stmt->close();

$msg = $_GET["msg"] ?? "";
?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="content-type" content="text/html; charset=UTF-8">
<title><?= e($book["title"]) ?></title>
</head>
<body bgcolor="#f5f5f5" text="#000000">

<!-- แถบบน -->
<table width="100%" bgcolor="#ffffff" cellpadding="15" cellspacing="0" border="0">
<tbody>
<tr>
<td width="50%"><b><font size="5">ห้องสมุดโรงเรียน</font></b></td>
<td width="50%" align="right">สวัสดี <?= e($_SESSION["username"]) ?> | <a href="logout.php">ออกจากระบบ</a></td>
</tr>
</tbody>
</table>

<!-- แถบเมนูสีเขียว -->
<table width="100%" bgcolor="#4a7c59" cellpadding="15" cellspacing="0" border="0">
<tbody>
<tr>
<td align="center">
<a href="home.php"><font color="#ffffff">Home</font></a>
&nbsp;&nbsp;&nbsp;&nbsp;
<a href="home.php"><font color="#ffffff">Books</font></a>
</td>
</tr>
</tbody>
</table>

<br>

<table width="800" align="center" bgcolor="#ffffff" cellpadding="30" cellspacing="0" border="0">
<tbody>
<tr>
<td width="250" valign="top" align="center">
<?php if (!empty($book["image"])): ?>
<img src="<?= e(cover_src($book["image"])) ?>" width="220" border="0" alt="">
<?php else: ?>
<table width="220" height="320" bgcolor="#dddddd" border="0"><tbody><tr><td align="center">ไม่มีรูปปก</td></tr></tbody></table>
<?php endif; ?>
</td>
<td valign="top">

<h2><?= e($book["title"]) ?></h2>
<p><font color="#777777">ผู้แต่ง: <?= e($book["author"]) ?></font></p>

<?php if ($msg === "ok"): ?>
<p><b><font color="#2d7a3d">จองสำเร็จแล้ว</font></b></p>
<?php elseif ($msg === "taken"): ?>
<p><b><font color="#cc0000">ขออภัย เล่มนี้ถูกจองครบแล้ว</font></b></p>
<?php elseif ($msg === "dup"): ?>
<p><b><font color="#cc0000">คุณจองเล่มนี้ไว้แล้ว</font></b></p>
<?php endif; ?>

<p>เหลือให้จอง: <b><?= $remaining ?></b> จาก <?= $total_copies ?> เล่ม</p>

<?php if ($mine): ?>
<p><b>คุณจองหนังสือเล่มนี้ไว้แล้ว</b></p>
<?php elseif ($remaining > 0): ?>
<form name="reserveform" action="reserve.php" method="post">
<input name="book_id" value="<?= e($book["book_id"]) ?>" type="hidden">
<input value="จองหนังสือเล่มนี้" type="submit">
</form>
<?php else: ?>
<p><b><font color="#cc0000">หนังสือเล่มนี้ถูกจองครบแล้ว</font></b></p>
<?php endif; ?>

<p><a href="home.php">&laquo; กลับหน้าแรก</a></p>

</td>
</tr>
</tbody>
</table>

<br><br>
</body>
</html>