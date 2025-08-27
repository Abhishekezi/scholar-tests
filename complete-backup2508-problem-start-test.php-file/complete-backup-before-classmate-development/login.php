<?php
// student/login.php - UPDATED for multi-identifier login

session_start();
@include 'db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = mysqli_real_escape_string($conn, $_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $message = '<div class="message error">Please enter your credentials and password.</div>';
    } else {
        // --- MODIFIED: The SQL query now checks the mobile_number column as well ---
        $sql = "SELECT user_id, name, username, password_hash, role, is_active, academic_board, class 
                FROM users 
                WHERE (username = ? OR email = ? OR mobile_number = ?) AND role = 'student'";
        
        $stmt = mysqli_prepare($conn, $sql);

        // --- MODIFIED: Bind the same identifier to all three placeholders ---
        mysqli_stmt_bind_param($stmt, "sss", $identifier, $identifier, $identifier);
        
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
            $message = '<div class="message error">No student user found with that credential.</div>';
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
        /* Your existing CSS is fine. Omitted for brevity. */
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab); background-size: 400% 400%; animation: gradientBG 15s ease infinite; overflow: hidden; }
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
                    <input id="identifier" name="identifier" type="text" autocomplete="username" required
                           placeholder="Username, Email, or Mobile"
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