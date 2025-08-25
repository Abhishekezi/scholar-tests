<?php
// admin/includes/header.php
ob_start();

// This file is included after auth.php, so the session is started and $conn is available.

// --- DYNAMIC PROFILE IMAGE LOGIC ---
$admin_photo_url = 'assets/img/dummy-profile.png'; // A reliable default dummy image
$photo_upload_base_url = '/scholar-final/uploads/photos/'; // The web-accessible path to the photos folder

if (isset($_SESSION['user_id']) && isset($conn)) {
    $admin_id = $_SESSION['user_id'];
    
    // Fetch the photo filename from the database for the current user
    $stmt_user = mysqli_prepare($conn, "SELECT photo FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_user, "i", $admin_id);
    
    if (mysqli_stmt_execute($stmt_user)) {
        $result_user = mysqli_stmt_get_result($stmt_user);
        if ($user_data = mysqli_fetch_assoc($result_user)) {
            if (!empty($user_data['photo'])) {
                $photo_filename = htmlspecialchars($user_data['photo']);
                
                // Construct the full server path to check if the file actually exists on disk
                $photo_server_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/scholar-final/uploads/photos/' . $photo_filename;
                
                if (file_exists($photo_server_path)) {
                    // If the file exists, set the URL to the user's photo
                    $admin_photo_url = $photo_upload_base_url . $photo_filename;
                }
            }
        }
    }
    mysqli_stmt_close($stmt_user);
}
// --- END DYNAMIC PROFILE IMAGE LOGIC ---
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/img/favicon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.css">
    <title>Scholar Tests Admin Dashboard</title>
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
</head>

<body class="sidebar-expand header-light">
    <div id="wrapper" class="wrapper">
        <nav class="navbar">
            <div class="navbar-header">
                <a href="index.php" class="navbar-brand">
                    <img class="logo-expand" alt="ScholarTests Logo" src="assets/img/logo.png" height="50px">
                    <img class="logo-collapse" alt="" src="assets/img/logo-icon.png">
                </a>
            </div>
            <ul class="nav navbar-nav">
                <li class="sidebar-toggle dropdown"><a href="javascript:void(0)" class="ripple"><i class="feather feather-menu list-icon fs-20"></i></a>
                </li>
            </ul>

            <div class="spacer"></div>
            <ul class="nav navbar-nav">
                <li class="dropdown">
                    <a href="javascript:void(0);" class="dropdown-toggle dropdown-toggle-user ripple" data-toggle="dropdown">
                        <span class="avatar thumb-xs2">
                            <!-- **FIX:** The src attribute is now dynamic -->
                            <img src="<?php echo $admin_photo_url; ?>" class="rounded-circle" alt="User Profile Image">
                            <i class="feather feather-chevron-down list-icon"></i>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-left dropdown-card dropdown-card-profile animated flipInY">
                        <div class="card">
                            <ul class="list-unstyled card-body">
                                <li><a href="#"><span><span class="align-middle">Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>!</span></span></a></li>
                                <li><a href="edit_admin.php?id=<?php echo htmlspecialchars($_SESSION['user_id'] ?? ''); ?>"><span><span class="align-middle">Manage Account</span></span></a></li>
                                <li><a href="change-password.php"><span><span class="align-middle">Change Password</span></span></a></li>
                                <li><a href="logout.php"><span><span class="align-middle">Sign Out</span></span></a></li>
                            </ul>
                        </div>
                    </div>
                </li>
            </ul>
        </nav>
        <div class="content-wrapper">
