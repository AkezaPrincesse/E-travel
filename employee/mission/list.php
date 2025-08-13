<?php
require_once '../../config.php';
ob_start();

if (!isLoggedIn() || !isEmployee()) {
    redirect('/auth/login.php');
}

$db = getDB();
$employee_id = $_SESSION['user_id'];

$missions = $db->query("
    SELECT * FROM missions 
    WHERE employee_id = $employee_id
    ORDER BY start_date DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<?php 
$pageTitle = "My Mission Requests";

?>
<html>
    <head>
        <style>
body {
    background-color: #f8f9fa;
    color: #333333;
}

h2 {
    font-family: 'Poppins', sans-serif;
    font-weight: 600;
    color: #020817;
    margin-bottom: 20px;
}

.table {
    font-family: 'Poppins', sans-serif;
    font-size: 0.95rem;
    background-color: #ffffff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.table thead {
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

.badge {
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
    padding: 6px 12px;
    border-radius: 12px;
    text-transform: capitalize;
}

.badge.bg-success {
    background-color: #04B440 !important;
    color: #ffffff;
}

.badge.bg-danger {
    background-color: #D32F2F !important;
    color: #ffffff;
}

.badge.bg-warning {
    background-color: #F57C00 !important;
    color: #ffffff;
}

.btn-info {
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
    background-color: #450468;
    border-color: #450468;
    padding: 6px 12px;
    transition: all 0.2s ease;
    color: #ffffff;
}

.btn-info:hover {
    background-color: #1557a0;
    border-color: #1557a0;
    color: #ffffff;
}

.btn-sm {
    font-size: 0.875rem;
}

@media (max-width: 768px) {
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
    }

    .table tbody td:nth-child(1)::before { content: "Title"; }
    .table tbody td:nth-child(2)::before { content: "Dates"; }
    .table tbody td:nth-child(3)::before { content: "Status"; }
    .table tbody td:nth-child(4)::before { content: "Budget"; }
    .table tbody td:nth-child(5)::before { content: "Actions"; }
}
        </style>
    </head>
    <body>
        
 

<h2>My Mission Requests</h2>

<table class="table table-striped mt-4">
    <thead>
        <tr>
            <th>Title</th>
            <th>Dates</th>
            <th>Status</th>
            <th>Budget</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($missions as $mission): ?>
        <tr>
            <td><?php echo htmlspecialchars($mission['title']); ?></td>
            <td>
                <?php echo date('M d, Y', strtotime($mission['start_date'])); ?> - 
                <?php echo date('M d, Y', strtotime($mission['end_date'])); ?>
            </td>
            <td>
                <span class="badge bg-<?php 
                    switch($mission['status']) {
                        case 'approved': echo 'success'; break;
                        case 'rejected': echo 'danger'; break;
                        default: echo 'warning';
                    }
                ?>">
                    <?php echo ucfirst($mission['status']); ?>
                </span>
            </td>
            <td>
                <?php echo $mission['budget'] ? '$' . number_format($mission['budget'], 2) : 'N/A'; ?>
            </td>
            <td>
                <a href="view.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info">View</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
   </body>
</html>

<?php
$page_content = ob_get_clean();
include '../../includes/header.php';
?>