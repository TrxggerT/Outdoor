<?php
/*
|--------------------------------------------------------------------------
| Outdoor Social Platform — User Registration System
|--------------------------------------------------------------------------
| Portfolio Overview:
| - Secure account creation flow using PHP and MySQL
| - Demonstrates backend validation, password hashing,
|   prepared statements, and exception handling
| - Designed as part of a custom-built social networking platform
| - Focused on scalable authentication architecture and clean UX
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Database Connection Import
|--------------------------------------------------------------------------
| Loads the centralized database configuration for consistent
| application-wide database access.
|--------------------------------------------------------------------------
*/
require_once(__DIR__ . "/../includes/db.php");
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <!--
    |--------------------------------------------------------------------------
    | Core Document Metadata
    |--------------------------------------------------------------------------
    | Ensures responsive rendering and proper character encoding across
    | browsers and devices.
    |--------------------------------------------------------------------------
    -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Browser tab title -->
    <title>Registration</title>

    <!--
    |--------------------------------------------------------------------------
    | Application Branding Assets
    |--------------------------------------------------------------------------
    | Custom favicon configuration for desktop and mobile browsers.
    |--------------------------------------------------------------------------
    -->
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/Outdoor_transparent.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/Outdoor_transparent.png">

    <!-- Shared application stylesheet -->
    <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>

<!--
|--------------------------------------------------------------------------
| Persistent Brand Identity Component
|--------------------------------------------------------------------------
| Fixed-position logo reinforces platform branding throughout the
| authentication flow.
|--------------------------------------------------------------------------
-->
<div class="top-logo">
    <img src="../assets/images/Outdoor_transparent.png" alt="Outdoor logo">
</div>

<!--
|--------------------------------------------------------------------------
| Authentication Layout Container
|--------------------------------------------------------------------------
| Centers the registration experience using a responsive fullscreen
| layout structure.
|--------------------------------------------------------------------------
-->
<div class="auth-container">

    <!-- Primary registration card component -->
    <div class="auth-card">

        <!-- Registration page messaging -->
        <h2>Create account</h2>

        <p>Join the community. Go outside.</p>

        <?php

        /*
        |--------------------------------------------------------------------------
        | Registration Form Processing
        |--------------------------------------------------------------------------
        | Handles account creation requests submitted through the POST form.
        |--------------------------------------------------------------------------
        */
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {

            /*
            |--------------------------------------------------------------------------
            | Input Sanitization
            |--------------------------------------------------------------------------
            | Removes unnecessary whitespace before validation and storage.
            |--------------------------------------------------------------------------
            */
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $password = trim($_POST['password']);
            $confirm_password = trim($_POST['confirm_password']);

            /*
            |--------------------------------------------------------------------------
            | Validation Error Collection
            |--------------------------------------------------------------------------
            | Uses an array-based approach to accumulate validation feedback
            | before displaying it to the user.
            |--------------------------------------------------------------------------
            */
            $errors = [];

            /*
            |--------------------------------------------------------------------------
            | Backend Validation Rules
            |--------------------------------------------------------------------------
            | Ensures required fields are completed and passwords match
            | before attempting database operations.
            |--------------------------------------------------------------------------
            */
            if (empty($username)) {
                $errors[] = "Username is required.";
            }

            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Valid email is required.";
            }

            if (empty($password)) {
                $errors[] = "Password is required.";
            }

            if ($password !== $confirm_password) {
                $errors[] = "Passwords do not match.";
            }

            /*
            |--------------------------------------------------------------------------
            | Account Creation Logic
            |--------------------------------------------------------------------------
            | Only executes database insertion when validation passes.
            |--------------------------------------------------------------------------
            */
            if (empty($errors)) {

                /*
                |--------------------------------------------------------------------------
                | Secure Password Hashing
                |--------------------------------------------------------------------------
                | Uses PHP's PASSWORD_DEFAULT algorithm to securely hash user
                | credentials before database storage.
                |--------------------------------------------------------------------------
                */
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                /*
                |--------------------------------------------------------------------------
                | Prepared User Insert Query
                |--------------------------------------------------------------------------
                | Uses prepared statements to prevent SQL injection attacks.
                |--------------------------------------------------------------------------
                */
                $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "sss",
                    $username,
                    $email,
                    $hashed_password
                );

                try {

                    /*
                    |--------------------------------------------------------------------------
                    | User Account Creation
                    |--------------------------------------------------------------------------
                    | Executes secure database insertion for new user records.
                    |--------------------------------------------------------------------------
                    */
                    $stmt->execute();

                    /*
                    |--------------------------------------------------------------------------
                    | Post-Registration Redirect
                    |--------------------------------------------------------------------------
                    | Redirects newly registered users to the login page for
                    | authentication into the platform.
                    |--------------------------------------------------------------------------
                    */
                    header("Location: login.php");
                    exit();

                } catch (mysqli_sql_exception $e) {

                    /*
                    |--------------------------------------------------------------------------
                    | Duplicate Account Handling
                    |--------------------------------------------------------------------------
                    | Detects unique constraint violations for usernames
                    | or email addresses already registered in the system.
                    |--------------------------------------------------------------------------
                    */
                    if ($e->getCode() == 1062) {

                        echo '<div class="error">
                                Username or email already exists.
                              </div>';

                    } else {

                        /*
                        |--------------------------------------------------------------------------
                        | Generic Database Error Handling
                        |--------------------------------------------------------------------------
                        | Provides safe user-facing messaging without exposing
                        | internal system details.
                        |--------------------------------------------------------------------------
                        */
                        echo '<div class="error">
                                Something went wrong. Please try again.
                              </div>';
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Statement Cleanup
                |--------------------------------------------------------------------------
                | Frees database statement resources after execution.
                |--------------------------------------------------------------------------
                */
                $stmt->close();

            } else {

                /*
                |--------------------------------------------------------------------------
                | Validation Feedback Rendering
                |--------------------------------------------------------------------------
                | Dynamically outputs all collected validation errors to
                | improve form usability and user guidance.
                |--------------------------------------------------------------------------
                */
                foreach ($errors as $error) {

                    echo "<div class=\"error\">$error</div>";
                }
            }
        }
        ?>

        <!--
        |--------------------------------------------------------------------------
        | User Registration Form
        |--------------------------------------------------------------------------
        | Collects account credentials and profile information for new users.
        |--------------------------------------------------------------------------
        -->
        <form method="POST">

            <!-- Username field -->
            <input
                type="text"
                name="username"
                placeholder="Username"
            >

            <!-- Email field -->
            <input
                type="email"
                name="email"
                placeholder="Email"
            >

            <!-- Password field -->
            <input
                type="password"
                name="password"
                placeholder="Password"
            >

            <!-- Password confirmation field -->
            <input
                type="password"
                name="confirm_password"
                placeholder="Confirm password"
            >

            <!-- Primary registration action -->
            <button type="submit">
                Create account
            </button>

        </form>

        <!-- Secondary navigation for existing users -->
        <a href="login.php">
            Already have an account? Sign in
        </a>

    </div>

</div>

</body>
</html>