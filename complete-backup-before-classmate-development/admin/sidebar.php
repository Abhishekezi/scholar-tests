<?php
// admin/sidebar.php - NEW AND IMPROVED ROUTER

// Ensure session is started for role check
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<aside class="site-sidebar scrollbar-enabled" data-suppress-scroll-x="true">
    <nav class="sidebar-nav">
        <ul class="nav in side-menu">
            <?php
            // Check the role and include ONLY the list items (<li>)
            if (isset($_SESSION['role'])) {
                $role = $_SESSION['role'];

                if ($role === 'super_admin' || $role === 'sub_admin') {
                    // Include the menu items for Admins
                    include_once __DIR__ . '/sidebar-admin.php';
                } elseif ($role === 'institute' || $role === 'teacher') {
                    // Include the menu items for Institutes and Teachers
                    include_once __DIR__ . '/sidebar-institute.php';
                }
            } else {
                // Fallback if role is not set
                echo '<li><a href="login.php"><i class="list-icon feather feather-log-in"></i><span class="hide-menu">Login</span></a></li>';
            }
            ?>
        </ul>
    </nav>
</aside>