<?php
require_once '../../config.php';
ob_start();

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect(BASE_PATH . '/auth/login.php');
}

$db = getDB();

$missions = $db->query("
    SELECT m.*, e.first_name, e.last_name 
    FROM missions m
    JOIN employees e ON m.employee_id = e.id
    ORDER BY m.status, m.start_date DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<?php 
$pageTitle = "Mission Requests";
?>

<h2>Mission Requests</h2>

<table class="table table-striped mt-4">
    <thead>
        <tr>
            <th>Employee</th>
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
            <td><?php echo htmlspecialchars($mission['first_name'] . ' ' . $mission['last_name']); ?></td>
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
                <a href="approve.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info">Review</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php
$page_content = ob_get_clean();
include '../../includes/header.php';
?>