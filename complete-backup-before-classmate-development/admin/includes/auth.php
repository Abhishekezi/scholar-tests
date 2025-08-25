<?php
// admin/includes/auth.php

// Use this to safely start the session only if it hasn't been started already.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =============================================================
// HELPER FUNCTIONS
// =============================================================

/**
 * Checks if the currently logged-in user has an admin-level role.
 * (super_admin, sub_admin, institute, teacher)
 * @return bool True if the user is an admin-level user, false otherwise.
 */
function isAdmin() {
    if (!isset($_SESSION['role'])) {
        return false;
    }
    $admin_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
    return in_array($_SESSION['role'], $admin_roles);
}

/**
 * Checks if the currently logged-in user is a Super Admin.
 * @return bool True if the user is a Super Admin, false otherwise.
 */
function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
}

/**
 * Checks if the currently logged-in user is an Institute.
 * @return bool True if the user is an Institute, false otherwise.
 */
function isInstitute() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'institute';
}

/**
 * Checks if the currently logged-in user is a Teacher.
 * @return bool True if the user is a Teacher, false otherwise.
 */
function isTeacher() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'teacher';
}

/**
 * Gets the user_id of the currently logged-in user.
 * @return int|null The user's ID or null if not set.
 */
function getCurrentAdminId() {
    return $_SESSION['user_id'] ?? null;
}


// =============================================================
// MAIN AUTHENTICATION CHECK
// =============================================================
// This check runs on every admin page that includes this file.

if (!isset($_SESSION['user_id']) || !isAdmin()) {
    // Redirect to login if no user ID is set or if the user does not have an admin-level role.
    header("Location: login.php"); // Adjust path if needed
    exit();
}

?>