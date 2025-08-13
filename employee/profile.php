<?php
ob_start(); 
require_once '../config.php';
require_once '../includes/phpqrcode/qrlib.php';

if (!isLoggedIn() || !isEmployee()) {
    redirect('/auth/login.php');
}

$db = getDB();
$employee_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT e.* FROM employees e JOIN users u ON e.user_id = u.id WHERE u.id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    redirect('/auth/login.php'); 
}

$stmt = $db->prepare("SELECT * FROM salaries WHERE employee_id = ? ORDER BY start_date DESC LIMIT 1");
$stmt->bind_param("i", $employee['id']);
$stmt->execute();
$salary = $stmt->get_result()->fetch_assoc();
$stmt->close();

$qrContent = "Employee ID: {$employee['id']}\nName: {$employee['first_name']} {$employee['last_name']}\nPosition: {$employee['position']}";
$qrFilename = "emp_{$employee['id']}.png";
$qrPath = QRCODE_DIR . $qrFilename;

if (!file_exists($qrPath)) {
    QRcode::png($qrContent, $qrPath, QR_ECLEVEL_L, 6);
}

$qrUrl = BASE_PATH . '/uploads/qrcodes/' . $qrFilename;
$pageTitle = "My Profile";
?>
<html>
<head>  
<style>
body {
    background-color: #f5f7fb;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.06);
    background-color: #fff;
}

.card-header {
    background-color: transparent;
    border-bottom: 1px solid #e9ecef;
    font-weight: 600;
    font-size: 1rem;
    padding: 1rem 1.25rem;
}

.img-thumbnail {
    border-radius: 12px;
    object-fit: cover;
    border: 2px solid #ddd;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    width: 140px;
    height: 140px;
}

.card-body.text-center img {
    margin-bottom: 15px;
}

.table {
    font-size: 0.95rem;
    margin-bottom: 0;
}

.table th {
    width: 35%;
    background-color: #f1f3f5;
    font-weight: 600;
}

.table-bordered td, .table-bordered th {
    border: 1px solid #dee2e6;
}

.table-bordered {
    border-radius: 12px;
    overflow: hidden;
}

h4, h5 {
    font-weight: 600;
}

.text-muted {
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .card-header h5 {
        font-size: 1rem;
    }
    .table th, .table td {
        font-size: 0.9rem;
    }
}
</style>
</head>
<body>
<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Employee Card</h5>
            </div>
            <div class="card-body text-center">
                <?php if ($employee['photo_path']): ?>
                    <img src="/uploads/photos/<?php echo basename($employee['photo_path']); ?>" 
                         class="img-thumbnail mb-3" style="width: 150px; height: 150px;">
                <?php endif; ?>
                <h4><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h4>
                <p class="text-muted"><?php echo ucwords(str_replace('_', ' ', $employee['position'])); ?></p>
                <div class="mb-3">
                    <img src="<?= $qrUrl ?>" alt="Employee QR Code" class="img-fluid" style="width: 150px; height: 150px;">
                    <p>ID: EMP-<?php echo str_pad($employee['id'], 5, '0', STR_PAD_LEFT); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Personal Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr>
                        <th>Name</th>
                        <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                    </tr>
                    <tr>
                        <th>Position</th>
                        <td><?php echo ucwords(str_replace('_', ' ', $employee['position'])); ?></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><?php echo htmlspecialchars($employee['email']); ?></td>
                    </tr>
                    <tr>
                        <th>Phone</th>
                        <td><?php echo htmlspecialchars($employee['telephone']); ?></td>
                    </tr>
                    <tr>
                        <th>Nationality</th>
                        <td><?php echo htmlspecialchars($employee['nationality']); ?></td>
                    </tr>
                    <tr>
                        <th>Residence Type</th>
                        <td><?php echo ucfirst($employee['residence_type']); ?></td>
                    </tr>
                    <?php if ($employee['residence_type'] === 'rwandan'): ?>
                        <tr>
                            <th>Address</th>
                            <td>
                                <?php echo htmlspecialchars($employee['province'] . ', ' . $employee['district'] . ', ' . 
                                    $employee['sector'] . ', ' . $employee['cell'] . ', ' . $employee['village']); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <th>Address</th>
                            <td>
                                <?php echo htmlspecialchars($employee['country'] . ', ' . $employee['city']); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        
        <?php if ($salary): ?>
        <div class="card">
            <div class="card-header">
                <h5>Salary Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr>
                        <th>Amount</th>
                        <td>$<?php echo number_format($salary['amount'], 2); ?></td>
                    </tr>
                    <tr>
                        <th>Start Date</th>
                        <td><?php echo date('M d, Y', strtotime($salary['start_date'])); ?></td>
                    </tr>
                    <tr>
                        <th>Working Zone</th>
                        <td><?php echo htmlspecialchars($salary['working_zone']); ?></td>
                    </tr>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

<?php
$page_content = ob_get_clean(); 
include '../includes/header.php';
?>
