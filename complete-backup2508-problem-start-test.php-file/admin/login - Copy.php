<?php
// admin/login.php - MODIFIED

// !! WARNING: THIS CODE IS FOR DEBUGGING ONLY AND USES PLAIN TEXT PASSWORDS.
// !! DO NOT USE IN PRODUCTION ENVIRONMENTS. REVERT TO HASHING AFTER DEBUGGING.

session_start();
include_once __DIR__ . '/includes/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username_or_email) || empty($password)) {
        $message = '<div class="message error">Please enter both username/email and password.</div>';
    } else {
        // MODIFIED: Added 'institute' and 'teacher' to the list of allowed roles for login
        $stmt = mysqli_prepare($conn, "SELECT user_id, username, password_hash, role, is_active FROM users WHERE (username = ? OR email = ?) AND role IN ('super_admin', 'sub_admin', 'institute', 'teacher')");
        mysqli_stmt_bind_param($stmt, "ss", $username_or_email, $username_or_email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            if ($row['is_active']) {
                // Direct comparison of plain text passwords
                if ($password === $row['password_hash']) {
                    $_SESSION['user_id'] = $row['user_id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'];

                    header("Location: index.php"); // Redirect to dashboard
                    exit();
                } else {
                    $message = '<div class="message error">Invalid credentials.</div>';
                }
            } else {
                $message = '<div class="message error">Your account is inactive. Please contact support.</div>';
            }
        } else {
            // MODIFIED: More generic error message
            $message = '<div class="message error">Invalid credentials or user not found.</div>';
        }
        mysqli_stmt_close($stmt);
    }
}

if (isset($conn) && is_object($conn)) {
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js"></script>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/demo/favicon.png">
    <title>Login</title>
    <link href="https://fonts.googleapis.com/css?family=Montserrat:200,300,400,500,600%7CRoboto:400" rel="stylesheet" type="text/css">
    <link href="assets/vendors/material-icons/material-icons.css" rel="stylesheet" type="text/css">
    <link href="assets/vendors/mono-social-icons/monosocialiconsfont.css" rel="stylesheet" type="text/css">
    <link href="assets/vendors/feather-icons/feather.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/jquery.perfect-scrollbar/0.7.0/css/perfect-scrollbar.min.css" rel="stylesheet" type="text/css">
    <link href="assets/css/style.css" rel="stylesheet" type="text/css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/modernizr/2.8.3/modernizr.min.js"></script>
</head>

<body class="body-bg-full profile-page">
    <div id="wrapper" class="wrapper">
        <div class="row container-min-full-height">
            <div class="col-lg-8 p-3 login-left">
                <div class="w-50">
                    <h2 class="mb-4 text-center">Welcome Back!</h2>
					<div class="mb-4 text-center">
						<img src="assets/img/logo.png" height="70px;" alt="Scholar Tests Logo">
					</div>
					<?php echo $message; ?>
                    <form class="text-center" action="" method="POST">
                        <div class="form-group">
                            <label class="text-muted" for="username">User Name or Email</label>
                            <input type="text" placeholder="User Name/User Email Id" class="form-control form-control-line" id="username" name="username" autocomplete="username" required>
                        </div>
                        <div class="form-group">
                            <label class="text-muted" for="password">Password</label>
                            <input type="password" placeholder="password" class="form-control form-control-line" id="password" name="password" autocomplete="current-password" required>
                        </div>
                        <div class="form-group no-gutters mb-5 text-center"><a href="forgot-pwd.html" id="to-recover" class="text-muted fw-700 text-uppercase heading-font-family fs-12">Forgot Password?</a>
                        </div>
                        <div class="form-group mr-b-20">
                            <button class="btn btn-block btn-rounded btn-md btn-primary text-uppercase fw-600 ripple" type="submit">Sign In</button>
                        </div>
                    </form>
                    </div>
                </div>
            <div class="col-lg-4 login-right d-lg-flex d-none pos-fixed pos-right text-inverse container-min-full-height" style="background-image: url(assets/img/site-bg-small.jpg)">
                <div class="login-content px-3 w-75 text-center">
                    <h2 class="mb-4 text-center fw-300">Scholar Tests</h2>
                    <p class="heading-font-family fw-300 letter-spacing-minus">Sign up and discover the many great features that our app provides</p><a class="btn btn-rounded btn-md btn-outline-inverse text-uppercase fw-600 ripple pd-lr-60 mr-t-200">Sign Up</a>
                    <ul class="list-inline mt-4 heading-font-family text-uppercase fs-13 mr-t-20">
                        <li class="list-inline-item"><a href="#">Academic Tests</a>
                        </li>
                        <li class="list-inline-item"><a href="#">Competitive Exams</a>
                        </li>
                        
                    </ul>
                </div>
                </div>
            </div>
        </div>
    <script src="//cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <script src="//cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script src="assets/js/material-design.js"></script>
</body>

</html>