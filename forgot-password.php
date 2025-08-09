<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'db.php';
$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $token = bin2hex(random_bytes(32));
        $expires_at = date("Y-m-d H:i:s", strtotime("+30 minutes"));

        $stmt_insert = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt_insert->bind_param("sss", $email, $token, $expires_at);
        $stmt_insert->execute();
        $stmt_insert->close();

        $reset_link = "https://yourdomain.com/reset-password.php?token=" . $token;

        $subject = "Reset your password - DG Real Estate";
        $body = "Click the following link to reset your password:\n\n" . $reset_link . "\n\nThis link will expire in 30 minutes.";

        mail($email, $subject, $body, "From: no-reply@yourdomain.com");

        $message = "✅ A reset link has been sent to your email address.";
    } else {
        $error = "❌ Email not found.";
    }

    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="style.css?v=1.3">
    <style>
        :root {
            --primary-color: #1e1e2f;
            --glass-light: rgba(255, 255, 255, 0.75);
            --glass-dark: rgba(30, 30, 30, 0.75);
        }
        body {
            margin: 0;
            padding: 2rem;
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #c9d6ff, #e2e2e2);
            transition: background 0.4s ease;
        }
        body.dark-mode {
            background: linear-gradient(135deg, #1e1e2f, #121212);
            color: #ffffff;
        }

        .container {
            max-width: 450px;
            margin: auto;
            background: var(--glass-light);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            padding: 2rem;
            transition: all 0.4s ease;
        }

        body.dark-mode .container {
            background: var(--glass-dark);
            color: white;
        }

        h2 {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        input[type="email"] {
            width: 100%;
            padding: 0.9rem;
            margin-bottom: 1rem;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
            background: white;
        }

        body.dark-mode input[type="email"] {
            background: #2b2b2b;
            color: white;
            border: 1px solid #555;
        }

        button {
            width: 100%;
            background: var(--primary-color);
            color: white;
            padding: 0.9rem;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
        }

        button:hover {
            background: #333;
        }

        .message, .error {
            text-align: center;
            margin-top: 1rem;
            font-weight: 500;
        }

        .message {
            color: #28a745;
        }

        .error {
            color: #dc3545;
        }

        .mode-toggle-btn {
            position: fixed;
            top: 1rem;
            right: 1rem;
            padding: 10px 16px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            z-index: 1000;
        }

        .mode-toggle-btn:hover {
            background-color: #444;
        }
    </style>
</head>
<body>
    <button class="mode-toggle-btn" onclick="toggleDarkMode()" id="modeToggleBtn">🌙 Dark Mode</button>

    <div class="container">
        <h2>Forgot Password</h2>
        <form method="post">
            <input type="email" name="email" placeholder="Enter your admin email" required>
            <button type="submit">Send Reset Link</button>
        </form>

        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php elseif ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
    </div>

    <script>
        function toggleDarkMode() {
            const body = document.body;
            const btn = document.getElementById('modeToggleBtn');
            body.classList.toggle('dark-mode');
            const isDark = body.classList.contains('dark-mode');
            btn.innerText = isDark ? '☀️ Light Mode' : '🌙 Dark Mode';
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }

        window.onload = () => {
            const savedTheme = localStorage.getItem('theme');
            const btn = document.getElementById('modeToggleBtn');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                btn.innerText = '☀️ Light Mode';
            }
        };
    </script>
</body>
</html>
