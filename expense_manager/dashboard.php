<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once __DIR__ . '/config/db.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Muthu';

// Selected Month (Default: Current Year-Month)
$selected_month = $_GET['month'] ?? date('Y-m');

// Default Category Budgets
$default_budgets = [
    'Room Expense' => 3000,
    'Groceries'    => 20000,
    'Food'         => 7000,
    'Shopping'     => 3000,
    'Other'        => 2000
];

// Session Budget Sync
if (!isset($_SESSION['monthly_budgets'][$user_id][$selected_month])) {
    $_SESSION['monthly_budgets'][$user_id][$selected_month] = $default_budgets;
}

// 1. SAVE / UPDATE BUDGET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'set_budget') {
    foreach ($_POST['budgets'] as $cat => $val) {
        $_SESSION['monthly_budgets'][$user_id][$selected_month][$cat] = (float)$val;
    }
    header("Location: dashboard.php?month=" . $selected_month);
    exit();
}

// 2. DELETE EXPENSE ACTION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_expense') {
    $expense_id = (int)$_POST['expense_id'];
    $stmt = $conn->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
    $stmt->execute([$expense_id, $user_id]);
    header("Location: dashboard.php?month=" . $selected_month);
    exit();
}

// 3. EDIT / UPDATE EXPENSE ACTION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_expense') {
    $exp_id      = (int)$_POST['expense_id'];
    $exp_date    = $_POST['expense_date'];
    $category    = $_POST['category'];
    $description = $_POST['description'];
    $pay_mode    = $_POST['pay_mode'];
    $amount_type = $_POST['amount_type'];
    $amount      = (float)$_POST['amount'];
    $tax_rate    = (float)$_POST['tax_rate'];
    $paid_by     = $_POST['paid_by'];
    $paid_to     = $_POST['paid_to'];
    $type        = $_POST['type'];
    $status      = $_POST['status'];
    $notes       = $_POST['notes'];

    // Total Amount with Tax Calculation
    $total_amount = $amount + ($amount * ($tax_rate / 100));

    $stmt = $conn->prepare("UPDATE expenses SET 
        expense_date = ?, category = ?, description = ?, pay_mode = ?, 
        amount_type = ?, amount = ?, tax_rate = ?, total_amount = ?, 
        paid_by = ?, paid_to = ?, type = ?, status = ?, notes = ? 
        WHERE id = ? AND user_id = ?");

    $stmt->execute([
        $exp_date, $category, $description, $pay_mode, 
        $amount_type, $amount, $tax_rate, $total_amount, 
        $paid_by, $paid_to, $type, $status, $notes, 
        $exp_id, $user_id
    ]);

    header("Location: dashboard.php?month=" . $selected_month);
    exit();
}

$category_budgets = $_SESSION['monthly_budgets'][$user_id][$selected_month];
$total_budget = array_sum($category_budgets);

// Fetch Expenses for Selected Month
try {
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE user_id = ? AND DATE_FORMAT(expense_date, '%Y-%m') = ? ORDER BY expense_date DESC");
    $stmt->execute([$user_id, $selected_month]);
    $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $expenses = [];
}

// Dynamic Spent Calculation
$category_spent = array_fill_keys(array_keys($category_budgets), 0);
$total_spent = 0;

foreach ($expenses as $exp) {
    $cat = $exp['category'];
    $amt = (float)($exp['total_amount'] ?? $exp['amount']);
    if (array_key_exists($cat, $category_spent)) {
        $category_spent[$cat] += $amt;
    } else {
        $category_spent['Other'] += $amt;
    }
    $total_spent += $amt;
}

$remaining_balance = $total_budget - $total_spent;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker Dashboard</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-dark: #070a12;
            --card-bg: rgba(18, 24, 40, 0.75);
            --card-border: rgba(255, 255, 255, 0.08);
            --primary: #6366f1;
            --accent-cyan: #06b6d4;
            --accent-green: #10b981;
            --accent-rose: #f43f5e;
            --accent-amber: #f59e0b;
            --text-main: #ffffff;
            --text-muted: #94a3b8;
        }

        * {
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background-color: var(--bg-dark);
            background-image: 
                radial-gradient(circle at 10% 10%, rgba(99, 102, 241, 0.15) 0%, transparent 45%),
                radial-gradient(circle at 90% 90%, rgba(6, 182, 212, 0.12) 0%, transparent 45%);
            color: var(--text-main);
            min-height: 100vh;
            padding: 20px;
        }

        /* Hide Number Spinners */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type="number"] { -moz-appearance: textfield; }

        /* Glass Panel */
        .glass-panel {
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 20px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .glass-panel:hover {
            border-color: rgba(99, 102, 241, 0.3);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.4);
        }

        /* Responsive Header Design */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 18px 24px;
            margin-bottom: 24px;
        }

        .header-title-container {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo-glow {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--accent-cyan));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.4);
        }

        .attractive-title {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin: 0;
            background: linear-gradient(135deg, #ffffff 0%, #a5b4fc 50%, #38bdf8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* User Profile & Greeting Beside Profile */
        .user-actions-container {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .welcome-text-right {
            font-size: 14px;
            font-weight: 700;
            color: #ffffff;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 6px 14px;
            border-radius: 30px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .welcome-text-right span {
            color: var(--accent-cyan);
        }

        /* Center Calendar Picker */
        .date-picker-form-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            max-width: 320px;
        }

        .mui-date-picker-card {
            background: rgba(15, 23, 42, 0.85);
            border: 1.5px solid rgba(99, 102, 241, 0.4);
            border-radius: 14px;
            padding: 8px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.15);
            width: 100%;
            transition: all 0.3s ease;
        }

        .mui-date-picker-card:hover {
            border-color: var(--accent-cyan);
        }

        .mui-date-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--accent-cyan);
            font-weight: 700;
        }

        .mui-month-input {
            background: transparent !important;
            border: none !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 15px;
            outline: none !important;
            cursor: pointer;
            padding: 0 !important;
            width: 100%;
        }

        .mui-month-input::-webkit-calendar-picker-indicator {
            filter: invert(1);
            cursor: pointer;
        }

        .avatar-circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent-cyan));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 16px;
            color: #ffffff;
            box-shadow: 0 0 15px rgba(99, 102, 241, 0.4);
        }

        .btn-logout {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: 1px solid rgba(244, 63, 94, 0.3);
            background: rgba(244, 63, 94, 0.1);
            color: var(--accent-rose);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-logout:hover {
            background: rgba(244, 63, 94, 0.25);
            color: #ffffff;
        }

        /* Modern MUI-Style Clean Modal */
        .glass-modal {
            background: #0d1322 !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7) !important;
            border-radius: 16px !important;
        }

        .modal-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            padding: 20px 24px !important;
        }

        .modal-body {
            padding: 24px !important;
        }

        .modal-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
            padding: 16px 24px !important;
        }

        /* MUI Floating Label Input Box Design */
        .mui-field-group {
            position: relative;
        }

        .mui-field-group label {
            font-size: 11px !important;
            font-weight: 700 !important;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b !important;
            margin-bottom: 6px;
            display: block;
        }

        .mui-input-control {
            background: #161f33 !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            color: #f8fafc !important;
            border-radius: 10px !important;
            padding: 10px 14px !important;
            font-size: 14px !important;
            font-weight: 500;
            width: 100%;
            transition: all 0.2s ease;
        }

        .mui-input-control:focus {
            background: #1e293b !important;
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2) !important;
            outline: none;
        }

        /* Custom MUI Dropdown Arrow */
        select.mui-input-control {
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2394a3b8'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 12px center !important;
            background-size: 16px !important;
            padding-right: 36px !important;
        }

        /* Date Picker Indicator Invert */
        input[type="date"].mui-input-control::-webkit-calendar-picker-indicator {
            filter: invert(0.7);
            cursor: pointer;
        }

        /* Dynamic Stats Cards */
        .stat-card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 18px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            border-color: rgba(99, 102, 241, 0.4);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent-cyan));
        }

        .stat-title {
            color: #94a3b8;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 800;
        }

        /* Table Design */
        .custom-table-container {
            width: 100%;
            overflow-x: auto;
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .custom-table th {
            color: #94a3b8;
            font-weight: 600;
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--card-border);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 14px 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            white-space: nowrap;
            vertical-align: middle;
        }

        .custom-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.04);
        }

        /* Badges */
        .badge-unpaid {
            background: rgba(244, 63, 94, 0.15);
            color: var(--accent-rose);
            border: 1px solid rgba(244, 63, 94, 0.3);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-paid {
            background: rgba(16, 185, 129, 0.15);
            color: var(--accent-green);
            border: 1px solid rgba(16, 185, 129, 0.3);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-type-personal {
            background: rgba(99, 102, 241, 0.15);
            color: #a5b4fc;
            border: 1px solid rgba(99, 102, 241, 0.3);
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-type-office {
            background: rgba(245, 158, 11, 0.15);
            color: var(--accent-amber);
            border: 1px solid rgba(245, 158, 11, 0.3);
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .btn-gradient {
            background: linear-gradient(135deg, var(--primary), var(--accent-cyan));
            color: white;
            border: none;
            padding: 9px 20px;
            border-radius: 12px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
            transition: all 0.3s ease;
        }

        .btn-gradient:hover {
            transform: translateY(-2px);
            color: white;
        }

        /* Mobile View Adjustment */
        @media (max-width: 768px) {
            body { padding: 12px; }

            .dashboard-header {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
                padding: 16px;
            }

            .header-mobile-top-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                width: 100%;
            }

            .date-picker-form-wrapper {
                width: 100%;
                max-width: 100%;
            }

            .welcome-text-right {
                font-size: 12px;
                padding: 4px 10px;
            }
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <div class="glass-panel dashboard-header">
        
        <!-- Mobile Header Row -->
        <div class="header-mobile-top-row">
            <div class="header-title-container">
                <div class="brand-logo-glow">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <h1 class="attractive-title">Expense Tracker Dashboard</h1>
                </div>
            </div>

            <!-- Profile Actions (Mobile View) -->
            <div class="user-actions-container d-md-none">
                <div class="welcome-text-right">
                    Welcome back, <span><?= htmlspecialchars($user_name); ?></span> 👋
                </div>
                <div class="avatar-circle">
                    <?= strtoupper(substr($user_name, 0, 1)); ?>
                </div>
                <a href="logout.php" class="btn-logout" title="Logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>

        <!-- Date Picker Center -->
        <div class="date-picker-form-wrapper">
            <form method="GET" class="m-0 w-100">
                <div class="mui-date-picker-card">
                    <i class="fa-solid fa-calendar-days text-primary fs-5"></i>
                    <div class="d-flex flex-column w-100">
                        <span class="mui-date-label">Select Month / Year</span>
                        <input type="month" name="month" class="mui-month-input" 
                               value="<?= htmlspecialchars($selected_month); ?>" onchange="this.form.submit()">
                    </div>
                </div>
            </form>
        </div>

        <!-- Profile Actions (Desktop View) -->
        <div class="user-actions-container d-none d-md-flex">
            <div class="welcome-text-right">
                Welcome back, <span><?= htmlspecialchars($user_name); ?></span> 👋
            </div>
            <div class="avatar-circle">
                <?= strtoupper(substr($user_name, 0, 1)); ?>
            </div>
            <a href="logout.php" class="btn-logout" title="Logout">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>

    </div>

    <!-- Summary Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-title">Total Budget (<?= date('M Y', strtotime($selected_month)); ?>)</div>
                <div class="stat-value" style="color: var(--primary);">¥<?= number_format($total_budget); ?></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-title">Total Spent</div>
                <div class="stat-value" style="color: var(--accent-rose);">¥<?= number_format($total_spent); ?></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-title">Remaining Balance</div>
                <div class="stat-value" style="color: var(--accent-green);">¥<?= number_format($remaining_balance); ?></div>
            </div>
        </div>
    </div>

    <!-- Content Section -->
    <div class="row g-4">
        
        <!-- Category Summary -->
        <div class="col-12 col-lg-4">
            <div class="glass-panel h-100">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold m-0 text-white">Category Summary</h5>
                    <button class="btn btn-sm btn-outline-light rounded-3" data-bs-toggle="modal" data-bs-target="#setBudgetModal" style="font-size: 12px;">
                        <i class="fa-solid fa-sliders me-1"></i> Set Budget
                    </button>
                </div>

                <div class="d-flex flex-column gap-3">
                    <?php foreach ($category_budgets as $cat => $budget): 
                        $spent = $category_spent[$cat] ?? 0;
                        $percent = $budget > 0 ? min(($spent / $budget) * 100, 100) : 0;
                        
                        $is_exceeded = $spent > $budget;
                        $amount_class = $is_exceeded ? 'text-danger fw-bold' : 'text-success fw-bold';
                        $fill_color = $is_exceeded ? 'var(--accent-rose)' : 'linear-gradient(90deg, var(--accent-green), var(--accent-cyan))';
                    ?>
                    <div>
                        <div class="d-flex justify-content-between">
                            <span class="text-white fw-semibold" style="font-size: 14px;"><?= $cat; ?></span>
                            <span class="<?= $amount_class; ?>">
                                ¥<?= number_format($spent); ?> <span style="color: #ffffff; font-weight: 400;">/ ¥<?= number_format($budget); ?></span>
                            </span>
                        </div>
                        <div style="width: 100%; height: 8px; background: rgba(255,255,255,0.08); border-radius: 10px; overflow: hidden; margin-top: 8px;">
                            <div style="height: 100%; width: <?= $percent; ?>%; background: <?= $fill_color; ?>; border-radius: 10px;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Expense Transactions Table -->
        <div class="col-12 col-lg-8">
            <div class="glass-panel h-100">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold m-0 text-white fs-6 fs-md-5">Expenses for <?= date('F Y', strtotime($selected_month)); ?></h5>
                    <button class="btn-gradient btn-sm" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                        <i class="fa-solid fa-plus me-1"></i> Add Expense
                    </button>
                </div>

                <div class="custom-table-container">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Pay Mode</th>
                                <th>Amount</th>
                                <th>Total Amount</th>
                                <th>Paid By</th>
                                <th>Paid To</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Notes</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($expenses)): ?>
                            <tr>
                                <td colspan="12" class="text-center py-4 text-muted">No transactions found for this month.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($expenses as $row): ?>
                                <tr>
                                    <td><?= date('d-M-Y', strtotime($row['expense_date'])); ?></td>
                                    <td><span style="color: #a5b4fc; font-weight: 600;"><?= htmlspecialchars($row['category']); ?></span></td>
                                    <td><?= htmlspecialchars($row['description']); ?></td>
                                    <td>
                                        <i class="fa-solid <?= strtolower($row['pay_mode']) === 'card' ? 'fa-credit-card' : 'fa-money-bill'; ?> me-1"></i>
                                        <?= htmlspecialchars($row['pay_mode']); ?>
                                    </td>
                                    <td><?= ($row['amount_type'] === 'INR' ? '₹' : '¥') . number_format($row['amount']); ?></td>
                                    <td><strong>¥<?= number_format($row['total_amount']); ?></strong></td>
                                    <td><?= htmlspecialchars($row['paid_by']); ?></td>
                                    <td><?= htmlspecialchars($row['paid_to']); ?></td>
                                    <td>
                                        <span class="<?= strtolower($row['type']) === 'office' ? 'badge-type-office' : 'badge-type-personal'; ?>">
                                            <?= htmlspecialchars($row['type'] ?? 'Personal'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= strtolower($row['status']) === 'paid' ? 'badge-paid' : 'badge-unpaid'; ?>">
                                            <?= htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($row['notes'] ?: '-'); ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-outline-info btn-sm me-1" 
                                                style="border-radius: 8px; padding: 4px 8px;"
                                                onclick='openEditModal(<?= json_encode($row); ?>)'>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm" 
                                                style="border-radius: 8px; padding: 4px 8px;"
                                                onclick='openDeleteModal(<?= $row['id']; ?>)'>
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- Modal 1: Set Budget -->
    <div class="modal fade" id="setBudgetModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-modal">
                <div class="modal-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width: 36px; height: 36px; background: rgba(99, 102, 241, 0.15); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #818cf8;">
                            <i class="fa-solid fa-sliders fs-5"></i>
                        </div>
                        <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 18px;">Set Budget for <?= date('M Y', strtotime($selected_month)); ?></h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white opacity-75" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="set_budget">
                    <div class="modal-body">
                        <?php foreach ($category_budgets as $cat => $budget): ?>
                        <div class="mui-field-group mb-3">
                            <label><?= $cat; ?> Budget (¥)</label>
                            <input type="number" name="budgets[<?= $cat; ?>]" class="mui-input-control fw-bold" value="<?= (float)$budget; ?>" required>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary text-white btn-sm px-3" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold" style="border-radius: 8px; background: #6366f1; border: none;">Save Budget</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 2: Add Expense -->
    <div class="modal fade" id="addExpenseModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content glass-modal">
                <div class="modal-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width: 36px; height: 36px; background: rgba(99, 102, 241, 0.15); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #818cf8;">
                            <i class="fa-solid fa-plus-circle fs-5"></i>
                        </div>
                        <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 18px;">Add New Expense</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white opacity-75" data-bs-dismiss="modal"></button>
                </div>
                <form action="actions/add_expense_action.php" method="POST">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="mui-field-group">
                                    <label>Date</label>
                                    <input type="date" name="expense_date" class="mui-input-control" value="<?= date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mui-field-group">
                                    <label>Category</label>
                                    <select name="category" class="mui-input-control">
                                        <option value="Room Expense">Room Expense</option>
                                        <option value="Groceries">Groceries</option>
                                        <option value="Food">Food</option>
                                        <option value="Shopping">Shopping</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mui-field-group">
                                    <label>Description</label>
                                    <input type="text" name="description" class="mui-input-control" placeholder="e.g. Saizeriya" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Pay Mode</label>
                                    <select name="pay_mode" class="mui-input-control">
                                        <option value="Card">Card</option>
                                        <option value="Cash">Cash</option>
                                        <option value="PayPay">PayPay</option>
                                        <option value="GPay">GPay</option>
                                        <option value="PhonePay">PhonePay</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Amount Type</label>
                                    <select name="amount_type" class="mui-input-control">
                                        <option value="JPY">JPY (¥)</option>
                                        <option value="INR">INR (₹)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Amount</label>
                                    <input type="number" step="0.01" name="amount" class="mui-input-control" placeholder="1000" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Tax Rate</label>
                                    <select name="tax_rate" class="mui-input-control">
                                        <option value="10">10%</option>
                                        <option value="8">8%</option>
                                        <option value="0">0%</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Paid By</label>
                                    <select name="paid_by" class="mui-input-control">
                                        <option value="Muthu">Muthu</option>
                                        <option value="Vembu">Vembu</option>
                                        <option value="Thangavel">Thangavel</option>
                                        <option value="nellai">nellai</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Paid To</label>
                                    <select name="paid_to" class="mui-input-control">
                                        <option value="Muthu">Muthu</option>
                                        <option value="Vembu">Vembu</option>
                                        <option value="Thangavel">Thangavel</option>
                                        <option value="nellai">nellai</option>
                                        <option value="Friends">Friends</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Type</label>
                                    <select name="type" class="mui-input-control">
                                        <option value="Personal">Personal</option>
                                        <option value="Office">Office</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Status</label>
                                    <select name="status" class="mui-input-control">
                                        <option value="Paid">Paid</option>
                                        <option value="UnPaid">UnPaid</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="mui-field-group">
                                    <label>Notes</label>
                                    <input type="text" name="notes" class="mui-input-control" placeholder="Optional notes">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary text-white btn-sm px-3" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold" style="border-radius: 8px; background: #6366f1; border: none;">Save Entry</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 3: Edit Expense Modal -->
    <div class="modal fade" id="editExpenseModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content glass-modal">
                <div class="modal-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width: 36px; height: 36px; background: rgba(6, 182, 212, 0.15); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #06b6d4;">
                            <i class="fa-solid fa-pen-to-square fs-5"></i>
                        </div>
                        <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 18px;">Update Expense</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white opacity-75" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit_expense">
                    <input type="hidden" name="expense_id" id="edit_id">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="mui-field-group">
                                    <label>Date</label>
                                    <input type="date" name="expense_date" id="edit_date" class="mui-input-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mui-field-group">
                                    <label>Category</label>
                                    <select name="category" id="edit_category" class="mui-input-control">
                                        <option value="Room Expense">Room Expense</option>
                                        <option value="Groceries">Groceries</option>
                                        <option value="Food">Food</option>
                                        <option value="Shopping">Shopping</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mui-field-group">
                                    <label>Description</label>
                                    <input type="text" name="description" id="edit_description" class="mui-input-control" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Pay Mode</label>
                                    <select name="pay_mode" id="edit_pay_mode" class="mui-input-control">
                                        <option value="Card">Card</option>
                                        <option value="Cash">Cash</option>
                                        <option value="PayPay">PayPay</option>
                                        <option value="GPay">GPay</option>
                                        <option value="PhonePay">PhonePay</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Amount Type</label>
                                    <select name="amount_type" id="edit_amount_type" class="mui-input-control">
                                        <option value="JPY">JPY (¥)</option>
                                        <option value="INR">INR (₹)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Amount</label>
                                    <input type="number" step="0.01" name="amount" id="edit_amount" class="mui-input-control" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Tax Rate</label>
                                    <select name="tax_rate" id="edit_tax_rate" class="mui-input-control">
                                        <option value="10">10%</option>
                                        <option value="8">8%</option>
                                        <option value="0">0%</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Paid By</label>
                                    <select name="paid_by" id="edit_paid_by" class="mui-input-control">
                                        <option value="Muthu">Muthu</option>
                                        <option value="Vembu">Vembu</option>
                                        <option value="Thangavel">Thangavel</option>
                                        <option value="nellai">nellai</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Paid To</label>
                                    <select name="paid_to" id="edit_paid_to" class="mui-input-control">
                                        <option value="Muthu">Muthu</option>
                                        <option value="Vembu">Vembu</option>
                                        <option value="Thangavel">Thangavel</option>
                                        <option value="nellai">nellai</option>
                                        <option value="Friends">Friends</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Type</label>
                                    <select name="type" id="edit_type" class="mui-input-control">
                                        <option value="Personal">Personal</option>
                                        <option value="Office">Office</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mui-field-group">
                                    <label>Status</label>
                                    <select name="status" id="edit_status" class="mui-input-control">
                                        <option value="Paid">Paid</option>
                                        <option value="UnPaid">UnPaid</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="mui-field-group">
                                    <label>Notes</label>
                                    <input type="text" name="notes" id="edit_notes" class="mui-input-control">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary text-white btn-sm px-3" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                        <button type="submit" class="btn btn-info text-white btn-sm px-4 fw-semibold" style="border-radius: 8px; background: #06b6d4; border: none;">Update Expense</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 4: Delete Confirmation Modal -->
    <div class="modal fade" id="deleteExpenseModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content glass-modal text-center">
                <div class="modal-body p-4">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h5 class="fw-bold text-white mb-2">Are you sure?</h5>
                    <p class="text-white-50 small mb-4">Do you really want to delete this transaction?</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="delete_expense">
                        <input type="hidden" name="expense_id" id="delete_id">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-outline-secondary text-white btn-sm px-3" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                            <button type="submit" class="btn btn-danger btn-sm px-3" style="border-radius: 8px;">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function openEditModal(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_date').value = data.expense_date;
            document.getElementById('edit_category').value = data.category;
            document.getElementById('edit_description').value = data.description;
            document.getElementById('edit_pay_mode').value = data.pay_mode;
            document.getElementById('edit_amount_type').value = data.amount_type;
            document.getElementById('edit_amount').value = data.amount;
            document.getElementById('edit_tax_rate').value = data.tax_rate ?? 10;
            document.getElementById('edit_paid_by').value = data.paid_by;
            document.getElementById('edit_paid_to').value = data.paid_to;
            document.getElementById('edit_type').value = data.type ?? 'Personal';
            document.getElementById('edit_status').value = data.status;
            document.getElementById('edit_notes').value = data.notes ?? '';

            var editModal = new bootstrap.Modal(document.getElementById('editExpenseModal'));
            editModal.show();
        }

        function openDeleteModal(id) {
            document.getElementById('delete_id').value = id;
            var deleteModal = new bootstrap.Modal(document.getElementById('deleteExpenseModal'));
            deleteModal.show();
        }
    </script>
</body>
</html>