<?php
require_once '../config.php';
ob_start();

if (!isLoggedIn() || !isBillingOfficer()) {
    redirect(BASE_PATH . '/auth/login.php');
}

$db = getDB();

$missions = $db->query("
    SELECT m.*, e.first_name, e.last_name, e.position 
    FROM missions m
    JOIN employees e ON m.employee_id = e.id
    WHERE m.status = 'approved'
    ORDER BY m.start_date DESC
")->fetch_all(MYSQLI_ASSOC);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mission_id'])) {
    $mission_id = (int)$_POST['mission_id'];
    
    $stmt = $db->prepare("UPDATE missions SET status = 'completed' WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $mission_id);
        
        if ($stmt->execute()) {
            $success = "Mission marked as paid successfully";
            $missions = $db->query("
                SELECT m.*, e.first_name, e.last_name, e.position 
                FROM missions m
                JOIN employees e ON m.employee_id = e.id
                WHERE m.status = 'approved'
                ORDER BY m.start_date DESC
            ")->fetch_all(MYSQLI_ASSOC);
        } else {
            $error = "Error updating mission: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Database error: " . $db->error;
    }
}

$pageTitle = "Approved Missions - Billing Officer Dashboard";
?>

<style>
    .mission-container {
        padding: 20px;
    }

    .mission-container h2 {
        font-family: 'Poppins', sans-serif;
        font-weight: 600;
        color: #000000;
        margin-bottom: 20px;
    }

    .alert {
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
    }

    .alert-success {
        background-color: #d4edda;
        border-color: #c3e6cb;
        color: #155724;
    }

    .alert-danger {
        background-color: #f8d7da;
        border-color: #f5c6cb;
        color: #721c24;
    }

    .table-responsive {
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .table {
        font-family: 'Poppins', sans-serif;
        font-size: 0.95rem;
        background-color: #ffffff;
    }

    .table thead.thead-light {
        background-color: #1a73e8;
        color: #ffffff;
    }

    .table thead th {
        font-weight: 500;
        padding: 12px;
        text-align: left;
        border-bottom: none;
    }

    .table tbody tr {
        transition: background-color 0.2s ease;
    }

    .table tbody tr:hover {
        background-color: #f1f3f5;
    }

    .table tbody td {
        padding: 12px;
        vertical-align: middle;
        border-top: 1px solid #dee2e6;
    }

    .btn {
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .btn-success {
        background-color: #04B440;
        border-color: #04B440;
        border-radius: 8px;
        color: #ffffff;
    }

    .btn-success:hover {
        background-color: #038b36;
        border-color: #038b36;
    }

    .btn-info {
        background-color: #450468;
        border-color: #450468;
        color: #ffffff;
        border-radius: 8px;
    }

    .btn-info:hover {
        background-color: #1557a0;
        border-color: #1557a0;
    }

    .btn-sm {
        font-size: 0.875rem;
        padding: 6px 12px;
    }

    .ml-1 {
        margin-left: 0.25rem ;
    }

    @media (max-width: 768px) {
        .mission-container {
            padding: 10px;
        }

        .table thead {
            display: none;
        }

        .table tbody tr {
            display: block;
            margin-bottom: 15px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
        }

        .table tbody td {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            border: none;
            width: 100%;
        }

        .table tbody td::before {
            content: attr(data-label);
            font-weight: 500;
            color: #1a73e8;
            margin-right: 10px;
            flex-shrink: 0;
        }

        .table tbody td:nth-child(1)::before { content: "Employee"; }
        .table tbody td:nth-child(2)::before { content: "Position"; }
        .table tbody td:nth-child(3)::before { content: "Mission"; }
        .table tbody td:nth-child(4)::before { content: "Dates"; }
        .table tbody td:nth-child(5)::before { content: "Budget"; }
        .table tbody td:nth-child(6)::before { content: "Actions"; }

        .btn-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .btn-group .btn {
            width: 100%;
        }
    }
</style>

<div class="mission-container">
    <h2>Approved Missions</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead class="thead-light">
                <tr>
                    <th>Employee</th>
                    <th>Position</th>
                    <th>Mission</th>
                    <th>Dates</th>
                    <th>Budget</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($missions as $mission): ?>
                <tr>
                    <td><?php echo htmlspecialchars($mission['first_name'] . ' ' . $mission['last_name']); ?></td>
                    <td><?php echo ucwords(str_replace('_', ' ', $mission['position'])); ?></td>
                    <td><?php echo htmlspecialchars($mission['title']); ?></td>
                    <td>
                        <?php echo date('M d, Y', strtotime($mission['start_date'])); ?> - 
                        <?php echo date('M d, Y', strtotime($mission['end_date'])); ?>
                    </td>
                    <td>$<?php echo number_format($mission['budget'], 2); ?></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="mission_id" value="<?php echo $mission['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-success">
                                Mark Paid
                            </button>
                        </form>
                        <a href="<?php echo BASE_PATH; ?>/admin/missions/approve.php?id=<?php echo $mission['id']; ?>" 
                           class="btn btn-sm btn-info ml-1">
                           Details
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$page_content = ob_get_clean();
include '../includes/header.php';
?>