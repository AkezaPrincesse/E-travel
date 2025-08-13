<?php
require_once '../../config.php';
ob_start();

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect('/auth/login.php');
}

$db = getDB();

$employees = $db->query("SELECT * FROM employees ORDER BY last_name, first_name")->fetch_all(MYSQLI_ASSOC);
?>

<?php 
$pageTitle = "Employee List";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Employee List</h2>
    <a href="add.php" class="btn btn-primary">Add New Employee</a>
</div>

<table class="table table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Position</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($employees as $employee): ?>
        <tr>
            <td><?php echo $employee['id']; ?></td>
            <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
            <td><?php echo ucwords(str_replace('_', ' ', $employee['position'])); ?></td>
            <td><?php echo htmlspecialchars($employee['email']); ?></td>
            <td><?php echo htmlspecialchars($employee['telephone']); ?></td>
            <td>
                <a href="view.php?id=<?php echo $employee['id']; ?>" class="btn btn-sm btn-info">View</a>
                <a href="edit.php?id=<?php echo $employee['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php
$page_content = ob_get_clean();
include '../../includes/header.php';
?>