<?php
require_once '../../config.php';
ob_start();

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect('/auth/login.php');
}

$db = getDB();

$salaries = $db->query("
    SELECT s.*, e.first_name, e.last_name, e.position 
    FROM salaries s
    JOIN employees e ON s.employee_id = e.id
    ORDER BY e.last_name, e.first_name
")->fetch_all(MYSQLI_ASSOC);
?>

<?php 
$pageTitle = "Salary Management";
?>

<h2>Salary Management</h2>

<table class="table table-striped mt-4">
    <thead>
        <tr>
            <th>Employee</th>
            <th>Position</th>
            <th>Salary</th>
            <th>Start Date</th>
            <th>Working Zone</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($salaries as $salary): ?>
        <tr>
            <td><?php echo htmlspecialchars($salary['first_name'] . ' ' . $salary['last_name']); ?></td>
            <td><?php echo ucwords(str_replace('_', ' ', $salary['position'])); ?></td>
            <td>$<?php echo number_format($salary['amount'], 2); ?></td>
            <td><?php echo date('M d, Y', strtotime($salary['start_date'])); ?></td>
            <td><?php echo htmlspecialchars($salary['working_zone']); ?></td>
            <td>
                <a href="#" class="btn btn-sm btn-warning">Edit</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php
$page_content = ob_get_clean();
include '../../includes/header.php';
?>