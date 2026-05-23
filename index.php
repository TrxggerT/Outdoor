<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: pages/dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Outdoor</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/Outdoor_transparent.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/images/Outdoor_transparent.png">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="top-logo">
    <img src="assets/images/Outdoor_transparent.png" alt="Outdoor logo">
</div>

<div class="auth-container">

    <div class="auth-card">

        <h2>Outdoor</h2>

        <p>Share your skies, trails, and mornings.<br>Go outside, together.</p>

        <a href="auth/login.php">
            <button>Sign in</button>
        </a>

        <a href="auth/register.php">
            <button class="btn-secondary">Create account</button>
        </a>

    </div>

</div>

</body>
</html>