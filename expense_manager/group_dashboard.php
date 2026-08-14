<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/config/db.php';

$logged_in_user_id = $_SESSION['user_id'] ?? 1; 

if (isset($_GET['i']) && !empty($_GET['i'])) {
    $_SESSION['group_id'] = intval($_GET['i']);
    try {
        $stmt_g = $conn->prepare("SELECT group_name, group_code FROM groups WHERE id = ?");
        $stmt_g->execute([$_SESSION['group_id']]);
        $grp = $stmt_g->fetch(PDO::FETCH_ASSOC);
        if ($grp) {
            $_SESSION['group_name'] = $grp['group_name'];
            $_SESSION['group_code'] = $grp['group_code'];
        }
    } catch (Exception $e) {}
}

if (!isset($_SESSION['group_id'])) {
    header("Location: group_login.php");
    exit();
}

$group_id = $_SESSION['group_id'];
$group_name = $_SESSION['group_name'] ?? 'Group Dashboard';
$current_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

$success_msg = '';
$error_msg = '';

// Handle Delete Expense
if (isset($_GET['delete_expense'])) {
    $del_id = intval($_GET['delete_expense']);
    try {
        $conn->beginTransaction();
        $stmt_del_splits = $conn->prepare("DELETE FROM expense_splits WHERE expense_id = ?");
        $stmt_del_splits->execute([$del_id]);

        $stmt_del = $conn->prepare("DELETE FROM group_expenses WHERE id = ? AND group_id = ?");
        $stmt_del->execute([$del_id, $group_id]);
        $conn->commit();

        header("Location: group_dashboard.php?i=$group_id&month=$current_month");
        exit();
    } catch (Exception $e) {
        $conn->rollBack();
        $error_msg = "Error deleting expense: " . $e->getMessage();
    }
}

// 1. Handle Add Member Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member'])) {
    $new_member_id = intval($_POST['new_member_id']);
    if ($new_member_id > 0) {
        try {
            $col_name = 'user_id';
            try {
                $conn->query("SELECT user_id FROM group_members LIMIT 1");
            } catch (Exception $ex) {
                $col_name = 'member_id';
            }

            $check_stmt = $conn->prepare("SELECT * FROM group_members WHERE group_id = ? AND $col_name = ?");
            $check_stmt->execute([$group_id, $new_member_id]);
            
            if ($check_stmt->rowCount() > 0) {
                $error_msg = "This user is already a member of the group!";
            } else {
                $ins_member = $conn->prepare("INSERT INTO group_members (group_id, $col_name) VALUES (?, ?)");
                $ins_member->execute([$group_id, $new_member_id]);
                $success_msg = "New member added successfully!";
            }
        } catch (Exception $e) {
            $error_msg = "Error adding member: " . $e->getMessage();
        }
    } else {
        $error_msg = "Please select a valid user to add.";
    }
}

// Fetch Group Members
$members = [];
$col_name = 'user_id';
try {
    $conn->query("SELECT user_id FROM group_members LIMIT 1");
} catch (Exception $e) {
    $col_name = 'member_id';
}

try {
    $stmt_members = $conn->prepare("
        SELECT u.id, u.full_name, u.email 
        FROM group_members gm 
        JOIN users u ON gm.$col_name = u.id 
        WHERE gm.group_id = ?
    ");
    $stmt_members->execute([$group_id]);
    $members = $stmt_members->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {
    $members = [];
}

// 2. Handle Add Expense Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_expense'])) {
    $expense_date = !empty($_POST['expense_date']) ? $_POST['expense_date'] : date('Y-m-d H:i:s');
    $title = trim($_POST['title']);
    $amount = floatval($_POST['amount']);
    $total_amount = !empty($_POST['total_amount']) ? floatval($_POST['total_amount']) : $amount;
    $paid_by = intval($_POST['paid_by']);
    $category = trim($_POST['category'] ?? 'General');
    $pay_mode = trim($_POST['pay_mode'] ?? 'Cash');
    
    $paid_to_members = $_POST['paid_to_members'] ?? [];
    
    $selected_names = [];
    foreach ($members as $m) {
        if (in_array($m['id'], $paid_to_members)) {
            $selected_names[] = $m['full_name'];
        }
    }
    $paid_to_str = !empty($selected_names) ? implode(', ', $selected_names) : 'All Members';

    $type = trim($_POST['type'] ?? 'Expense');
    $status = trim($_POST['status'] ?? 'Paid');
    $notes = trim($_POST['notes'] ?? '');

    if (!empty($title) && $amount > 0 && $paid_by > 0) {
        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare("INSERT INTO group_expenses (group_id, title, amount, total_amount, category, pay_mode, paid_by, paid_to, type, status, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$group_id, $title, $amount, $total_amount, $category, $pay_mode, $paid_by, $paid_to_str, $type, $status, $notes, $expense_date]);
            
            $expense_id = $conn->lastInsertId();

            $split_targets = !empty($paid_to_members) ? $paid_to_members : array_column($members, 'id');
            $total_targets = count($split_targets);

            if ($total_targets > 0) {
                $split_amount = $amount / $total_targets;
                $stmt_split = $conn->prepare("INSERT INTO expense_splits (expense_id, user_id, amount) VALUES (?, ?, ?)");
                foreach ($split_targets as $t_id) {
                    $stmt_split->execute([$expense_id, intval($t_id), $split_amount]);
                }
            }

            $conn->commit();
            header("Location: group_dashboard.php?i=$group_id&month=$current_month");
            exit();
        } catch (Exception $e) {
            $conn->rollBack();
            $error_msg = "Error adding expense: " . $e->getMessage();
        }
    } else {
        $error_msg = "Please fill in required fields (Title, Amount, Paid By).";
    }
}

// Fetch All System Users for adding members dropdown
$stmt_all_users = $conn->prepare("SELECT id, full_name, email FROM users");
$stmt_all_users->execute();
$all_users = $stmt_all_users->fetchAll(PDO::FETCH_ASSOC);

// Fetch Month-wise Group Expenses
$expenses = [];
try {
    $stmt_expenses = $conn->prepare("
        SELECT e.*, u.full_name as payer_name 
        FROM group_expenses e 
        JOIN users u ON e.paid_by = u.id 
        WHERE e.group_id = ? AND DATE_FORMAT(e.created_at, '%Y-%m') = ? 
        ORDER BY e.created_at DESC
    ");
    $stmt_expenses->execute([$group_id, $current_month]);
    $expenses = $stmt_expenses->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $expenses = [];
}

// Calculate Total Spend for the selected month
$total_spend = 0;
try {
    $stmt_total = $conn->prepare("SELECT SUM(amount) as total FROM group_expenses WHERE group_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = ?");
    $stmt_total->execute([$group_id, $current_month]);
    $total_spend = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
} catch (Exception $e) {
    $total_spend = 0;
}

// Prepare member stats structure
$member_stats = [];
foreach ($members as $m) {
    $member_stats[$m['id']] = [
        'id' => $m['id'],
        'name' => $m['full_name'],
        'email' => $m['email'],
        'total_paid' => 0,
        'total_share' => 0,
        'paid_expenses' => [],
        'share_items' => []
    ];
}

// 1. Get Total Paid & Expenses paid by each member
try {
    $stmt_paid = $conn->prepare("
        SELECT id, title, amount, created_at, paid_by, category 
        FROM group_expenses 
        WHERE group_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = ?
    ");
    $stmt_paid->execute([$group_id, $current_month]);
    while ($row = $stmt_paid->fetch(PDO::FETCH_ASSOC)) {
        $p_id = $row['paid_by'];
        if (isset($member_stats[$p_id])) {
            $member_stats[$p_id]['total_paid'] += floatval($row['amount']);
            $member_stats[$p_id]['paid_expenses'][] = $row;
        }
    }
} catch (Exception $e) {}

// 2. Get Total Share & specific shares from expense_splits
try {
    $stmt_share = $conn->prepare("
        SELECT s.user_id, s.amount, e.title, e.created_at, u.full_name as payer_name 
        FROM expense_splits s 
        JOIN group_expenses e ON s.expense_id = e.id 
        JOIN users u ON e.paid_by = u.id
        WHERE e.group_id = ? AND DATE_FORMAT(e.created_at, '%Y-%m') = ?
    ");
    $stmt_share->execute([$group_id, $current_month]);
    while ($row = $stmt_share->fetch(PDO::FETCH_ASSOC)) {
        $u_id = $row['user_id'];
        if (isset($member_stats[$u_id])) {
            $member_stats[$u_id]['total_share'] += floatval($row['amount']);
            $member_stats[$u_id]['share_items'][] = $row;
        }
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($group_name); ?> - Pro Group Dashboard</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-dark: #070a12;
            --card-bg: #121829;
            --card-border: rgba(255, 255, 255, 0.08);
            --primary: #3b82f6;
            --primary-hover: #2563eb;
            --success: #10b981;
            --danger: #f43f5e;
            --accent: #06b6d4;
        }
        * { box-sizing: border-box; font-family: 'Outfit', sans-serif; color-scheme: dark; }
        body { background-color: var(--bg-dark); color: #f8fafc; min-height: 100vh; margin: 0; padding-bottom: 50px; }
        .navbar { background-color: var(--card-bg); border-bottom: 1px solid var(--card-border); padding: 15px 30px; }
        .main-container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        
        /* Modern Glass Card */
        .dashboard-card { 
            background: linear-gradient(145deg, #121829, #0d1322);
            border: 1px solid var(--card-border); 
            border-radius: 20px; 
            padding: 28px; 
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6); 
            margin-bottom: 28px; 
            backdrop-filter: blur(10px);
        }
        .stat-card { 
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(6, 182, 212, 0.1)); 
            border: 1px solid rgba(59, 130, 246, 0.3); 
            border-radius: 18px; 
            padding: 24px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.4);
        }
        .form-control, .form-select { background: #1a2238 !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #f8fafc !important; border-radius: 12px !important; padding: 12px 16px !important; font-size: 14px !important; }
        .form-control:focus, .form-select:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2) !important; }
        .form-label { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; letter-spacing: 0.5px; }
        
        .btn-custom { background: linear-gradient(135deg, #3b82f6, #2563eb); border: none; color: white; padding: 12px; border-radius: 12px; font-weight: 700; width: 100%; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4); transition: all 0.2s ease; }
        .btn-custom:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(59, 130, 246, 0.6); background: linear-gradient(135deg, #2563eb, #1d4ed8); }
        
        .btn-secondary-custom { background: rgba(6, 182, 212, 0.15); border: 1px solid rgba(6, 182, 212, 0.3); color: var(--accent); padding: 12px; border-radius: 12px; font-weight: 700; width: 100%; transition: all 0.2s ease; }
        .btn-secondary-custom:hover { background: rgba(6, 182, 212, 0.25); color: #fff; }

        /* Modern Member Summary Cards */
        .member-summary-box {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        .member-summary-box:hover {
            border-color: rgba(59, 130, 246, 0.4);
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.05);
        }
        .member-summary-box.active-user {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(16, 185, 129, 0.05));
            border: 1px solid rgba(59, 130, 246, 0.5);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.15);
        }

        /* Modernized Table */
        .table-custom { color: #f1f5f9; font-size: 14px; border-collapse: separate; border-spacing: 0 8px; width: 100%; }
        .table-custom thead th { background: transparent; color: #94a3b8; text-transform: uppercase; font-size: 11px; letter-spacing: 0.8px; border: none; padding: 0 16px 8px 16px; }
        .table-custom tbody tr { background: #161e33; box-shadow: 0 2px 10px rgba(0,0,0,0.2); transition: all 0.2s; }
        .table-custom tbody tr:hover { background: #1c2642; transform: scale(1.002); }
        .table-custom tbody td { padding: 16px; border: none; vertical-align: middle; }
        .table-custom tbody td:first-child { border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
        .table-custom tbody td:last-child { border-top-right-radius: 12px; border-bottom-right-radius: 12px; }

        .badge-category { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; }
        .member-checkbox-box { max-height: 140px; overflow-y: auto; background: #1a2238; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 12px; }
        
        .modal-content { background-color: #121829 !important; border: 1px solid rgba(255,255,255,0.12) !important; color: #ffffff !important; border-radius: 20px !important; box-shadow: 0 25px 50px rgba(0,0,0,0.8); }
        .modal-header, .modal-footer { border-color: rgba(255,255,255,0.08) !important; padding: 20px 24px; }
        .modal-body { padding: 24px; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold text-white d-flex align-items-center" href="#">
                <i class="fa-solid fa-wallet text-primary me-2 fs-4"></i> <?= htmlspecialchars($group_name); ?>
                <span class="badge bg-secondary ms-3 fs-6 px-3 py-1 fw-semibold">Code: <?= htmlspecialchars($_SESSION['group_code'] ?? 'N/A'); ?></span>
            </a>
            <div class="d-flex align-items-center">
                <a href="group_login.php" class="btn btn-outline-light btn-sm px-3 py-2 rounded-pill fw-bold me-2"><i class="fa-solid fa-exchange-alt me-1"></i> Switch Group</a>
                <a href="actions/logout.php" class="btn btn-outline-danger btn-sm px-3 py-2 rounded-pill fw-bold"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="main-container">
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981; border-radius: 14px;">
                <i class="fa-solid fa-circle-check me-2"></i> <?= $success_msg; ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" style="background: rgba(244, 63, 94, 0.15); border: 1px solid rgba(244, 63, 94, 0.3); color: #f43f5e; border-radius: 14px;">
                <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error_msg; ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-4">
                <div class="stat-card mb-4">
                    <div class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.8px;">Total Spent (<?= date('F Y', strtotime($current_month)); ?>)</div>
                    <div class="fs-1 fw-extrabold text-white mt-2">₹<?= number_format($total_spend, 2); ?></div>
                </div>

                <!-- Add Expense Form -->
                <div class="dashboard-card">
                    <h5 class="fw-bold mb-4 text-white"><i class="fa-solid fa-receipt text-primary me-2"></i> Add Group Expense</h5>
                    <form action="group_dashboard.php?i=<?= $group_id; ?>&month=<?= $current_month; ?>" method="POST">
                        
                        <div class="mb-3">
                            <label class="form-label">Date & Time</label>
                            <input type="datetime-local" name="expense_date" class="form-control" value="<?= date('Y-m-d\TH:i'); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description / Title</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Room Rent, Groceries" required>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Amount (₹)</label>
                                <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Total Amount (₹)</label>
                                <input type="number" step="0.01" name="total_amount" class="form-control" placeholder="Optional">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Category</label>
                                <select name="category" class="form-select">
                                    <option value="General">General</option>
                                    <option value="Food">Food & Dining</option>
                                    <option value="Rent">Rent & Utilities</option>
                                    <option value="Shopping">Shopping</option>
                                    <option value="Travel">Travel</option>
                                </select>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Pay Mode</label>
                                <select name="pay_mode" class="form-select">
                                    <option value="Cash">Cash</option>
                                    <option value="UPI">UPI / Online</option>
                                    <option value="Card">Card</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Paid By</label>
                            <select name="paid_by" class="form-select" required>
                                <option value="">Select Member</option>
                                <?php foreach ($members as $member): ?>
                                    <option value="<?= $member['id']; ?>" <?= ($member['id'] == $logged_in_user_id) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($member['full_name']); ?> <?= ($member['id'] == $logged_in_user_id) ? '(You)' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Split Among Members (Paid To)</label>
                            <div class="member-checkbox-box">
                                <?php if (empty($members)): ?>
                                    <small class="text-muted">No members available to split.</small>
                                <?php else: ?>
                                    <?php foreach ($members as $member): ?>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input" type="checkbox" name="paid_to_members[]" value="<?= $member['id']; ?>" id="mem_chk_<?= $member['id']; ?>" checked>
                                            <label class="form-check-label text-white small" for="mem_chk_<?= $member['id']; ?>">
                                                <?= htmlspecialchars($member['full_name']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted mt-1 d-block" style="font-size: 11px;">Uncheck anyone to exclude them from the split.</small>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Type</label>
                                <select name="type" class="form-select">
                                    <option value="Expense">Expense</option>
                                    <option value="Contribution">Contribution</option>
                                </select>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="Paid">Paid</option>
                                    <option value="Pending">Pending</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Notes</label>
                            <input type="text" name="notes" class="form-control" placeholder="Additional info...">
                        </div>

                        <button type="submit" name="add_expense" class="btn-custom"><i class="fa-solid fa-plus-circle me-2"></i> Add & Split Equally</button>
                    </form>
                </div>

                <!-- Add Member Form -->
                <div class="dashboard-card">
                    <h5 class="fw-bold mb-4 text-white"><i class="fa-solid fa-user-plus text-accent me-2"></i> Add Group Member</h5>
                    <form action="group_dashboard.php?i=<?= $group_id; ?>&month=<?= $current_month; ?>" method="POST">
                        <div class="mb-3">
                            <label class="form-label">Select Registered User</label>
                            <select name="new_member_id" class="form-select" required>
                                <option value="">Choose User</option>
                                <?php foreach ($all_users as $usr): ?>
                                    <option value="<?= $usr['id']; ?>"><?= htmlspecialchars($usr['full_name']); ?> (<?= htmlspecialchars($usr['email']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="add_member" class="btn-secondary-custom"><i class="fa-solid fa-user-check me-2"></i> Add Member to Group</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <!-- Member Financial Summaries -->
                <div class="dashboard-card">
                    <h5 class="fw-bold mb-4 text-white d-flex align-items-center">
                        <i class="fa-solid fa-chart-pie text-accent me-2 fs-5"></i> Member Financial Summaries (<?= date('F Y', strtotime($current_month)); ?>)
                    </h5>
                    <div class="row g-3">
                        <?php foreach ($member_stats as $m_id => $m_data): 
                            $net = $m_data['total_paid'] - $m_data['total_share'];
                            $is_logged_in = ($m_id == $logged_in_user_id);
                        ?>
                            <div class="col-md-4">
                                <div class="member-summary-box h-100 d-flex flex-column justify-content-between <?= $is_logged_in ? 'active-user' : ''; ?>">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle bg-primary bg-opacity-25 text-primary d-flex align-items-center justify-content-center me-2 fw-bold shadow-sm" style="width: 34px; height: 34px; font-size: 13px;">
                                                    <?= strtoupper(substr($m_data['name'], 0, 1)); ?>
                                                </div>
                                                <h6 class="mb-0 fw-bold text-white" style="font-size: 15px;"><?= htmlspecialchars($m_data['name']); ?> <?= $is_logged_in ? '(You)' : ''; ?></h6>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-dark border border-secondary px-2 py-1 text-info fw-semibold" style="font-size: 11px; border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#memberModal<?= $m_id; ?>">
                                                <i class="fa-solid fa-circle-info me-1"></i> Details
                                            </button>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-1 bg-dark bg-opacity-40 p-2 rounded-3">
                                            <span class="small text-muted fw-semibold">Paid:</span> 
                                            <strong class="text-success fs-6">₹<?= number_format($m_data['total_paid'], 2); ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-2 bg-dark bg-opacity-40 p-2 rounded-3">
                                            <span class="small text-muted fw-semibold">Share:</span> 
                                            <strong class="text-info fs-6">₹<?= number_format($m_data['total_share'], 2); ?></strong>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <hr class="my-2 border-secondary opacity-25">
                                        <div class="small pt-1">
                                            <?php if ($net > 0): ?>
                                                <span class="text-success fw-bold d-flex align-items-center"><i class="fa-solid fa-circle-arrow-down me-1"></i> Gets back: ₹<?= number_format($net, 2); ?></span>
                                            <?php elseif ($net < 0): ?>
                                                <span class="text-danger fw-bold d-flex align-items-center"><i class="fa-solid fa-circle-arrow-up me-1"></i> Needs to pay: ₹<?= number_format(abs($net), 2); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted fw-bold"><i class="fa-solid fa-circle-check me-1"></i> Settled up</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Modal for each member's breakdown -->
                            <div class="modal fade" id="memberModal<?= $m_id; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-user-shield text-primary me-2"></i> <?= htmlspecialchars($m_data['name']); ?>'s Breakdown (<?= date('F Y', strtotime($current_month)); ?>)</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3 mb-4">
                                                <div class="col-md-6">
                                                    <div class="p-3 rounded-4 bg-dark border border-secondary">
                                                        <div class="small text-muted text-uppercase fw-bold mb-1">Total Paid by Member</div>
                                                        <div class="fs-4 text-success fw-extrabold">₹<?= number_format($m_data['total_paid'], 2); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="p-3 rounded-4 bg-dark border border-secondary">
                                                        <div class="small text-muted text-uppercase fw-bold mb-1">Total Share / Burden</div>
                                                        <div class="fs-4 text-info fw-extrabold">₹<?= number_format($m_data['total_share'], 2); ?></div>
                                                    </div>
                                                </div>
                                            </div>

                                            <h6 class="fw-bold text-accent mb-3"><i class="fa-solid fa-list-check me-2"></i> Expenses Paid By <?= htmlspecialchars($m_data['name']); ?>:</h6>
                                            <?php if (empty($m_data['paid_expenses'])): ?>
                                                <p class="small text-muted fst-italic">No expenses paid this month.</p>
                                            <?php else: ?>
                                                <div class="table-responsive mb-4">
                                                    <table class="table table-sm align-middle text-white" style="background: transparent;">
                                                        <thead>
                                                            <tr class="text-muted small">
                                                                <th>DATE</th>
                                                                <th>CATEGORY</th>
                                                                <th>DESCRIPTION</th>
                                                                <th class="text-end">AMOUNT</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($m_data['paid_expenses'] as $pe): ?>
                                                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                                                    <td class="py-2"><?= date('d M', strtotime($pe['created_at'])); ?></td>
                                                                    <td><span class="badge-category"><?= htmlspecialchars($pe['category'] ?? 'General'); ?></span></td>
                                                                    <td class="fw-bold"><?= htmlspecialchars($pe['title']); ?></td>
                                                                    <td class="text-success fw-bold text-end">₹<?= number_format($pe['amount'], 2); ?></td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php endif; ?>

                                            <h6 class="fw-bold text-accent mb-3"><i class="fa-solid fa-receipt me-2"></i> Where Their Share Goes (Splits):</h6>
                                            <?php if (empty($m_data['share_items'])): ?>
                                                <p class="small text-muted fst-italic">No split shares recorded this month.</p>
                                            <?php else: ?>
                                                <div class="table-responsive">
                                                    <table class="table table-sm align-middle text-white" style="background: transparent;">
                                                        <thead>
                                                            <tr class="text-muted small">
                                                                <th>DATE</th>
                                                                <th>EXPENSE NAME</th>
                                                                <th>PAID BY</th>
                                                                <th class="text-end">THEIR SHARE</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($m_data['share_items'] as $si): ?>
                                                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                                                    <td class="py-2"><?= date('d M', strtotime($si['created_at'])); ?></td>
                                                                    <td class="fw-bold"><?= htmlspecialchars($si['title']); ?></td>
                                                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($si['payer_name']); ?></span></td>
                                                                    <td class="text-info fw-bold text-end">₹<?= number_format($si['amount'], 2); ?></td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill fw-bold" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Expenses History (Modern Table Design) -->
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                        <h5 class="fw-bold mb-0 text-white"><i class="fa-solid fa-list-ul text-primary me-2"></i> Expenses for <?= date('F Y', strtotime($current_month)); ?></h5>
                        <div class="d-flex align-items-center gap-2">
                            <label class="form-label mb-0 text-muted">Select Month:</label>
                            <input type="month" class="form-control form-control-sm w-auto" value="<?= $current_month; ?>" onchange="window.location.href='group_dashboard.php?i=<?= $group_id; ?>&month='+this.value">
                        </div>
                    </div>

                    <?php if (empty($expenses)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-folder-open fs-1 mb-2 opacity-50"></i>
                            <p class="mb-0">No transactions found for this month.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table-custom align-middle">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Category</th>
                                        <th>Description</th>
                                        <th>Pay Mode</th>
                                        <th>Amount</th>
                                        <th>Total</th>
                                        <th>Paid By</th>
                                        <th>Split Info</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expenses as $e): ?>
                                        <tr>
                                            <td class="fw-semibold text-muted"><?= date('d M', strtotime($e['created_at'])); ?></td>
                                            <td><span class="badge-category"><?= htmlspecialchars($e['category'] ?? 'General'); ?></span></td>
                                            <td class="fw-bold text-white"><?= htmlspecialchars($e['title']); ?></td>
                                            <td><span class="text-secondary small fw-semibold"><i class="fa-solid fa-wallet me-1"></i> <?= htmlspecialchars($e['pay_mode'] ?? 'Cash'); ?></span></td>
                                            <td class="text-success fw-extrabold fs-6">₹<?= number_format($e['amount'], 2); ?></td>
                                            <td class="text-muted">₹<?= number_format($e['total_amount'] ?? $e['amount'], 2); ?></td>
                                            <td><span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25 px-2 py-1"><?= htmlspecialchars($e['payer_name']); ?></span></td>
                                            <td><small class="text-white-50"><?= htmlspecialchars($e['paid_to'] ?? 'All'); ?></small></td>
                                            <td>
                                                <span class="badge bg-<?= (($e['status'] ?? 'Paid') == 'Paid') ? 'success' : 'warning'; ?> bg-opacity-25 text-<?= (($e['status'] ?? 'Paid') == 'Paid') ? 'success' : 'warning'; ?> px-2 py-1">
                                                    <?= htmlspecialchars($e['status'] ?? 'Paid'); ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <a href="group_dashboard.php?i=<?= $group_id; ?>&month=<?= $current_month; ?>&delete_expense=<?= $e['id']; ?>" class="btn btn-sm btn-outline-danger border-0 py-1 px-2" onclick="return confirm('Are you sure you want to delete this expense?');" title="Delete Expense">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Group Members List -->
                <div class="dashboard-card">
                    <h5 class="fw-bold mb-3 text-white"><i class="fa-solid fa-user-group text-primary me-2"></i> Group Members (<?= count($members); ?>)</h5>
                    <?php if (empty($members)): ?>
                        <p class="text-muted small mb-0">No members found in this group yet.</p>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($members as $member): 
                                $is_me = ($member['id'] == $logged_in_user_id);
                            ?>
                                <div class="col-md-6">
                                    <div class="p-3 rounded-4 d-flex align-items-center" style="background: <?= $is_me ? 'rgba(59, 130, 246, 0.12)' : 'rgba(255,255,255,0.03)' ?>; border: 1px solid <?= $is_me ? 'rgba(59, 130, 246, 0.4)' : 'var(--card-border)' ?>;">
                                        <div class="rounded-circle bg-primary bg-opacity-25 text-primary d-flex align-items-center justify-content-center me-3 fw-bold" style="width: 42px; height: 42px; font-size: 15px;">
                                            <?= strtoupper(substr($member['full_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold text-white"><?= htmlspecialchars($member['full_name']); ?> <?= $is_me ? '(You)' : ''; ?></h6>
                                            <small class="text-muted"><?= htmlspecialchars($member['email'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>