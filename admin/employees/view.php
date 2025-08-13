<?php
error_reporting(E_ALL & ~E_DEPRECATED);
require_once '../../config.php';
require_once '../../includes/phpqrcode/qrlib.php';

ob_start();

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect(BASE_PATH . '/auth/login.php');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('list.php');
}

$db = getDB();
$id = (int)$_GET['id'];

$employee = $db->query("
    SELECT e.*, s.amount as salary, s.working_zone,
           s.created_at as salary_created, s.updated_at as salary_updated
    FROM employees e
    LEFT JOIN salaries s ON e.id = s.employee_id
    WHERE e.id = $id
")->fetch_assoc();

if (!$employee) {
    redirect('list.php');
}

$qrContent = "Employee ID: {$employee['id']}\nName: {$employee['first_name']} {$employee['last_name']}\nPosition: {$employee['position']}";
$qrFilename = "emp_{$employee['id']}.png";
$qrPath = QRCODE_DIR . $qrFilename;

if (!file_exists($qrPath)) {
    QRcode::png($qrContent, $qrPath, QR_ECLEVEL_L, 6);
}

$qrUrl = BASE_PATH . '/uploads/qrcodes/' . $qrFilename;

$pageTitle = "View Employee: " . htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']);

?>

<div class="container py-4">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Employee Details</h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 text-center mb-4">
                    <?php 
                    $photoPath = BASE_PATH . '/uploads/photos/' . basename($employee['photo_path']);
                    if (!empty($employee['photo_path']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $photoPath)): 
                    ?>
                        <img src="<?= $photoPath ?>" class="img-thumbnail mb-3" style="max-height: 200px;">
                    <?php else: ?>
                        <div class="avatar-lg mx-auto mb-3">
                            <?= strtoupper(substr($employee['first_name'], 0, 1) . substr($employee['last_name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></h3>
                    <h5 class="text-muted"><?= ucwords(str_replace('_', ' ', $employee['position'])) ?></h5>
                    
                    <div class="mt-4">
                        <div class="card">
                            
                            <div class="card-body text-center">
                                <img src="<?= $qrUrl ?>" alt="Employee QR Code" class="img-fluid" style="max-width: 150px;">
                                <p class="mt-2 mb-0">ID: EMP-<?= str_pad($employee['id'], 5, '0', STR_PAD_LEFT) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="border-bottom pb-2">Personal Information</h5>
                            <dl class="row">
                                <dt class="col-sm-4">Email</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($employee['email']) ?></dd>
                                
                                <dt class="col-sm-4">Telephone</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($employee['telephone']) ?></dd>
                                
                                <dt class="col-sm-4">Nationality</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($employee['nationality']) ?></dd>
                                
                                <dt class="col-sm-4">Residence Type</dt>
                                <dd class="col-sm-8"><?= ucfirst($employee['residence_type']) ?></dd>
                            </dl>
                        </div>
                        
                        <div class="col-md-6">
                            <h5 class="border-bottom pb-2">Employment Details</h5>
                            <dl class="row">
                                <dt class="col-sm-4">Salary</dt>
                                <dd class="col-sm-8">
                                    <?php if ($employee['salary']): ?>
                                        <span class="badge bg-success">
                                            <?= number_format($employee['salary'], 2) ?> Rwf
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Not set</span>
                                    <?php endif; ?>
                                </dd>
                                
                                <dt class="col-sm-4">Working Zone</dt>
                                <dd class="col-sm-8">
                                    <?php if ($employee['working_zone']): ?>
                                        <span class="badge bg-info"><?= $employee['working_zone'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Not set</span>
                                    <?php endif; ?>
                                </dd>
                                
                                <dt class="col-sm-4">Salary Updated</dt>
                                <dd class="col-sm-8">
                                    <?= $employee['salary_updated'] ? date('M j, Y', strtotime($employee['salary_updated'])) : 'N/A' ?>
                                </dd>
                            </dl>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-12">
                            <h5 class="border-bottom pb-2">Address Information</h5>
                            <?php if ($employee['residence_type'] === 'rwandan'): ?>
                                <dl class="row">
                                    <dt class="col-sm-2">Province</dt>
                                    <dd class="col-sm-4"><?= htmlspecialchars($employee['province']) ?></dd>
                                    
                                    <dt class="col-sm-2">District</dt>
                                    <dd class="col-sm-4"><?= htmlspecialchars($employee['district']) ?></dd>
                                    
                                    <dt class="col-sm-2">Sector</dt>
                                    <dd class="col-sm-4"><?= htmlspecialchars($employee['sector']) ?></dd>
                                    
                                    <dt class="col-sm-2">Cell</dt>
                                    <dd class="col-sm-4"><?= htmlspecialchars($employee['cell']) ?></dd>
                                    
                                    <dt class="col-sm-2">Village</dt>
                                    <dd class="col-sm-4"><?= htmlspecialchars($employee['village']) ?></dd>
                                </dl>
                            <?php else: ?>
                                <dl class="row">
                                    <dt class="col-sm-2">Country</dt>
                                    <dd class="col-sm-4"><?= htmlspecialchars($employee['country']) ?></dd>
                                    
                                    <dt class="col-sm-2">City</dt>
                                    <dd class="col-sm-4"><?= htmlspecialchars($employee['city']) ?></dd>
                                </dl>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-4">
                <a href="edit.php?id=<?= $employee['id'] ?>" class="btn btn-warning">
                    <i class="fas fa-edit"></i> Edit Employee
                </a>
                <a href="list.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
    </div>
</div>

<style>
    .avatar-lg {
        width: 120px;
        height: 120px;
        background-color: #450468;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        font-weight: bold;
        margin: 0 auto;
    }
    
    dl.row dt {
        font-weight: 500;
    }
    
    dl.row dd {
        margin-bottom: 0.5rem;
    }
</style>

<?php
$page_content = ob_get_clean(); 
include '../../includes/header.php';
?>