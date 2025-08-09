<?php
session_start();
include 'db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($admin_id, $hashed_password);
        $stmt->fetch();
        if (password_verify($password, $hashed_password)) {
            $_SESSION['admin_id'] = $admin_id;
            $_SESSION['admin_username'] = $username;
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "Admin user not found.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - REALSTATE</title>
    <link rel="stylesheet" href="style.css?v=1.3">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #d0e6ff, #f7d0e8);
            min-height: 100vh;
            margin: 0;
            transition: background 0.4s ease;
        }

        .dark-mode {
            background: #121212;
            color: #fff;
        }

        .login-container {
            max-width: 400px;
            margin: 5rem auto;
            padding: 2rem;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.2);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .dark-mode .login-container {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        h2 {
            text-align: center;
            margin-bottom: 2rem;
            color: #1e1e2f;
        }

        .dark-mode h2 {
            color: #fff;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 0.7rem;
            margin-bottom: 1.2rem;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
        }

        .dark-mode input {
            background-color: #333;
            color: white;
            border-color: #555;
        }

        .admin-btn {
            display: inline-block;
            width: 100%;
            padding: 0.75rem;
            background-color: #004aad; /* consistent blue */
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: bold;
            text-align: center;
            cursor: pointer;
            transition: background-color 0.2s ease;
            text-decoration: none;
        }

        .admin-btn:hover {
            background-color: #00337a;
        }

        .forgot-wrapper {
            text-align: center;
            margin-top: 1.5rem;
        }

        .forgot-wrapper .admin-btn {
            background-color: #e63946;
            width: auto;
            display: inline-block;
            padding: 0.6rem 1.2rem;
        }

        .error {
            color: red;
            text-align: center;
            margin-bottom: 1rem;
            font-weight: bold;
        }

        /* Password toggle */
        .password-wrapper {
            position: relative;
        }

        .toggle-eye {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.5rem;
            cursor: pointer;
            user-select: none;
        }

        /* Dark Mode Toggle Button */
        .dark-toggle-btn {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 999;
        }

        .dark-toggle-btn .admin-btn {
            padding: 0.4rem 1rem;
            width: auto;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Admin Login</h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form action="login.php" method="post">
        <label for="username">Username:</label>
        <input type="text" name="username" id="username" required>

        <label for="password">Password:</label>
        <div class="password-wrapper">
            <input type="password" name="password" id="password" required>
            <span class="toggle-eye" onclick="togglePassword()" id="toggleIcon">👁️</span>
        </div>

        <button type="submit" class="admin-btn">Login</button>
    </form>

    <div class="forgot-wrapper">
        <a href="forgot-password.php" class="admin-btn">🔒 Forgot Password?</a>
    </div>
</div>

<!-- 🌓 Dark Mode Toggle -->
<div class="dark-toggle-btn">
    <button onclick="toggleDarkMode()" id="darkModeBtn" class="admin-btn">🌓 Dark Mode</button>
</div>

<script>
function togglePassword() {
    const input = document.getElementById("password");
    const icon = document.getElementById("toggleIcon");
    if (input.type === "password") {
        input.type = "text";
        icon.textContent = "🙈";
    } else {
        input.type = "password";
        icon.textContent = "👁️";
    }
}

function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    const btn = document.getElementById("darkModeBtn");
    if (document.body.classList.contains('dark-mode')) {
        localStorage.setItem('theme', 'dark');
        btn.textContent = "☀️ Light Mode";
    } else {
        localStorage.setItem('theme', 'light');
        btn.textContent = "🌓 Dark Mode";
    }
}

window.onload = function () {
    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-mode');
        document.getElementById("darkModeBtn").textContent = "☀️ Light Mode";
    }
}
</script>

</body>
</html>
