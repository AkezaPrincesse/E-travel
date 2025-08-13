<?php
require_once '../config.php';

ob_start(); 

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect(BASE_PATH . '/auth/login.php');
}

$db = getDB();

$employeeCount = $db->query("SELECT COUNT(*) as count FROM employees")->fetch_assoc()['count'];

$pendingMissions = $db->query("SELECT COUNT(*) as count FROM missions WHERE status = 'pending'")->fetch_assoc()['count'];

$recentEmployees = $db->query("SELECT * FROM employees ORDER BY id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Admin Dashboard";
?>

<style>
    .dashboard-content h2 {
        font-size: 2rem;
        font-weight: 700;
        margin: 30px 0 20px 10px;
        color: #333;
    }

    .dashboard-card {
        background-color: #fff;
        color: #333;
        border-radius: 16px;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        padding: 25px 20px;
        min-height: 160px;
        margin-bottom: 20px;
    }

    .dashboard-card:hover {
        transform: translateY(-6px);
    }

    .dashboard-card .card-title {
        font-size: 2.5rem;
        font-weight: bold;
        margin: 10px 0;
    }

    .dashboard-card .card-text {
        font-size: 0.95rem;
        color: #555;
    }

    .dashboard-card .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 600;
        font-size: 1.1rem;
        margin-bottom: 10px;
        color: #555;
        border: none;
        padding: 0;
        background-color: transparent;
    }
    
    .dashboard-card .header-icon {
        width: 32px;
        height: 32px;
    }

    .dashboard-card .btn {
        border-radius: 25px;
        padding: 6px 18px;
        font-weight: 500;
        font-size: 0.9rem;
        border: 1px solid #ddd;
        transition: 0.2s;
    }

    .dashboard-card .btn:hover {
        background-color: #f1f1f1;
    }

    .recent-employees {
        margin-top: 30px;
    }

    .recent-employees .card {
        border-radius: 16px;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.05);
    }

    .table-striped tbody tr {
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.03);
        border-radius: 12px;
    }

    @media (max-width: 768px) {
        .dashboard-card {
            margin-bottom: 20px;
        }

        .dashboard-content h2 {
            text-align: center;
            margin-left: 0;
        }
    }
</style>

<div class="dashboard-content">
    <h2>Admin Dashboard</h2>

    <div class="row">
        <div class="col-md-4">
            <div class="dashboard-card">
                <div class="card-header">
                    <span>Employees</span>
                    <img src="<?php echo BASE_PATH; ?>/assets/icons/people.svg" alt="Employees" class="header-icon">
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo $employeeCount; ?></h5>
                    <p class="card-text">Total employees registered</p>
                    <a href="<?php echo BASE_PATH; ?>/admin/employees/list.php" class="btn btn-light">View All</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dashboard-card">
                <div class="card-header">
                    <span>Pending Missions</span>
                    <img src="<?php echo BASE_PATH; ?>/assets/icons/note.svg" alt="Missions" class="header-icon">
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo $pendingMissions; ?></h5>
                    <p class="card-text">Missions awaiting approval</p>
                    <a href="<?php echo BASE_PATH; ?>/admin/missions/list.php" class="btn btn-light">Review</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dashboard-card">
                <div class="card-header">Quick Actions</div>
                <div class="card-body">
                    <a href="<?php echo BASE_PATH; ?>/admin/employees/add.php" class="btn btn-light mb-2">Add New Employee</a>
                    <a href="<?php echo BASE_PATH; ?>/admin/salaries/list.php" class="btn btn-light">Manage Salaries</a>
                </div>
            </div>
        </div>
    </div>

    <div class="recent-employees">
        <div class="card">
            <div class="card-header">
                <h5>Recently Added Employees</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentEmployees as $employee): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                            <td><?php echo ucwords(str_replace('_', ' ', $employee['position'])); ?></td>
                            <td><?php echo htmlspecialchars($employee['email']); ?></td>
                            <td>
                                <a href="<?php echo BASE_PATH; ?>/admin/employees/view.php?id=<?php echo $employee['id']; ?>" class="btn btn-sm btn-info">View</a>
                                <a href="<?php echo BASE_PATH; ?>/admin/employees/edit.php?id=<?php echo $employee['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$page_content = ob_get_clean();
include '../includes/header.php';
?>