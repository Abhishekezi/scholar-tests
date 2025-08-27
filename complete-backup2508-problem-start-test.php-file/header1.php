<?php
// header1.php
// This is the header for the student frontend panel.

// This file assumes session_start() and auth.php have already been called.

// MONU: I have updated the paths to be absolute for reliability.
$base_photo_url = '/scholar-test-new/uploads/photos/';
$dummy_photo_url = '/scholar-test-new/assets/img/dummy-profile.png';

// MONU: Simplified logic. Default to the dummy photo first.
$display_photo_url = $dummy_photo_url;

if (isset($_SESSION['user_id']) && isset($conn)) {
    $user_id = $_SESSION['user_id'];
    
    // Fetch the photo filename directly from the database for accuracy.
    $stmt_user = mysqli_prepare($conn, "SELECT photo FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    
    if (mysqli_stmt_execute($stmt_user)) {
        $result_user = mysqli_stmt_get_result($stmt_user);
        if ($user_data = mysqli_fetch_assoc($result_user)) {
            if (!empty($user_data['photo'])) {
                $photo_filename = htmlspecialchars($user_data['photo']);
                
                // Construct the server's file path to check if the file exists.
                $photo_server_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/scholar-test-new/uploads/photos/' . $photo_filename;
                
                if (file_exists($photo_server_path)) {
                    // If the file exists, set the URL to the user's photo.
                    $display_photo_url = $base_photo_url . $photo_filename;
                }
            }
        }
    }
    mysqli_stmt_close($stmt_user);
}

$logged_in_username = $_SESSION['name'] ?? 'Student';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-s8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/pace.css">
    
    <title>Scholar Tests | Student Panel</title>
    
    <link href="https://fonts.googleapis.com/css?family=Montserrat:200,300,400,500,600%7CRoboto:400" rel="stylesheet" type="text/css">
    <link href="assets/vendors/material-icons/material-icons.css" rel="stylesheet" type="text/css">
    <link href="assets/vendors/mono-social-icons/monosocialiconsfont.css" rel="stylesheet" type="text/css">
    <link href="assets/vendors/feather-icons/feather.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/jquery.perfect-scrollbar/0.7.0/css/perfect-scrollbar.min.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.min.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick-theme.min.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/switchery/0.8.2/switchery.min.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/2.1.25/daterangepicker.min.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/jquery-footable/3.1.4/footable.bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.15/css/jquery.dataTables.min.css" rel="stylesheet" type="text/css">
    <link href="assets/css/style.css" rel="stylesheet" type="text/css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/modernizr/2.8.3/modernizr.min.js"></script>
    <script data-pace-options='{ "ajax": false, "selectors": [ "img" ]}' src="https://cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body class="sidebar-expand header-light">
    <div id="wrapper" class="wrapper">
        <nav class="navbar">
            <div class="navbar-header">
                <a href="index-student.php" class="navbar-brand">
                    <img class="logo-expand" alt="ScholarTests Logo" src="assets/img/logo.png" height="50px">
                    <img class="logo-collapse" alt="" src="assets/img/logo-icon.png">
                </a>
            </div>
            <ul class="nav navbar-nav">
                <li class="sidebar-toggle dropdown"><a href="javascript:void(0)" class="ripple"><i class="feather feather-menu list-icon fs-20"></i></a>
                </li>
            </ul>
            
            <div class="spacer"></div>
			<div class="spacer"></div>
			<div class="spacer"></div>
			<div class="spacer"></div>
			<div class="spacer"></div>

            <ul class="nav navbar-nav d-flex align-items-center">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="notificationDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="feather feather-bell"></i>
                        <span class="badge badge-danger" id="notification-count" style="position: absolute; top: 10px; right: 5px; display: none;"></span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right" id="notification-list" aria-labelledby="notificationDropdown">
                        <a class="dropdown-item" href="#">Loading...</a>
                    </div>
                </li>
                <li class="dropdown">
                    <a href="javascript:void(0);" class="dropdown-toggle dropdown-toggle-user ripple" data-toggle="dropdown">
                        <span class="avatar thumb-xs2">
                            <img src="<?php echo htmlspecialchars($display_photo_url); ?>" class="rounded-circle" alt="">
                            <i class="feather feather-chevron-down list-icon"></i>
                        </span>
                    </a>
                    
                    <div class="dropdown-menu dropdown-left dropdown-card dropdown-card-profile animated flipInY">
                        <div class="card">
                            <ul class="list-unstyled card-body">
                                <li><a href="#"><span><span class="align-middle">Welcome back, <?php echo htmlspecialchars($logged_in_username); ?>!</span></span></a></li>
                                <li><a href="user-profile.php?id=<?php echo htmlspecialchars($_SESSION['user_id'] ?? ''); ?>"><span><span class="align-middle">Manage Account</span></span></a></li>
                                <li><a href="change-pswd-student.php"><span><span class="align-middle">Change Password</span></span></a></li>
                                <li><a href="logout.php"><span><span class="align-middle">Sign Out</span></span></a></li>
                            </ul>
                        </div>
                    </div>
                </li>
            </ul>
        </nav>
        <div class="content-wrapper">