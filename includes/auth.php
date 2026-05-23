<?php
/*
|--------------------------------------------------------------------------
| Outdoor Social Platform — Authentication Utility Functions
|--------------------------------------------------------------------------
| Portfolio Overview:
| - Centralized authentication helper system for reusable access control
| - Demonstrates session-based user management architecture in PHP
| - Designed to support scalable protected routing and user state handling
| - Part of a modular social networking platform backend structure
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Session Initialization
|--------------------------------------------------------------------------
| Starts or resumes the active session, enabling persistent user
| authentication and application-wide access to session data.
|--------------------------------------------------------------------------
*/
session_start();

/*
|--------------------------------------------------------------------------
| Authentication Status Checker
|--------------------------------------------------------------------------
| Determines whether a user is currently authenticated by checking
| for an active session identifier.
|
| Returns:
| - true  => authenticated user session exists
| - false => guest user
|--------------------------------------------------------------------------
*/
function isLoggedIn() {

    return isset($_SESSION['user_id']);
}

/*
|--------------------------------------------------------------------------
| Protected Route Middleware
|--------------------------------------------------------------------------
| Restricts access to authenticated-only pages. Users attempting to
| access protected content without a valid session are redirected
| to the login interface.
|
| Demonstrates:
| - Route guarding
| - Session-based access control
| - Authentication flow enforcement
|--------------------------------------------------------------------------
*/
function requireLogin() {

    if (!isset($_SESSION['user_id'])) {

        /*
        |--------------------------------------------------------------------------
        | Unauthorized Access Redirect
        |--------------------------------------------------------------------------
        | Sends unauthenticated users to the login page before protected
        | content can be accessed.
        |--------------------------------------------------------------------------
        */
        header("Location: /social-app/auth/login.php");

        exit();
    }
}

/*
|--------------------------------------------------------------------------
| Current User Helper
|--------------------------------------------------------------------------
| Retrieves the authenticated user's username directly from session data.
| Used for personalized UI rendering throughout the platform.
|
| Returns:
| - username string if authenticated
| - null if no user session exists
|--------------------------------------------------------------------------
*/
function currentUser() {

    return $_SESSION['username'] ?? null;
}

/*
|--------------------------------------------------------------------------
| Logout Utility
|--------------------------------------------------------------------------
| Centralized logout handler used to terminate authenticated sessions.
| Clears all session data and redirects the user back to the login page.
|
| Demonstrates:
| - Session lifecycle management
| - Secure authentication teardown
| - Controlled redirect flow
|--------------------------------------------------------------------------
*/
function logout() {

    /*
    |--------------------------------------------------------------------------
    | Session Cleanup
    |--------------------------------------------------------------------------
    | Removes all stored authentication/session variables.
    |--------------------------------------------------------------------------
    */
    session_unset();

    /*
    |--------------------------------------------------------------------------
    | Session Destruction
    |--------------------------------------------------------------------------
    | Completely invalidates the active session on the server.
    |--------------------------------------------------------------------------
    */
    session_destroy();

    /*
    |--------------------------------------------------------------------------
    | Post-Logout Redirect
    |--------------------------------------------------------------------------
    | Returns the user to the authentication page after logout.
    |--------------------------------------------------------------------------
    */
    header("Location: ../auth/login.php");

    exit();
}
?>