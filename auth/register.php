<?php
require_once(__DIR__ . "/../includes/db.php");

$errors = [];
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username         = trim($_POST['username']);
    $email            = trim($_POST['email']);
    $password         = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($username)) $errors[] = "Username is required.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (empty($password)) $errors[] = "Password is required.";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match.";

    if (empty($errors)) {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $sql  = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $username, $email, $hashed_password);

        try {

            $stmt->execute();
            header("Location: login.php");
            exit();

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() == 1062) {
                $error_msg = "Username or email already exists.";
            } else {
                $error_msg = "Something went wrong. Please try again.";
            }
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Outdoor</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/Outdoor_transparent.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/Outdoor_transparent.png">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="top-logo">
    <img src="../assets/images/Outdoor_transparent.png" alt="Outdoor logo">
</div>

<div class="auth-container">

    <div class="auth-card">

        <h2>Create account</h2>

        <p>Join the community. Go outside.</p>

        <?php if ($error_msg): ?>
            <div class="error"><?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endforeach; ?>

        <form method="POST">
            <input type="text"     name="username"         placeholder="Username">
            <input type="email"    name="email"            placeholder="Email">
            <input type="password" name="password"         placeholder="Password">
            <input type="password" name="confirm_password" placeholder="Confirm password">
            <button type="submit">Create account</button>
        </form>

        <a href="login.php">Already have an account? Sign in</a>

    </div>

</div>

</body>
</html>