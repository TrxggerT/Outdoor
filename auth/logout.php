<?php
/*
|--------------------------------------------------------------------------
| Outdoor Social Platform — Logout Handler
|--------------------------------------------------------------------------
| Portfolio Overview:
| - Secure session termination system for authenticated users
| - Demonstrates session lifecycle management in PHP
| - Includes cookie invalidation for improved security practices
| - Part of a custom-built social networking platform architecture
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Session Initialization
|--------------------------------------------------------------------------
| Starts the active session so all stored authentication data can be
| accessed and safely removed during logout.
|--------------------------------------------------------------------------
*/
session_start();

/*
|--------------------------------------------------------------------------
| Session Variable Cleanup
|--------------------------------------------------------------------------
| Removes all session variables currently stored for the authenticated
| user, ensuring no residual application state remains.
|--------------------------------------------------------------------------
*/
session_unset();

/*
|--------------------------------------------------------------------------
| Session Cookie Invalidation
|--------------------------------------------------------------------------
| Extra security layer that deletes the session cookie from the browser.
| Prevents reuse of stale session identifiers after logout.
|--------------------------------------------------------------------------
*/
if (ini_get("session.use_cookies")) {

    /*
    |--------------------------------------------------------------------------
    | Retrieve Current Cookie Configuration
    |--------------------------------------------------------------------------
    | Preserves the original session cookie settings while expiring it.
    |--------------------------------------------------------------------------
    */
    $params = session_get_cookie_params();

    /*
    |--------------------------------------------------------------------------
    | Expire Session Cookie
    |--------------------------------------------------------------------------
    | Sets the session cookie expiration time in the past, forcing the
    | browser to remove the authentication token immediately.
    |--------------------------------------------------------------------------
    */
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

/*
|--------------------------------------------------------------------------
| Session Destruction
|--------------------------------------------------------------------------
| Completely destroys the active session on the server, removing all
| associated authentication data.
|--------------------------------------------------------------------------
*/
session_destroy();

/*
|--------------------------------------------------------------------------
| Post-Logout Redirect
|--------------------------------------------------------------------------
| Returns the user to the login page after session termination.
| Demonstrates controlled navigation flow after authentication events.
|--------------------------------------------------------------------------
*/
header("Location: login.php");
exit();