<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$is_group = isset($_GET['type']) && $_GET['type'] === 'group';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_group ? 'Create Group' : 'Register'; ?> - Expense Manager</title>
    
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

        .reg-card {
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
            text-decoration: none;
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
    <div class="reg-card">
        
        <div class="app-logo">
            <i class="fa-solid <?= $is_group ? 'fa-users' : 'fa-user-plus'; ?>"></i>
        </div>
        <div class="app-title"><?= $is_group ? 'Create New Group' : 'Solo Registration'; ?></div>
        <div class="app-subtitle">Manage personal and group expenses easily</div>

        <!-- Tab Switcher -->
        <div class="auth-tabs">
            <a href="register.php" class="auth-tab <?= !$is_group ? 'active' : ''; ?>">
                <i class="fa-solid fa-user me-1"></i> Solo Account
            </a>
            <a href="register.php?type=group" class="auth-tab <?= $is_group ? 'active' : ''; ?>">
                <i class="fa-solid fa-users me-1"></i> Create Group
            </a>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show small mb-3" style="background: rgba(244, 63, 94, 0.15); border: 1px solid rgba(244, 63, 94, 0.3); color: #f43f5e;">
                <?= htmlspecialchars($_GET['error']); ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!$is_group): ?>
            <!-- Solo Form -->
            <form action="actions/register_action.php" method="POST">
                <input type="hidden" name="form_type" value="solo">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control" placeholder="John Doe" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="name@example.com" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" minlength="6" required>
                </div>
                <button type="submit" class="btn-custom">Create Solo Account</button>
            </form>
            <div class="bottom-text">
                Already have an account? <a href="index.php">Login here</a>
            </div>

        <?php else: ?>
            <!-- Group Form -->
            <form action="actions/create_group_action.php" method="POST">
                <input type="hidden" name="form_type" value="group">
                <div class="form-group">
                    <label class="form-label">Admin Name</label>
                    <input type="text" name="admin_name" class="form-control" placeholder="Muthu" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Admin Email</label>
                    <input type="email" name="admin_email" class="form-control" placeholder="admin@example.com" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Group Name</label>
                    <input type="text" name="group_name" class="form-control" placeholder="E.G. Room 502" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Group Code</label>
                    <input type="text" name="group_code" class="form-control text-uppercase" placeholder="E.G. ROOM502" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Group Password</label>
                    <input type="password" name="group_password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn-custom">Create Group & Admin</button>
            </form>
            <div class="bottom-text">
                Already have a group? <a href="group_login.php">Group Login</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>