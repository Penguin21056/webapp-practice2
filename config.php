<?php
$conn = new mysqli("localhost", "root", "616102009", "database_ssr67");
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลไม่ได้: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");