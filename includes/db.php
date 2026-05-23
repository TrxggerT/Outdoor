<?php
$host     = getenv('DB_HOST')     ?: 'localhost';
$port     = getenv('DB_PORT')     ?: 3306;
$user     = getenv('DB_USER')     ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$dbname   = getenv('DB_NAME')     ?: 'logindb';

$conn = mysqli_connect($host, $user, $password, $dbname, (int)$port);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}