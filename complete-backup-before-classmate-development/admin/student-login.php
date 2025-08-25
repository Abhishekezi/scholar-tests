<?php
// student_login.php
// This is the student login page with backend logic.

// !! WARNING: THIS CODE IS FOR DEBUGGING ONLY AND USES PLAIN TEXT PASSWORDS.
// !! DO NOT USE IN PRODUCTION ENVIRONMENTS. REVERT TO HASHING AFTER DEBUGGING.

session_start(); // Start the session at the very beginning
// Include database connection. Path is relative to the project root.
include 'includes/db.php';

$message = ''; // Initialize message variable for displaying feedback to the user

// Check if the form has been submitted using the POST method
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and escape username/email input
    $username_or_email = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    // Get the password directly from the POST data (plain text for debugging)
    $password = $_POST['password'] ?? '';

    // Basic validation for empty fields
    if (empty($username_or_email) || empty($password)) {
        $message = '<div class="message error">Please enter both username/email and password.</div>';
    } else {
        // Fetch user data including the plain-text password
        // IMPORTANT: The SQL query now checks specifically for role = 'student'
        $stmt = mysqli_prepare($conn, "SELECT user_id, username, password_hash, role, is_active, photo FROM users WHERE (username = ? OR email = ?) AND role = 'student'");
        mysqli_stmt_bind_param($stmt, "ss", $username_or_email, $username_or_email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            if ($row['is_active']) {
                // Direct comparison of plain text passwords (REPLACE WITH password_verify LATER)
                if ($password === $row['password_hash']) {
                    $_SESSION['user_id'] = $row['user_id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['photo'] = $row['photo'];

                    header("Location: student_dashboard.php");
                    exit();
                } else {
                    $message = '<div class="message error">Invalid password.</div>';
                }
            } else {
                $message = '<div class="message error">Your account is inactive. Please contact support.</div>';
            }
        } else {
            $message = '<div class="message error">No student user found with that username or email.</div>';
        }
        mysqli_stmt_close($stmt);
    }
}

// Close the database connection (important for resource management)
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
    <link rel="icon" type="image/png" sizes="16x16" href="/scholar/assets/img/favicon.png">
    <title>Scholar Tests | Student Login</title>
    <link href="https://fonts.googleapis.com/css?family=Montserrat:200,300,400,500,600%7CRoboto:400" rel="stylesheet" type="text/css">
    <link href="/scholar/assets/vendors/material-icons/material-icons.css" rel="stylesheet" type="text/css">
    <link href="/scholar/assets/vendors/mono-social-icons/monosocialiconsfont.css" rel="stylesheet" type="text/css">
    <link href="/scholar/assets/vendors/feather-icons/feather.css" rel="stylesheet" type="text/css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/jquery.perfect-scrollbar/0.7.0/css/perfect-scrollbar.min.css" rel="stylesheet" type="text/css">
    <link href="/scholar/assets/css/style.css" rel="stylesheet" type="text/css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/modernizr/2.8.3/modernizr.min.js"></script>
</head>
<body class="body-bg-full profile-page">
    <div id="wrapper" class="wrapper">
        <div class="row container-min-full-height">
            <div class="col-lg-8 p-3 login-left">
                <div class="w-50">
                    <h2 class="mb-4 text-center">Student Login</h2>
                    <div class="mb-4 text-center">
                        <img src="/scholar/assets/img/logo.png" height="70px;" alt="Scholar Tests Logo">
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
                    <p class="mt-4">
                        Are you an admin? <a href="/scholar/admin/login.php" class="fw-700">Admin Login</a>
                    </p>
                </div>
            </div>
            <div class="col-lg-4 login-right d-lg-flex d-none pos-fixed pos-right text-inverse container-min-full-height" style="background-image: url(/scholar/assets/img/site-bg-small.jpg)">
                <div class="login-content px-3 w-75 text-center">
                    <h2 class="mb-4 text-center fw-300">ScholarTests</h2>
                    <p class="heading-font-family fw-300 letter-spacing-minus">Sign in and start checking your knowledge with our online tests.</p>
                    <a href="#" class="btn btn-rounded btn-md btn-outline-inverse text-uppercase fw-600 ripple pd-lr-60 mr-t-200">Learn More</a>
                    <ul class="list-inline mt-4 heading-font-family text-uppercase fs-13 mr-t-20">
                        <li class="list-inline-item"><a href="#">Academic Tests</a></li>
                        <li class="list-inline-item"><a href="#">Competitive Exams</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.2/umd/popper.min.js"></script>
    <script src="/scholar/assets/js/bootstrap.min.js"></script>
    <script src="/scholar/assets/js/material-design.js"></script>
</body>
</html>