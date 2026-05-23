<?php
/*
|--------------------------------------------------------------------------
| Outdoor Social Platform — Authentication System
|--------------------------------------------------------------------------
| Portfolio Overview:
| - Secure PHP/MySQL authentication flow using prepared statements
| - Session-based login persistence and protected route architecture
| - Demonstrates backend form validation, password hashing verification,
|   and clean separation of concerns using modular includes
| - Designed as part of a custom-built social media web application
|--------------------------------------------------------------------------
*/

require_once(__DIR__ . "/../includes/db.php");

/*
|--------------------------------------------------------------------------
| Session Initialization
|--------------------------------------------------------------------------
| Starts persistent user sessions for authenticated navigation across
| the platform. Sessions are used to securely track logged-in users.
|--------------------------------------------------------------------------
*/
session_start();

/*
|--------------------------------------------------------------------------
| Error State Management
|--------------------------------------------------------------------------
| Centralized error variable used to provide user-facing validation and
| authentication feedback within the UI.
|--------------------------------------------------------------------------
*/
$error = '';

/*
|--------------------------------------------------------------------------
| Login Form Processing
|--------------------------------------------------------------------------
| Handles POST requests from the sign-in form. Input is sanitized and
| validated before querying the database.
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    /*
    |--------------------------------------------------------------------------
    | Input Sanitization
    |--------------------------------------------------------------------------
    | Removes unnecessary whitespace from credentials before validation.
    | Demonstrates basic backend input handling practices.
    |--------------------------------------------------------------------------
    */
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    /*
    |--------------------------------------------------------------------------
    | Required Field Validation
    |--------------------------------------------------------------------------
    | Prevents empty form submissions from reaching database queries.
    |--------------------------------------------------------------------------
    */
    if (empty($username) || empty($password)) {

        $error = "Please enter both username and password.";

    } else {

        /*
        |--------------------------------------------------------------------------
        | Secure User Lookup Query
        |--------------------------------------------------------------------------
        | Uses prepared statements to prevent SQL injection vulnerabilities.
        | Queries the database for a matching username.
        |--------------------------------------------------------------------------
        */
        $sql = "SELECT * FROM users WHERE username = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();

        /*
        |--------------------------------------------------------------------------
        | User Authentication Logic
        |--------------------------------------------------------------------------
        | Verifies whether the user exists before checking password hashes.
        |--------------------------------------------------------------------------
        */
        if ($result->num_rows > 0) {

            /*
            |--------------------------------------------------------------------------
            | User Data Retrieval
            |--------------------------------------------------------------------------
            | Fetches authenticated user information from the database.
            |--------------------------------------------------------------------------
            */
            $user = $result->fetch_assoc();

            /*
            |--------------------------------------------------------------------------
            | Password Hash Verification
            |--------------------------------------------------------------------------
            | Uses PHP's built-in password_verify() for secure comparison
            | against hashed credentials stored in the database.
            |--------------------------------------------------------------------------
            */
            if (password_verify($password, $user['password'])) {

                /*
                |--------------------------------------------------------------------------
                | Session Authentication State
                |--------------------------------------------------------------------------
                | Stores user identifiers inside the session for protected page
                | access and personalized platform functionality.
                |--------------------------------------------------------------------------
                */
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];

                /*
                |--------------------------------------------------------------------------
                | Post-Login Redirect
                |--------------------------------------------------------------------------
                | Redirects authenticated users to the main social dashboard.
                |--------------------------------------------------------------------------
                */
                header("Location: ../pages/dashboard.php");
                exit();

            } else {

                /*
                |--------------------------------------------------------------------------
                | Invalid Password Handling
                |--------------------------------------------------------------------------
                | Returns authentication feedback without exposing sensitive
                | system-level details.
                |--------------------------------------------------------------------------
                */
                $error = "Invalid password.";
            }

        } else {

            /*
            |--------------------------------------------------------------------------
            | Unknown User Handling
            |--------------------------------------------------------------------------
            | Displays feedback when a username does not exist in the system.
            |--------------------------------------------------------------------------
            */
            $error = "User not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <!--
    |--------------------------------------------------------------------------
    | Core Page Metadata
    |--------------------------------------------------------------------------
    | Defines responsive scaling and document encoding for cross-device
    | compatibility.
    |--------------------------------------------------------------------------
    -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Application browser tab title -->
    <title>Sign in</title>

    <!--
    |--------------------------------------------------------------------------
    | Brand Icon Configuration
    |--------------------------------------------------------------------------
    | Provides custom favicon branding across browser tabs and devices.
    |--------------------------------------------------------------------------
    -->
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/Outdoor_transparent.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/Outdoor_transparent.png">

    <!-- Main shared application stylesheet -->
    <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>

<!--
|--------------------------------------------------------------------------
| Persistent Brand Logo
|--------------------------------------------------------------------------
| Fixed-position logo component reinforcing platform identity throughout
| the authentication experience.
|--------------------------------------------------------------------------
-->
<div class="top-logo">
    <img src="../assets/images/Outdoor_transparent.png" alt="Outdoor logo">
</div>

<!--
|--------------------------------------------------------------------------
| Authentication Layout Wrapper
|--------------------------------------------------------------------------
| Fullscreen centered authentication interface optimized for desktop
| and mobile responsiveness.
|--------------------------------------------------------------------------
-->
<div class="auth-container">

    <!-- Main authentication card component -->
    <div class="auth-card">

        <!-- User-facing welcome messaging -->
        <h2>Welcome back</h2>

        <p>Sign in and get back outside.</p>

        <!--
        |--------------------------------------------------------------------------
        | Dynamic Error Feedback Rendering
        |--------------------------------------------------------------------------
        | Displays backend validation/authentication errors directly inside
        | the UI when login attempts fail.
        |--------------------------------------------------------------------------
        -->
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!--
        |--------------------------------------------------------------------------
        | Login Form
        |--------------------------------------------------------------------------
        | Credential submission form using POST requests for secure handling.
        |--------------------------------------------------------------------------
        -->
        <form method="POST">

            <!-- Username input field -->
            <input type="text" name="username" placeholder="Username">

            <!-- Password input field -->
            <input type="password" name="password" placeholder="Password">

            <!-- Primary login action -->
            <button type="submit">Sign in</button>

        </form>

        <!-- Secondary navigation path for new users -->
        <a href="register.php">Don't have an account? Create one</a>

    </div>

</div>

</body>
</html>