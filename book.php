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

$stmt = prep($conn, "SELECT book_id, title, author, image FROM books WHERE book_id = ?");
$stmt->bind_param("s", $book_id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$book) {
    die("ไม่พบหนังสือเล่มนี้ <a href='home.php'>กลับหน้าแรก</a>");
}

$stmt = prep($conn, "SELECT user_id FROM reservations WHERE book_id = ? AND status = 'reserved' ORDER BY reservation_id DESC LIMIT 1");
$stmt->bind_param("s", $book_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

$reserved = (bool)$res;
$mine = $res && ((int)$res["user_id"] === (int)$_SESSION["user_id"]);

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
<p><b><font color="#cc0000">ขออภัย เพิ่งมีคนจองเล่มนี้ไปก่อน</font></b></p>
<?php endif; ?>

<?php if (!$reserved): ?>
<form name="reserveform" action="reserve.php" method="post">
<input name="book_id" value="<?= e($book["book_id"]) ?>" type="hidden">
<input value="จองหนังสือเล่มนี้" type="submit">
</form>
<?php elseif ($mine): ?>
<p><b>คุณจองหนังสือเล่มนี้ไว้แล้ว</b></p>
<?php else: ?>
<p><b><font color="#cc0000">หนังสือเล่มนี้ถูกจองแล้ว</font></b></p>
<?php endif; ?>

<p><a href="home.php">&laquo; กลับหน้าแรก</a></p>

</td>
</tr>
</tbody>
</table>

<br><br>
</body>
</html>