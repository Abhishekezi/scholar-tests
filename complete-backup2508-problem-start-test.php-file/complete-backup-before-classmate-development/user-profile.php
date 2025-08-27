<?php
// student/user-profile.php
// This file displays the profile of the logged-in student.

session_start();
// Corrected include path to db.php.
include 'includes/db.php';
// Include student authentication file
include 'includes/auth-student.php';

$message = '';
$student_data = null;
$user_id = $_SESSION['user_id'] ?? null;

// Fetch student data from the database
if ($user_id) {
    $stmt_fetch = mysqli_prepare($conn, "SELECT u.*, ab.board_name, cl.class_name FROM users u LEFT JOIN academic_boards ab ON u.academic_board = ab.board_id LEFT JOIN classes cl ON u.class = cl.class_id WHERE u.user_id = ? AND u.role = 'student'");
    mysqli_stmt_bind_param($stmt_fetch, "i", $user_id);
    mysqli_stmt_execute($stmt_fetch);
    $result_fetch = mysqli_stmt_get_result($stmt_fetch);
    $student_data = mysqli_fetch_assoc($result_fetch);
    mysqli_stmt_close($stmt_fetch);
}

// Display messages from session after a redirect
if (isset($_SESSION['success_message'])) {
    $message = '<div class="message success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="message error">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}

// Define the dummy image path and user photo path
$dummy_image_path = 'assets/img/dummy-profile.png';
$user_photo_full_path = $dummy_image_path;
if ($student_data && !empty($student_data['photo'])) {
    $potential_user_photo_path = 'uploads/photos/' . htmlspecialchars($student_data['photo']);
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/student/' . $potential_user_photo_path)) {
        $user_photo_full_path = $potential_user_photo_path;
    }
}

include 'header1.php'; 
include 'sidebar-student.php'; 
?>
        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Your Profile</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">View and edit your profile details</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item active">Your Profile</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-12 col-md-4 widget-holder widget-full-content">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <div class="widget-user-profile">
                                    <figure class="profile-wall-img">
                                        <img src="assets/demo/user-widget-bg.jpeg" width="50px"; height="50px"; alt="User Wall">
                                    </figure>
                                    <div class="profile-body">
                               <!--         <figure class="profile-user-avatar thumb-md">
                                            <img src="<?php echo htmlspecialchars($user_photo_full_path); ?>" alt="User Wall">
                                        </figure>-->
                                        <h6 class="h3 profile-user-name"><?php echo htmlspecialchars($student_data['name'] ?? 'N/A'); ?></h6><small class="profile-user-address"><?php echo htmlspecialchars(ucwords($student_data['role'] ?? 'N/A')); ?></small>
                                        <hr class="profile-seperator">
                                        <div class="profile-user-description mb-4">
                                            <p><?php echo htmlspecialchars($student_data['city'] ?? 'No city provided'); ?>, <?php echo htmlspecialchars($student_data['school_name'] ?? 'No school provided'); ?></p>
                                        </div>
                                        <div class="mb-5"><a href="edit_student_profile.php?id=<?php echo htmlspecialchars($_SESSION['user_id']); ?>" class="btn btn-outline-primary btn-rounded btn-lg px-5 border-thick text-uppercase mr-2 mr-0-rtl ml-2-rtl fw-700 fs-11 heading-font-family">Edit Profile</a>  
                                        </div>
                                    </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <div class="col-12 col-md-8 mr-b-30">
                  <div class="tab-content">
                            <div role="tabpanel" class="tab-pane active" id="profile-tab-bordered-1">
                                <div class="contact-details-profile">
                                    <h5 class="mr-b-20" style="font-weight: bold; text-align: left; padding:5px; background-color:ffffff";>Personal Profile</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">Full name</small>  <span><?php echo htmlspecialchars($student_data['name'] ?? 'N/A'); ?></span>
                                            </div>
                                            </div>
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">Email Address</small>  <span><?php echo htmlspecialchars($student_data['email'] ?? 'N/A'); ?></span>
                                            </div>
                                            </div>
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">Contact Number</small>  <span><?php echo htmlspecialchars($student_data['mobile_number'] ?? 'N/A'); ?></span>
                                            </div>
                                            </div>
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">City</small>  <span><?php echo htmlspecialchars($student_data['city'] ?? 'N/A'); ?></span>
                                            </div>
                                            </div>
                                        <div class="contact-details-profile">
                                    <h5 class="mr-b-20">Academic Profile</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">Academic Board</small>  <span><?php echo htmlspecialchars($student_data['board_name'] ?? 'N/A'); ?></span>
                                            </div>
                                            </div>
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">School</small>  <span><?php echo htmlspecialchars($student_data['school_name'] ?? 'N/A'); ?></span>
                                            </div>
                                            </div>
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">Class</small>  <span><?php echo htmlspecialchars($student_data['class_name'] ?? 'N/A'); ?></span>
                                            </div>
                                            </div>
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">Date of Birth</small>  <span><?php echo htmlspecialchars($student_data['dob'] ?? 'N/A'); ?></span>
                                            </div>
                                        </div>
                                        </div>
                                    <hr>
                                    <h5 class="mr-b-20">Additional Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500">Username</small>  <span><?php echo htmlspecialchars($student_data['username'] ?? 'N/A'); ?></span>
                                            </div>
                                            </div>
                                        <div class="col-md-12">
                                            <div class="contact-details-cell"><small class="heading-font-family fw-500 w-25 align-self-start">Notes</small>
                                                <p class="flex-1">To beginning you're won't in, morning years one creeping. Land beginning green, good fruit blessed cattle is moving had years unto whose bring yielding god male creature stars let said thing he make. Upon
                                                    also divide abundantly grass had divided creeping. Fifth open. Forth. Wherein bring living earth he be thing which Fifth, one.</p>
                                            </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        <?php  include 'footer.php'; ?>