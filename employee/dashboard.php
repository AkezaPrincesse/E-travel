<?php
require_once '../config.php';
require_once '../includes/phpqrcode/qrlib.php';
ob_start(); 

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

$stmt = $db->prepare("SELECT * FROM missions WHERE employee_id = ? ORDER BY start_date DESC LIMIT 5");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$missions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Employee Dashboard";
?>
<html>
<head>
    <style>
    body {
        background-color: #f5f7fb;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .container { padding-top: 30px; }
    .card {
        border: none;
        border-radius: 16px;
        box-shadow: 0 10px 20px rgba(0,0,0,0.06);
        background-color: #fff;
    }
    .card-header {
        background-color: transparent;
        border-bottom: 1px solid #eee;
        font-weight: 600;
        font-size: 1rem;
    }
    .card-body img {
        border-radius: 12px;
        border: 2px solid #eee;
        object-fit: cover;
    }
    .card-body h5 { font-weight: 700; margin-bottom: 5px; }
    .card-body p.text-muted { font-size: 0.9rem; margin-bottom: 8px; }
    .card-body img[alt="QR Code"] {
        margin-top: 12px;
        border-radius: 8px;
        border: 1px solid #ddd;
    }
    .table { font-size: 0.95rem; margin-bottom: 0; }
    .table thead th {
        background-color: #f3f4f6;
        border: none;
        font-weight: 600;
    }
    .table tbody td {
        vertical-align: middle;
        padding: 0.8rem 0.75rem;
        border-top: 1px solid #f0f0f0;
    }
    .btn-sm {
        font-size: 0.8rem;
        padding: 0.35rem 0.6rem;
        border-radius: 6px;
        font-weight: 500;
    }
    .btn-primary {
        background: linear-gradient(to right, #1e90ff, #007bff);
        border: none;
    }
    .btn-outline-info {
        border: 1px solid #0dcaf0;
        color: #0dcaf0;
    }
    .btn-outline-info:hover {
        background-color: #0dcaf0;
        color: white;
    }
    .badge {
        font-size: 0.75rem;
        padding: 0.4em 0.6em;
        border-radius: 0.5rem;
        text-transform: capitalize;
    }
    @media (max-width: 767px) {
        .table thead { display: none; }
        .table tbody td {
            display: block;
            text-align: right;
            padding-left: 50%;
            position: relative;
        }
        .table tbody td::before {
            content: attr(data-label);
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-weight: 600;
            text-align: left;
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
                <?php if ($employee['photo_path'] && file_exists(PHOTO_DIR . basename($employee['photo_path']))): ?>
                    <img src="/uploads/photos/<?php echo htmlspecialchars(basename($employee['photo_path'])); ?>" 
                         class="img-thumbnail mb-3" style="width: 150px; height: 150px;">
                <?php else: ?>
                    <div class="alert alert-warning">Employee photo missing.</div>
                <?php endif; ?>

                <h4><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h4>
                <p class="text-muted"><?php echo ucwords(str_replace('_', ' ', $employee['position'])); ?></p>

                <div class="mb-3">
                    <?php
                    $qrContent = "Employee ID: {$employee['id']}\nName: {$employee['first_name']} {$employee['last_name']}\nPosition: {$employee['position']}";
                    $qrFilename = "emp_{$employee['id']}.png";
                    $qrPath = QRCODE_DIR . $qrFilename;

                    if (!file_exists($qrPath)) {
                        QRcode::png($qrContent, $qrPath, QR_ECLEVEL_L, 6);
                    }

                    $qrUrl = BASE_PATH . '/uploads/qrcodes/' . $qrFilename;
                    ?>
                    <img src="<?= $qrUrl ?>" alt="Employee QR Code" style="width: 150px; height: 150px;" class="img-fluid">
                    <p>ID: EMP-<?php echo str_pad($employee['id'], 5, '0', STR_PAD_LEFT); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>Mission Requests</h5>
                <a href="mission/create.php" class="btn btn-sm btn-primary">New Mission</a>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Dates</th>
                            <th>Status</th>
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
                                <a href="mission/view.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($missions)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">No recent missions found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>

<?php
$page_content = ob_get_clean();
include '../includes/header.php';
?>
