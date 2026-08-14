<?php
session_start();

// Already logged in-ah irundha redirect pannu
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
} elseif (isset($_SESSION['group_id'])) {
    header("Location: group_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Manager - Login</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-dark: #070a12;
            --card-bg: #121829;
            --card-border: rgba(255, 255, 255, 0.08);
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
        }

        * {
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
            color-scheme: dark;
        }

        body {
            background-color: var(--bg-dark);
            background-image: 
                radial-gradient(circle at 10% 10%, rgba(37, 99, 235, 0.15) 0%, transparent 45%),
                radial-gradient(circle at 90% 90%, rgba(6, 182, 212, 0.12) 0%, transparent 45%);
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        .login-card {
            background-color: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            width: 100%;
            max-width: 480px;
            padding: 32px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6);
        }

        .app-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), #06b6d4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            margin-bottom: 16px;
            box-shadow: 0 0 20px rgba(37, 99, 235, 0.4);
        }

        .app-title {
            font-size: 22px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 4px;
        }

        .app-subtitle {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 24px;
        }

        /* Toggle Tab Switcher */
        .auth-tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 24px;
        }

        .auth-tab {
            flex: 1;
            text-align: center;
            padding: 10px;
            font-size: 13px;
            font-weight: 600;
            color: #94a3b8;
            border-radius: 9px;
            border: none;
            background: transparent;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .auth-tab.active {
            background-color: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #94a3b8;
            margin-bottom: 8px;
            display: block;
        }

        .form-control {
            background: #1a2238 !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #f8fafc !important;
            border-radius: 10px !important;
            padding: 12px 14px !important;
            font-size: 14px !important;
            width: 100%;
            outline: none;
        }

        .form-control:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
        }

        .btn-custom {
            background-color: var(--primary);
            border: none;
            color: white;
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 8px;
        }

        .btn-custom:hover {
            background-color: var(--primary-hover);
        }

        .bottom-text {
            text-align: center;
            font-size: 13px;
            color: #94a3b8;
            margin-top: 20px;
        }

        .bottom-text a {
            color: #60a5fa;
            text-decoration: none;
            font-weight: 600;
        }

        .bottom-text a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center p-3">
    <div class="login-card">
        
        <!-- App Header Logo & Title -->
        <div class="app-logo">
            <i class="fa-solid fa-wallet"></i>
        </div>
        <div class="app-title">Expense Manager</div>
        <div class="app-subtitle">Manage personal and group expenses easily</div>

        <!-- Alert Notification -->
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show small mb-3" style="background: rgba(244, 63, 94, 0.15); border: 1px solid rgba(244, 63, 94, 0.3); color: #f43f5e;">
                <?= htmlspecialchars($_GET['error']); ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show small mb-3" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981;">
                <?= htmlspecialchars($_GET['success']); ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Dynamic Login Navigation Tabs -->
        <div class="auth-tabs" id="loginTabs" role="tablist">
            <button class="auth-tab active" id="solo-tab" data-bs-toggle="pill" data-bs-target="#solo-login" type="button" role="tab">
                <i class="fa-solid fa-user me-1"></i> Solo Login
            </button>
            <button class="auth-tab" id="group-tab" data-bs-toggle="pill" data-bs-target="#group-login" type="button" role="tab">
                <i class="fa-solid fa-users me-1"></i> Group Login
            </button>
        </div>

        <div class="tab-content" id="loginTabsContent">
            
            <!-- 1. Solo Login Form -->
            <div class="tab-pane fade show active" id="solo-login" role="tabpanel">
                <form action="actions/solo_login_action.php" method="POST">
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="name@example.com" required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn-custom">Login as Solo User</button>
                </form>
                <div class="bottom-text">
                    Don't have an account? <a href="register.php">Register Solo Account</a>
                </div>
            </div>

            <!-- 2. Group Login Form -->
            <div class="tab-pane fade" id="group-login" role="tabpanel">
                <form action="actions/group_login_action.php" method="POST">
                    <div class="form-group">
                        <label class="form-label">Group Code</label>
                        <input type="text" name="group_code" class="form-control text-uppercase" placeholder="E.G. ROOM502" required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Group Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn-custom">Login to Group</button>
                </form>
                <div class="bottom-text">
                    Want to create a new group? <a href="register.php?type=group">Create Group</a>
                </div>
            </div>

        </div>

    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>