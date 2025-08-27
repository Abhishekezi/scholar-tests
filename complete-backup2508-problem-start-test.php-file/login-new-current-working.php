<?php
// student/login.php
// This is the student login page with backend logic.

// !! WARNING: THIS CODE IS FOR DEBUGGING ONLY AND USES PLAIN TEXT PASSWORDS.
// !! DO NOT USE IN PRODUCTION ENVIRONMENTS. REVERT TO HASHING AFTER DEBUGGING.

session_start(); // Start the session at the very beginning
// Corrected include path. Assuming this file is in 'student/' and 'admin/' is a sibling.
// include 'includes/db.php';
@include 'db.php'; // Using @ to suppress errors if file not found during local design

$message = ''; // Initialize message variable for displaying feedback to the user

// Check if the form has been submitted using the POST method
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // This block remains unchanged but is kept for completeness.
    $username_or_email = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username_or_email) || empty($password)) {
        $message = '<div class="message error">Please enter both username/email and password.</div>';
    } else {
        // Fetch user data including 'name' for the welcome message
        $stmt = mysqli_prepare($conn, "SELECT user_id, name, username, password_hash, role, is_active, academic_board, class FROM users WHERE (username = ? OR email = ?) AND role = 'student'");
        mysqli_stmt_bind_param($stmt, "ss", $username_or_email, $username_or_email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            if ($row['is_active']) {
                if ($password === $row['password_hash']) {
                    $_SESSION['user_id'] = $row['user_id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['name'] = $row['name'] ?? $row['username'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['academic_board'] = $row['academic_board'];
                    $_SESSION['class'] = $row['class'];

                    header("Location: index-student.php");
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

if (isset($conn) && is_object($conn)) {
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Scholar Tests</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            overflow: hidden;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }

        .shape {
            position: absolute;
            list-style: none;
            display: block;
            animation: float 25s linear infinite;
            bottom: -200px;
            color: rgba(255, 255, 255, 0.15); /* Color for text/icon shapes */
            font-weight: bold;
            text-align: center;
        }

        /* Styles for pure CSS shapes (circles, squares) */
        .shape.circle, .shape.square {
             background: rgba(255, 255, 255, 0.1);
             color: transparent; /* Hide text color for these shapes */
        }
        .shape.circle { border-radius: 50%; }

        /* Positioning and sizing for all shapes */
        .shape:nth-child(1) { left: 10%; width: 80px; height: 80px; animation-delay: 0s; } /* Square */
        .shape:nth-child(2) { left: 20%; width: 30px; height: 30px; animation-delay: 2s; animation-duration: 17s; } /* Circle */
        .shape:nth-child(3) { left: 85%; font-size: 80px; animation-delay: 4s; } /* Atom Icon */
        .shape:nth-child(4) { left: 40%; width: 60px; height: 60px; animation-delay: 0s; animation-duration: 22s; } /* Circle */
        .shape:nth-child(5) { left: 65%; font-size: 40px; animation-delay: 0s; } /* Plus Sign */
        .shape:nth-child(6) { left: 75%; width: 110px; height: 110px; animation-delay: 3s; } /* Square */
        .shape:nth-child(7) { left: 35%; font-size: 120px; animation-delay: 7s; } /* Flask Icon */
        .shape:nth-child(8) { left: 50%; width: 25px; height: 25px; animation-delay: 15s; animation-duration: 45s; } /* Circle */
        .shape:nth-child(9) { left: 25%; font-size: 50px; animation-delay: 2s; animation-duration: 35s; } /* Question Mark */
        .shape:nth-child(10) { left: 90%; font-size: 100px; animation-delay: 10s; animation-duration: 20s; } /* Divide Sign */
        .shape:nth-child(11) { left: 5%; font-size: 30px; animation-delay: 8s; animation-duration: 28s; } /* Times Sign */

        @keyframes float {
            0% { transform: translateY(0) rotate(0deg); opacity: 1; }
            100% { transform: translateY(-120vh) rotate(720deg); opacity: 0; }
        }

        .login-container {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 1;
        }

        .input-group { position: relative; }
        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #D1D5DB; /* gray-300 */
        }
        .form-input {
            /* FIX: Increased padding-left to prevent text from overlapping the icon */
            padding-left: 48px !important;
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .form-input::placeholder { color: #E5E7EB; }
        .form-input:focus {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
            color: #fff;
        }

        .login-btn {
            background: linear-gradient(to right, #10B981, #34D399);
            border: none;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

    <ul class="floating-shapes">
        <li class="shape square"></li>
        <li class="shape circle"></li>
        <li class="shape"><i class="fas fa-atom"></i></li>
        <li class="shape circle"></li>
        <li class="shape" style="font-size: 50px;">+</li>
        <li class="shape square"></li>
        <li class="shape"><i class="fas fa-flask"></i></li>
        <li class="shape circle"></li>
        <li class="shape" style="font-size: 60px;">?</li>
        <li class="shape"><i class="fas fa-divide"></i></li>
        <li class="shape" style="font-size: 30px;">&times;</li>
    </ul>

    <div class="login-container rounded-2xl shadow-2xl w-full max-w-md p-8 text-white relative">

        <header class="text-center mb-8">
            <div class="flex justify-center items-center space-x-4 mb-4">
                 <div class="bg-white/20 p-3 rounded-full inline-block">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                </div>
                <h1 class="text-3xl font-bold">Scholar Tests</h1>
            </div>
            <h2 class="text-xl text-gray-200">Welcome Back, Scholar!</h2>
        </header>

        <?php if (!empty($message)): ?>
            <div class="mb-4 text-center p-3 rounded-md <?php echo strpos($message, 'error') !== false ? 'bg-red-500/50' : 'bg-green-500/50'; ?>">
                <?php echo strip_tags($message); ?>
            </div>
        <?php endif; ?>

        <main>
            <form action="login.php" method="POST" class="space-y-6">
                <div class="input-group">
                    <i class="fas fa-user input-icon"></i>
                    <input id="username" name="username" type="text" autocomplete="username" required
                           placeholder="Username or Email"
                           class="form-input appearance-none block w-full px-3 py-3 rounded-md shadow-sm focus:outline-none sm:text-sm">
                </div>

                <div class="input-group">
                     <i class="fas fa-lock input-icon"></i>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           placeholder="Password"
                           class="form-input appearance-none block w-full px-3 py-3 rounded-md shadow-sm focus:outline-none sm:text-sm">
                </div>

                <div class="text-right text-sm">
                    <a href="#" class="font-medium text-gray-200 hover:text-white">
                        Forgot Password?
                    </a>
                </div>

                <div>
                    <button type="submit"
                            class="login-btn w-full flex justify-center py-3 px-4 rounded-lg shadow-lg text-white font-semibold transition-transform transform hover:scale-105">
                        Log In
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center">
                <p class="text-sm text-gray-200">
                    Not a member?
                    <a href="#" class="font-bold text-white hover:underline">
                        Sign Up
                    </a>
                </p>
            </div>
        </main>

    </div>

</body>
</html>