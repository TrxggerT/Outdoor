<?php

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "logindb"
);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}