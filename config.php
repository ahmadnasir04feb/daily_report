<?php
$host     = "localhost";
$username = "root";     // Sesuaikan dengan username MySQL Anda
$password = "";         // Sesuaikan dengan password MySQL Anda
$database = "daily_report_db";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Koneksi ke database gagal: " . $conn->connect_error);
}
?>