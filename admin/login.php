<?php
// admin/login.php
// A combination of the modern student login design with the admin/institute/teacher login functionality.

session_start();
include_once __DIR__ . '/includes/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username_or_email) || empty($password)) {
        // Use plain text for the message
        $message = 'Please enter both username/email and password.';
    } else {
        // This query correctly targets non-student roles
        $stmt = mysqli_prepare($conn, "SELECT user_id, username, password_hash, role, is_active FROM users WHERE (username = ? OR email = ?) AND role IN ('super_admin', 'sub_admin', 'institute', 'teacher')");
        mysqli_stmt_bind_param($stmt, "ss", $username_or_email, $username_or_email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            if ($row['is_active']) {
                // For Production, you MUST use password_verify:
                // if (password_verify($password, $row['password_hash'])) {
                
                // For your current debugging setup with plain text passwords:
                if ($password === $row['password_hash']) {
                    $_SESSION['user_id'] = $row['user_id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'];

                    header("Location: index.php"); // Redirect to the admin dashboard
                    exit();
                } else {
                    $message = 'Invalid credentials.';
                }
            } else {
                $message = 'Your account is inactive. Please contact support.';
            }
        } else {
            $message = 'Invalid credentials or user not found.';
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
    <title>Admin Login - Scholar Tests</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(-45deg, #23a6d5, #23d5ab, #ee7752, #e73c7e); background-size: 400% 400%; animation: gradientBG 15s ease infinite; overflow: hidden; }
        @keyframes gradientBG { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        .login-container { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.2); z-index: 1; }
        .input-group { position: relative; }
        .input-icon { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: #D1D5DB; }
        .form-input { padding-left: 48px !important; background: rgba(255, 255, 255, 0.15); color: #fff; border: 1px solid rgba(255, 255, 255, 0.3); }
        .form-input::placeholder { color: #E5E7EB; }
        .form-input:focus { background: rgba(255, 255, 255, 0.25); border-color: rgba(255, 255, 255, 0.5); color: #fff; }
        .login-btn { background: linear-gradient(to right, #10B981, #34D399); border: none; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="login-container rounded-2xl shadow-2xl w-full max-w-md p-8 text-white relative">
        <header class="text-center mb-8">
            <div class="flex justify-center items-center space-x-4 mb-4">
                 <div class="bg-white/20 p-3 rounded-full inline-block">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                </div>
                <h1 class="text-3xl font-bold">Scholar Tests</h1>
            </div>
            <h2 class="text-xl text-gray-200">Admin & Institute Portal</h2>
        </header>

        <?php if (!empty($message)): ?>
            <div class="mb-4 text-center p-3 rounded-md bg-red-500/50">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <main>
            <form action="" method="POST" class="space-y-6">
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
        </main>
    </div>
</body>
</html>