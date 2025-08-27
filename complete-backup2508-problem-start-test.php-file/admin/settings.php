<?php
// admin/settings.php - FINAL CORRECTED VERSION (with Vocab Count)

include 'includes/db.php'; 
include 'includes/auth.php'; 
include 'header.php'; 
include 'sidebar-admin.php'; 

// Ensure only Super Admin or Sub Admin can access this page
if (!isSuperAdmin() && !isSubAdmin()) {
    header("Location: index.php");
    exit();
}

$message = '';

// --- REVISED Save Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    mysqli_begin_transaction($conn);
    try {
        // --- Part 1: Always save standard application settings ---
        $setting_keys = [
            'site_name', 'admin_email', 'from_email', 'practice_test_question_count', 
            'default_test_duration', 'passing_percentage', 'vocab_display_count', // Added vocab count
            'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 
            'template_welcome_email', 'template_password_reset'
        ];
        $stmt_settings = mysqli_prepare($conn, "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($setting_keys as $key) {
            if (isset($_POST[$key])) {
                $value = $_POST[$key];
                mysqli_stmt_bind_param($stmt_settings, "ss", $key, $value);
                mysqli_stmt_execute($stmt_settings);
            }
        }
        mysqli_stmt_close($stmt_settings);

        // --- Part 2: Always save permissions settings ---
        $permissions = $_POST['permissions'] ?? [];
        
        $users_to_update_result = mysqli_query($conn, "SELECT user_id FROM users WHERE role = 'institute' OR (role = 'teacher' AND institute_id IS NULL)");
        $user_ids_to_update = [];
        while($row = mysqli_fetch_assoc($users_to_update_result)) {
            $user_ids_to_update[] = $row['user_id'];
        }

        if (!empty($user_ids_to_update)) {
            $stmt_perm = mysqli_prepare($conn, "UPDATE users SET can_use_admin_questions = ?, can_use_admin_notes = ?, can_use_admin_videos = ? WHERE user_id = ?");
            foreach ($user_ids_to_update as $user_id) {
                $can_questions = isset($permissions[$user_id]['questions']) ? 1 : 0;
                $can_notes = isset($permissions[$user_id]['notes']) ? 1 : 0;
                $can_videos = isset($permissions[$user_id]['videos']) ? 1 : 0;
                mysqli_stmt_bind_param($stmt_perm, "iiii", $can_questions, $can_notes, $can_videos, $user_id);
                mysqli_stmt_execute($stmt_perm);
            }
            mysqli_stmt_close($stmt_perm);
        }
        
        mysqli_commit($conn);
        $message = '<div class="alert alert-success">Settings saved successfully!</div>';

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $message = '<div class="alert alert-danger">An error occurred while saving settings: ' . $e->getMessage() . '</div>';
    }
}

// --- Fetch Data for Display (Unchanged) ---
$settings_result = mysqli_query($conn, "SELECT setting_key, setting_value FROM settings");
$settings = [];
while ($row = mysqli_fetch_assoc($settings_result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
function get_setting($key, $default = '') {
    global $settings;
    return $settings[$key] ?? $default;
}
$permissions_users_sql = "SELECT user_id, name, role, can_use_admin_questions, can_use_admin_notes, can_use_admin_videos FROM users WHERE role = 'institute' OR (role = 'teacher' AND institute_id IS NULL) ORDER BY role, name ASC";
$permissions_users_result = mysqli_query($conn, $permissions_users_sql);
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Settings</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Manage application-wide settings and permissions</p>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title">Application Configuration</h5>
                        <?php echo $message; ?>

                        <form action="settings.php" method="POST">
                            <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="general-tab" data-toggle="tab" href="#general" role="tab">General</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="academic-tab" data-toggle="tab" href="#academic" role="tab">Academic</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="email-tab" data-toggle="tab" href="#email" role="tab">Email</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="permissions-tab" data-toggle="tab" href="#permissions" role="tab">Permissions</a>
                                </li>
                            </ul>

                            <div class="tab-content" id="settingsTabsContent">
                                <div class="tab-pane fade show active" id="general" role="tabpanel">
                                     <div class="form-group row mt-3"><label class="col-md-3 col-form-label" for="site_name">Site Name</label><div class="col-md-9"><input type="text" id="site_name" name="site_name" class="form-control" value="<?php echo htmlspecialchars(get_setting('site_name', 'ScholarTests')); ?>"></div></div>
                                     <div class="form-group row"><label class="col-md-3 col-form-label" for="admin_email">Admin Notification Email</label><div class="col-md-9"><input type="email" id="admin_email" name="admin_email" class="form-control" value="<?php echo htmlspecialchars(get_setting('admin_email')); ?>"><small class="text-muted">This email receives system notifications.</small></div></div>
                                     <div class="form-group row"><label class="col-md-3 col-form-label" for="from_email">Outgoing Email Address</label><div class="col-md-9"><input type="email" id="from_email" name="from_email" class="form-control" value="<?php echo htmlspecialchars(get_setting('from_email')); ?>"><small class="text-muted">Emails to students will appear to be from this address.</small></div></div>
                                </div>
                                <div class="tab-pane fade" id="academic" role="tabpanel">
                                     <div class="form-group row mt-3"><label class="col-md-3 col-form-label" for="practice_test_question_count">Questions per Practice Set</label><div class="col-md-9"><input type="number" id="practice_test_question_count" name="practice_test_question_count" class="form-control" value="<?php echo htmlspecialchars(get_setting('practice_test_question_count', '15')); ?>"><small class="text-muted">The number of random questions to show in a single practice session.</small></div></div>
                                     <div class="form-group row"><label class="col-md-3 col-form-label" for="default_test_duration">Default Test Duration (Minutes)</label><div class="col-md-9"><input type="number" id="default_test_duration" name="default_test_duration" class="form-control" value="<?php echo htmlspecialchars(get_setting('default_test_duration', '30')); ?>"></div></div>
                                     <div class="form-group row"><label class="col-md-3 col-form-label" for="passing_percentage">Passing Percentage (%)</label><div class="col-md-9"><input type="number" id="passing_percentage" name="passing_percentage" class="form-control" min="0" max="100" value="<?php echo htmlspecialchars(get_setting('passing_percentage', '40')); ?>"></div></div>
                                     <div class="form-group row"><label class="col-md-3 col-form-label" for="vocab_display_count">'Words of the Day' Count</label><div class="col-md-9"><input type="number" id="vocab_display_count" name="vocab_display_count" class="form-control" min="1" value="<?php echo htmlspecialchars(get_setting('vocab_display_count', '5')); ?>"><small class="text-muted">Number of words to display on the student dashboard.</small></div></div>
                                </div>
                                <div class="tab-pane fade" id="email" role="tabpanel">
                                     <h6 class="mt-3">SMTP Settings</h6><div class="form-group row"><label class="col-md-3 col-form-label" for="smtp_host">SMTP Host</label><div class="col-md-9"><input type="text" id="smtp_host" name="smtp_host" class="form-control" value="<?php echo htmlspecialchars(get_setting('smtp_host')); ?>"></div></div><div class="form-group row"><label class="col-md-3 col-form-label" for="smtp_port">SMTP Port</label><div class="col-md-9"><input type="text" id="smtp_port" name="smtp_port" class="form-control" value="<?php echo htmlspecialchars(get_setting('smtp_port')); ?>"></div></div><div class="form-group row"><label class="col-md-3 col-form-label" for="smtp_username">SMTP Username</label><div class="col-md-9"><input type="text" id="smtp_username" name="smtp_username" class="form-control" value="<?php echo htmlspecialchars(get_setting('smtp_username')); ?>"></div></div><div class="form-group row"><label class="col-md-3 col-form-label" for="smtp_password">SMTP Password</label><div class="col-md-9"><input type="password" id="smtp_password" name="smtp_password" class="form-control" value="<?php echo htmlspecialchars(get_setting('smtp_password')); ?>"></div></div>
                                </div>

                                <div class="tab-pane fade" id="permissions" role="tabpanel">
                                    <h6 class="mt-3">Admin Content Sharing</h6>
                                    <p class="text-muted">Grant permission to Institutes and individual Teachers to use content (Questions, Notes, Videos) created by Super Admins and Sub Admins.</p>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Institute / Teacher Name</th>
                                                    <th class="text-center">Role</th>
                                                    <th class="text-center">Admin Questions</th>
                                                    <th class="text-center">Admin Notes</th>
                                                    <th class="text-center">Admin Videos</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($user = mysqli_fetch_assoc($permissions_users_result)): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                                    <td class="text-center"><?php echo ucfirst($user['role']); ?></td>
                                                    <td class="text-center"><input type="checkbox" name="permissions[<?php echo $user['user_id']; ?>][questions]" value="1" <?php echo ($user['can_use_admin_questions'] == 1) ? 'checked' : ''; ?>></td>
                                                    <td class="text-center"><input type="checkbox" name="permissions[<?php echo $user['user_id']; ?>][notes]" value="1" <?php echo ($user['can_use_admin_notes'] == 1) ? 'checked' : ''; ?>></td>
                                                    <td class="text-center"><input type="checkbox" name="permissions[<?php echo $user['user_id']; ?>][videos]" value="1" <?php echo ($user['can_use_admin_videos'] == 1) ? 'checked' : ''; ?>></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <div class="form-group row mt-3">
                                    <div class="col-md-9 ml-md-auto btn-list">
                                        <button class="btn btn-primary btn-rounded" type="submit">Save All Settings</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>