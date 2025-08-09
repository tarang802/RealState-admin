<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e8f0ff, #fde7f9); transition: background 0.3s ease; padding: 1rem; box-sizing: border-box; min-height:100vh; }
        body.dark-mode { background: linear-gradient(135deg, #0f0f0f, #2e1a2b); }
        
        /* Desktop glassmorphism style */
        .page-container { 
            max-width: 1000px; 
            margin: auto; 
            padding: 1.5rem; 
            border-radius: 16px; 
            background: rgba(255, 255, 255, 0.2); 
            backdrop-filter: blur(15px); 
            -webkit-backdrop-filter: blur(15px); 
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15); 
            border: 1px solid rgba(255, 255, 255, 0.2); 
            color: #1e1e2f; 
        }
        body.dark-mode .page-container { background: rgba(30, 30, 30, 0.5); border-color: rgba(255, 255, 255, 0.1); color: #f0f0f0; }

        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { margin: 0; font-size: 1.8rem; }
        .header-actions { display: flex; gap: 1rem; align-items: center; }
        .btn { padding: 0.7rem 1.2rem; border-radius: 6px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 0.5rem; }
        .btn-mode { background: #1e1e2f; color: white; }
        body.dark-mode .btn-mode { background: #f0f0f0; color: #1e1e2f; }
        
        .welcome-message { text-align: center; font-size: 1.1rem; color: #555; margin-bottom: 2rem; }
        body.dark-mode .welcome-message { color: #bbb; }

        .dashboard-nav {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        .dashboard-nav a {
            background: #fff;
            color: #1e1e2f;
            padding: 2rem;
            border-radius: 12px;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: 600;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .dashboard-nav a:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        body.dark-mode .dashboard-nav a {
            background: #2c3e50;
            color: #fff;
        }
        .dashboard-nav a.logout-link {
            background: #e74c3c;
            color: white;
        }
        body.dark-mode .dashboard-nav a.logout-link {
            background: #c0392b;
        }
        
        @media (max-width: 768px) {
            body { padding: 0.5rem; }
            .page-container {
                padding: 1rem;
                background: #ffffff;
                backdrop-filter: none;
                -webkit-backdrop-filter: none;
            }
            body.dark-mode .page-container {
                background: #1e1e2f;
            }
            .page-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
        }
    </style>
</head>
<body class="admin-page">
    <div class="page-container">
        <header class="page-header">
            <h2>🏠 Admin Dashboard</h2>
            <div class="header-actions">
                <button class="btn btn-mode" onclick="toggleDarkMode()">🌓 Mode</button>
            </div>
        </header>

        <main>
            <p class="welcome-message">Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?>! What would you like to do today?</p>
            <div class="dashboard-nav">
    <a href="add-property.php">➕ Add New Property</a>
    <a href="manage-properties.php">🏡 Manage Properties</a>
    <a href="manage_hero.php">🖼️ Manage Homepage Slider</a>
    <a href="manage-blog.php">📝 Manage Blog Posts</a>
    <a href="manage_inquiries.php">🔔 View Inquiries</a>
    <a href="index.php" target="_blank">👀 View Live Site</a>
    <a href="logout.php" class="logout-link">🚪 Logout</a>
</div>
        </main>
    </div>
    
    <script>
      function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
      }
      window.onload = () => {
        if (localStorage.getItem('theme') === 'dark') {
          document.body.classList.add('dark-mode');
        }
      };
    </script>
</body>
</html>