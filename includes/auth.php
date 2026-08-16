<?php
// includes/auth.php — Session guard helpers

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require admin role. Redirect to login if not logged in as admin.
 */
function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header('Location: ../login.php?error=Please+login+as+admin');
        exit;
    }
}

/**
 * Require user (student) role. Redirect to login if not authenticated.
 */
function requireUser() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php?error=Please+login+to+continue');
        exit;
    }
    if ($_SESSION['role'] !== 'user') {
        header('Location: ../admin/dashboard.php');
        exit;
    }
}

/**
 * Redirect already-logged-in visitors away from login/register pages.
 */
function redirectIfLoggedIn() {
    if (isset($_SESSION['user_id'])) {
        if ($_SESSION['role'] === 'admin') {
            header('Location: admin/dashboard.php'); exit;
        } else {
            header('Location: user/dashboard.php'); exit;
        }
    }
}
?>
