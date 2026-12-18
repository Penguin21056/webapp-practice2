<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
header("Content-Type: text/html; charset=utf-8");
require "config.php";

// ---------- ตัวช่วย ----------
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8"); }
function cover_src($img) { return strpos($img, "/") !== false ? $img : "covers/" . $img; }
function prep($conn, $sql) {
    $s = $conn->prepare($sql);
    if (!$s) { die("SQL ผิดพลาด: " . $conn->error); }
    return $s;
}

// ---------- ดึงหนังสือ ----------
// ถ้าชื่อคอลัมน์ในตาราง books ไม่ตรง ให้แก้ 2 บรรทัด SELECT ด้านล่าง
// และ $b["..."] ในส่วนการ์ด (id, title, author, image)
$q = trim($_GET["q"] ?? "");
if ($q !== "") {
    $like = "%" . $q . "%";
    $stmt = prep($conn, "SELECT id, title, author, image FROM books WHERE title LIKE ? OR author LIKE ? ORDER BY title");
    $stmt->bind_param("ss", $like, $like);
} else {
    $stmt = prep($conn, "SELECT id, title, author, image FROM books ORDER BY title");
}
$stmt->execute();
$result = $stmt->get_result();
$total = $result->num_rows;
?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="content-type" content="text/html; charset=UTF-8">
<title>Home - ห้องสมุด</title>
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
<tr>
<td align="center">
<form name="searchform" action="home.php" method="get">
<input size="40" name="q" placeholder="ค้นหาชื่อหนังสือหรือผู้แต่ง" value="<?= e($q) ?>">
<input value="ค้นหา" type="submit">
</form>
</td>
</tr>
</tbody>
</table>

<br>

<table width="900" align="center" cellpadding="0" cellspacing="0" border="0">
<tbody>
<tr>
<td>
<h2><font color="#2d5a3d"><?= $q !== "" ? "ผลการค้นหา" : "หนังสือทั้งหมด" ?></font></h2>
<?php if ($q !== ""): ?>
<p>ค้นหา "<?= e($q) ?>" พบ <?= $total ?> เล่ม | <a href="home.php">ดูทั้งหมด</a></p>
<?php endif; ?>
</td>
</tr>
</tbody>
</table>

<?php if ($total === 0): ?>

<table width="900" align="center"><tbody><tr><td align="center">
<p>ไม่พบหนังสือ</p>
</td></tr></tbody></table>

<?php else: ?>

<!-- ตารางการ์ด: แถวละ 5 ใบ -->
<table width="900" align="center" cellpadding="10" cellspacing="0" border="0">
<tbody>
<tr>
<?php
$i = 0;
while ($b = $result->fetch_assoc()) {
    if ($i > 0 && $i % 5 === 0) { ?>
</tr>
<tr>
<?php } $i++; ?>

<!-- เริ่มการ์ด -->
<td width="20%" align="center" valign="top" bgcolor="#ffffff">
<a href="book.php?id=<?= (int)$b["id"] ?>">
<?php if (!empty($b["image"])): ?>
<img src="<?= e(cover_src($b["image"])) ?>" width="150" height="220" border="0" alt="">
<?php else: ?>
<table width="150" height="220" bgcolor="#dddddd" border="0"><tbody><tr><td align="center">ไม่มีรูปปก</td></tr></tbody></table>
<?php endif; ?>
</a>
<br>
<b><a href="book.php?id=<?= (int)$b["id"] ?>"><?= e($b["title"]) ?></a></b>
<br>
<font color="#777777"><?= e($b["author"]) ?></font>
</td>
<!-- จบการ์ด -->

<?php }
// เติมช่องว่างให้แถวสุดท้ายครบ 5 ช่อง
while ($i % 5 !== 0) { echo "<td width=\"20%\"></td>"; $i++; }
?>
</tr>
</tbody>
</table>

<?php endif; ?>

<br><br>
</body>
</html>
