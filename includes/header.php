<?php
require_once __DIR__ . '/../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Employee Management'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>assets/css/style.css">
    <style>
        @font-face {
            font-family: 'Poppins';
            src: url('<?php echo BASE_PATH; ?>assets/fonts/poppins/Poppins-Regular.ttf') format('truetype');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Poppins';
            src: url('<?php echo BASE_PATH; ?>assets/fonts/poppins/Poppins-SemiBold.ttf') format('truetype');
            font-weight: 500;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Poppins';
            src: url('<?php echo BASE_PATH; ?>assets/fonts/poppins/Poppins-Bold.ttf') format('truetype');
            font-weight: 600;
            font-style: normal;
            font-display: swap;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #333333;
        }

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            position: fixed;
            height: 100vh;
            background-color: #ffffff; 
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1); 
            padding: 20px 0;
            z-index: 1000; 
        }

        .sidebar-header img {
            max-width: 100%;
            padding: 0 20px;
            display: block;
        }

        .sidebar-body-part p {
            padding: 10px 20px;
            font-weight: 500;
            color: #495057;
            margin: 0;
            background-color: #f8f9fa; 
        }

        .sidebar-body-part a {
            display: flex;
            align-items: center;
            padding: 10px 20px;
            color: #333333;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }

        .sidebar-body-part a:hover {
            background-color: #f1f3f5; 
            color: #1a73e8; 
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid #dee2e6;
            background-color: #ffffff; 
            position: absolute;
            bottom: 0;
            width: 100%;
        }

        .dashboard-account {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background-color: #f8f9fa; 
            border-radius: 5px;
            margin-top: 10px;
        }

        .dashboard-account h6 {
            margin: 0;
            font-weight: 600;
            color: #333333;
        }

        .dashboard-account p {
            margin: 0;
            color: #6c757d;
            font-size: 0.9rem;
        }

        .right-container {
            margin-left: 250px;
            padding: 20px;
            background-color: #ffffff; 
            flex-grow: 1;
            min-height: 100vh;
        }

        .contents-sec {
            max-width: 100%;
        }

        td p {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 400;
        }
    </style>
</head>
<body>
<div class="dashboard">
    <section class="sidebar">
        <div class="sidebar-header">
            <a href="<?php echo BASE_PATH; ?>/">
                <img src="<?php echo BASE_PATH; ?>/../assets/icons/gologo2.png" class="img-fluid" alt="Logo">
            </a>
        </div>
        <div class="sidebar-body">
            <?php if (isLoggedIn()): ?>
                <?php if (isSuperAdmin()): ?>
                    <div class="sidebar-body-part">
                        <p><span>Admin Panel</span></p>
                        <a href="<?php echo BASE_PATH; ?>/admin/dashboard.php"><span>Dashboard</span></a>
                        <a href="<?php echo BASE_PATH; ?>/admin/employees/list.php"><span>Employees</span></a>
                        <a href="<?php echo BASE_PATH; ?>/admin/missions/list.php"><span>Missions</span></a>
                        <a href="<?php echo BASE_PATH; ?>/admin/salaries/list.php"><span>Salaries</span></a>
                        <a href="<?php echo BASE_PATH; ?>/admin/partnership.php"><span>Partnership</span></a>
                    </div>
               <?php elseif (isEmployee()): ?>
                    <div class="sidebar-body-part">
                        <p><span>Employee Menu</span></p>
                        <a href="<?php echo BASE_PATH; ?>/employee/dashboard.php"><span>Dashboard</span></a>
                        <a href="<?php echo BASE_PATH; ?>/employee/profile.php"><span>Profile</span></a>
                        <a href="<?php echo BASE_PATH; ?>/employee/mission/create.php"><span>New Mission</span></a>
                        <a href="<?php echo BASE_PATH; ?>/employee/mission/list.php"><span>My Missions</span></a>
                    </div>
                <?php elseif (isBillingOfficer()): ?>
                    <div class="sidebar-body-part">
                        <p><span>Billing</span></p>
                        <a href="<?php echo BASE_PATH; ?>/billing/dashboard.php"><span>Dashboard</span></a>
                        <a href="<?php echo BASE_PATH; ?>/billing/missions.php"><span>Approved Missions</span></a>
                        <a href="<?php echo BASE_PATH; ?>/billing/salaries.php"><span>Salaries</span></a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="sidebar-footer">
            <?php if (isLoggedIn()): ?>
                <a href="<?php echo BASE_PATH; ?>/auth/logout.php">
                    <span>Logout</span>
                </a>
                
            <?php else: ?>
                <a href="<?php echo BASE_PATH; ?>/auth/login.php"><span>Login</span></a>
                <a href="<?php echo BASE_PATH; ?>/auth/register.php"><span>Register</span></a>
            <?php endif; ?>
        </div>
    </section>

    <section class="right-container">
        <div class="contents-sec" data-bs-spy="scroll" data-bs-target="#navbar-example2" data-bs-root-margin="0px 0px -20%" data-bs-smooth-scroll="true" tabindex="0">
            <?php
            if (!isset($page_content)) {
                if (isLoggedIn()) {
                    $role = $_SESSION['user_role'] ?? '';
                    $dashboardFile = '';
                    switch ($role) {
                        case 'super_admin':
                            $dashboardFile = __DIR__ . '/../admin/dashboard.php';
                            break;
                        case 'employee':
                            $dashboardFile = __DIR__ . '/../employee/dashboard.php';
                            break;
                        case 'billing_officer':
                            $dashboardFile = __DIR__ . '/../billing/dashboard.php';
                            break;
                    }
                    if ($dashboardFile && file_exists($dashboardFile)) {
                        include $dashboardFile;
                    } else {
                        echo '<div class="alert alert-warning">Dashboard not configured for your role</div>';
                    }
                } else {
                    echo '<h1>Welcome to Employee Management</h1>';
                    echo '<p>Please <a href="' . BASE_PATH . '/auth/login.php">login</a> to continue.</p>';
                }
            } else {
                echo $page_content; 
            }
            ?>
        </div>
    </section>
</div>

<script src="<?php echo BASE_PATH; ?>assets/js/bootstrap.bundle.min.js"></script>
<script>
    const paragraphs = document.querySelectorAll('td p');
    const positiveStatuses = ['complete', 'done', 'completed', 'published', 'paid', 'active', 'finished', 'approved', 'success', 'resolved', 'confirmed'];
    const pendingStatuses = ['pending', 'processing', 'review', 'waiting', 'in progress', 'draft', 'submitted', 'scheduled', 'queued', 'reviewing'];
    const negativeStatuses = ['expired', 'denied', 'canceled', 'cancelled', 'rejected', 'failed', 'error', 'blocked', 'suspended', 'terminated'];

    paragraphs.forEach(p => {
        const text = p.textContent.trim().toLowerCase();
        if (positiveStatuses.includes(text)) {
            p.style.backgroundColor = '#EAFFF1';
            p.style.color = '#04B440';
            p.style.border = '1px solid #17C65333';
        } else if (pendingStatuses.includes(text)) {
            p.style.backgroundColor = '#FFF8E1';
            p.style.color = '#F57C00';
            p.style.border = '1px solid #FFB74D33';
        } else if (negativeStatuses.includes(text)) {
            p.style.backgroundColor = '#FFEBEE';
            p.style.color = '#D32F2F';
            p.style.border = '1px solid #EF535033';
        }
        p.style.borderRadius = '4px';
        p.style.fontWeight = '400';
        p.style.padding = '2px 8px'; 
    });
</script>
</body>
</html>