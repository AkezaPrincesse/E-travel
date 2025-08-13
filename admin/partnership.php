<?php
error_reporting(E_ALL & ~E_DEPRECATED);
require_once '../config.php';
require_once '../includes/tcpdf/tcpdf.php';
ob_start();

if (!isLoggedIn() || !isSuperAdmin()) {
    header("Location: " . BASE_PATH . '/auth/login.php');
    exit();
}

$isAdmin = isSuperAdmin();
$db = getDB();

function generatePartnerId() {
    return 'PART' . date('Ymd') . strtoupper(substr(uniqid(), -6));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_contract') {
        $businessName = trim($_POST['business_name'] ?? '');
        $ownerName = trim($_POST['owner_name'] ?? '');
        $ownerEmail = trim($_POST['owner_email'] ?? '');
        $ownerPhone = trim($_POST['owner_phone'] ?? '');
        $businessAddress = trim($_POST['business_address'] ?? '');
        $startDate = trim($_POST['start_date'] ?? '');
        $duration = trim($_POST['duration'] ?? '');
        $adCount = (int)($_POST['ad_count'] ?? 0);
        $approvalSignatureData = $_POST['approval_signature_data'] ?? '';
        
        $error = '';
        if (empty($businessName)) $error = 'Business name is required';
        elseif (empty($ownerName)) $error = 'Owner name is required';
        elseif (!filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) $error = 'Valid email is required';
        elseif (empty($startDate)) $error = 'Start date is required';
        elseif ($adCount <= 0) $error = 'Ad count must be at least 1';
        elseif (empty($approvalSignatureData)) $error = 'Approval signature is required';

        if (empty($error)) {
    $endDate = date('Y-m-d', strtotime($startDate . ' + ' . $duration));
    $partnerId = generatePartnerId();
    $percentage = 2.00;
    $purpose = 'Advertising';
    $createdAt = date('Y-m-d H:i:s');
    
    $stmt = $db->prepare("INSERT INTO contracts (
        partner_id, 
        business_name, 
        owner_name, 
        owner_email, 
        owner_phone, 
        business_address, 
        start_date, 
        end_date, 
        duration, 
        ad_count, 
        percentage, 
        purpose, 
        status,
        created_at,
        created_by
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?)");
    
    $stmt->bind_param(
        "sssssssssidsds", 
        $partnerId, 
        $businessName, 
        $ownerName, 
        $ownerEmail, 
        $ownerPhone, 
        $businessAddress, 
        $startDate, 
        $endDate, 
        $duration, 
        $adCount, 
        $percentage, 
        $purpose,
        $createdAt,
        $_SESSION['user_id']
    );
    
    if ($stmt->execute()) {
        $success = "Contract created successfully";
        if (isset($_POST['generate_contract'])) {
            $contractId = $stmt->insert_id;
            generateContractPDF($contractId, $approvalSignatureData);
            exit();
        }
    } else {
        $error = "Error saving contract: " . $stmt->error;
    }
    $stmt->close();
}
    } elseif ($action === 'delete_contract' && $isAdmin) {
        $contractId = (int)($_POST['contract_id'] ?? 0);
        if ($contractId > 0) {
            $stmt = $db->prepare("DELETE FROM contracts WHERE id = ?");
            $stmt->bind_param("i", $contractId);
            if ($stmt->execute()) $success = "Contract deleted successfully";
            else $error = "Error deleting contract";
            $stmt->close();
        }
    }
}

function generateContractPDF($contractId, $approvalSignatureData = null) {
    $db = getDB();
    $stmt = $db->prepare("SELECT pc.*, CONCAT(e.first_name, ' ', e.last_name) as admin_name, e.position as admin_position FROM contracts pc LEFT JOIN users u ON pc.created_by = u.id LEFT JOIN employees e ON u.id = e.user_id WHERE pc.id = ?");
    $stmt->bind_param("i", $contractId);
    $stmt->execute();
    $result = $stmt->get_result();
    $contract = $result->fetch_assoc();
    $stmt->close();

    if (!$contract) die("Contract not found");

    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetCreator('Partnership System');
    $pdf->SetAuthor('Partnership System');
    $pdf->SetTitle('Advertising Partnership Contract - ' . $contract['business_name']);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();

    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'ADVERTISING PARTNERSHIP CONTRACT', 0, 1, 'C');
    $pdf->Ln(10);

    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(0, 8, 'Partner ID: ' . $contract['partner_id'], 0, 1);
    $pdf->Cell(0, 8, 'This Agreement is made and entered into on ' . date('F j, Y', strtotime($contract['start_date'])), 0, 1);
    $pdf->Ln(5);

    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, 'Business Partner:', 0, 1);
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(0, 8, 'Name: ' . $contract['owner_name'], 0, 1);
    $pdf->Cell(0, 8, 'Business: ' . $contract['business_name'], 0, 1);
    $pdf->Cell(0, 8, 'Address: ' . $contract['business_address'], 0, 1);
    $pdf->Cell(0, 8, 'Email: ' . $contract['owner_email'], 0, 1);
    $pdf->Cell(0, 8, 'Phone: ' . $contract['owner_phone'], 0, 1);
    $pdf->Ln(10);

 $pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, 'TERMS AND CONDITIONS', 0, 1, 'L');
$pdf->Ln(5);

$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, '1. Purpose', 0, 1);
$pdf->SetFont('helvetica', '', 12);
$pdf->MultiCell(0, 8, 'The purpose of this agreement is for Advertising.', 0, 1);
$pdf->Ln(3); 

$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, '2. Duration', 0, 1);
$pdf->SetFont('helvetica', '', 12);
$pdf->MultiCell(0, 8, 'This agreement shall be valid from September 26, 2001 to December 26, 2001.', 0, 1);
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, '3. Advertising Terms', 0, 1);
$pdf->SetFont('helvetica', '', 12);
$pdf->MultiCell(0, 8, 'The business agrees to run 95 advertisements through our platform.', 0, 1);
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, '4. Revenue Sharing', 0, 1);
$pdf->SetFont('helvetica', '', 12);
$pdf->MultiCell(0, 8, 'For each advertisement:', 0, 1);

$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(10, 8, '', 0, 0); 
$pdf->Cell(5, 8, '-', 0, 0);
$pdf->MultiCell(0, 8, 'Platform will receive 2.00% of ad revenue including 15% taxes', 0, 1);

$pdf->Cell(10, 8, '', 0, 0);
$pdf->Cell(5, 8, '-', 0, 0);
$pdf->MultiCell(0, 8, 'Agent will receive 1500 RWF including tax per ad', 0, 1);

$pdf->Cell(10, 8, '', 0, 0);
$pdf->Cell(5, 8, '-', 0, 0);
$pdf->MultiCell(0, 8, 'Business owner will receive 0% when posting ads themselves', 0, 1);
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, '5. Payment', 0, 1);
$pdf->SetFont('helvetica', '', 12);
$pdf->MultiCell(0, 8, 'Payments will be processed within 30 days after the end of each calendar month.', 0, 1);
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, '6. Termination', 0, 1);
$pdf->SetFont('helvetica', '', 12);
$pdf->MultiCell(0, 8, 'Either party may terminate this agreement with 30 days written notice.', 0, 1);
$pdf->Ln(10); 
    
    $pdf->Ln(15);
    $pdf->Cell(0, 8, 'Approval Signature:', 0, 1);
    $pdf->Ln(10);
    
    if (!empty($approvalSignatureData)) {
        try {
            if (strpos($approvalSignatureData, 'data:image/jpeg;base64,') === 0) {
                $base64 = str_replace('data:image/jpeg;base64,', '', $approvalSignatureData);
                $base64 = str_replace(' ', '+', $base64);
                $imageData = base64_decode($base64);
                
                if ($imageData === false) {
                    throw new Exception('Failed to decode base64 image data');
                }
                
                $tempFile = tempnam(sys_get_temp_dir(), 'sig') . '.jpg';
                file_put_contents($tempFile, $imageData);
                
                if (getimagesize($tempFile) === false) {
                    throw new Exception('Invalid image data');
                }
                
                $pdf->Image($tempFile, 30, $pdf->GetY(), 60, 20, 'JPG', '', '', false, 300, '', false, false, 0, false, false, false);
                
                if (file_exists($tempFile)) {
                    unlink($tempFile);
                }
            } else {
                throw new Exception('Invalid signature data format');
            }
        } catch (Exception $e) {
            error_log('Signature image error: ' . $e->getMessage());
            $pdf->Cell(0, 8, 'Signature Image Error', 0, 1);
        }
    }
    
    $pdf->Ln(30);
    $pdf->Cell(0, 8, 'Name: ' . ($contract['admin_name'] ?? 'Platform Representative'), 0, 1);
    $pdf->Cell(0, 8, 'Date: ' . date('m/d/Y', strtotime($contract['created_at'])), 0, 1);

    $filename = 'ad_contract_' . $contract['partner_id'] . '.pdf';
    $pdf->Output($filename, 'D');
    exit();
}

$query = "SELECT pc.*, CONCAT(e.first_name, ' ', e.last_name) as creator_name FROM contracts pc LEFT JOIN users u ON pc.created_by = u.id LEFT JOIN employees e ON u.id = e.user_id ORDER BY pc.start_date DESC";
$contracts = $db->query($query)->fetch_all(MYSQLI_ASSOC);

if (isset($_GET['generate']) && is_numeric($_GET['generate'])) {
    generateContractPDF((int)$_GET['generate']);
    exit();
}

$pageTitle = "Partnership Contracts Management";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #450468;
            --header-bg: #ffffff;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .card-header {
            background-color: var(--header-bg) !important;
            color: #333 !important;
            border-bottom: 2px solid #eee;
        }
        
        .btn-add-partner {
        background-color: var(--primary-color) !important;
        border-color: var(--primary-color) !important;
        color: white !important;
    }
    
    .btn-add-partner:hover {
        background-color: #450468 !important;
        border-color: #450468 !important;
    }
        
        .modal-header {
            background-color: var(--primary-color) !important;
            color: white !important;
        }
        
        .btn-generate {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-generate:hover {
            background-color: #450468;
            border-color: #450468;
        }
        
        .btn-icon {
    width: 16px;  
    height: 16px;
    vertical-align: middle;
    filter: brightness(0) invert(1); 
}
        
        .table th {
            background-color: #f1f1f1;
            font-weight: 600;
        }
        
        .badge {
            font-weight: 500;
            padding: 5px 10px;
        }
        
        
        .icon-download:before {
            content: "\f019"; 
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
        }
        
        .icon-trash:before {
            content: "\f1f8"; 
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
        }
        
        .icon-plus:before {
            content: "\f067"; 
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
        }
        
        .icon-pdf:before {
            content: "\f1c1"; 
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
        }
        .signature-container {
            position: relative;
            width: 100%;
            height: 200px;
            border: 1px solid #ddd;
            background: white;
            margin-bottom: 15px;
        }
        .signature-pad {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            touch-action: none;
        }
        .signature-actions {
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Partnership Contracts Management</h4>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                <div class="mb-4">
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addContractModal">
                        <i class="bi bi-plus-circle"></i> Add New Partner
                    </button>
                </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Partner ID</th>
                                <th>Business Name</th>
                                <th>Owner Name</th>
                                <th>Contact</th>
                                <th>Duration</th>
                                <th>Ads</th>
                                <th>Percentage</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($contracts as $contract): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($contract['partner_id']); ?></td>
                                <td><?php echo htmlspecialchars($contract['business_name']); ?></td>
                                <td><?php echo htmlspecialchars($contract['owner_name']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($contract['owner_phone']); ?>
                                    <br><?php echo htmlspecialchars($contract['owner_email']); ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($contract['start_date'])); ?>
                                    <br>to <?php echo date('M j, Y', strtotime($contract['end_date'])); ?>
                                </td>
                                <td><?php echo $contract['ad_count']; ?></td>
                                <td><?php echo $contract['percentage']; ?>%</td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $contract['status'] === 'active' ? 'success' : 
                                             ($contract['status'] === 'terminated' ? 'danger' : 'secondary'); 
                                    ?>">
                                        <?php echo ucfirst($contract['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="javascript:void(0)" onclick="generateContract(<?php echo $contract['id']; ?>)" 
                                       class="btn btn-sm btn-primary" title="Download Contract">
                                        <img src="../assets/icons/download.svg" alt="Download" class="btn-icon">
                                    </a>
                                    <?php if ($isAdmin): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="delete_contract">
                                        <input type="hidden" name="contract_id" value="<?php echo $contract['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger ms-1" 
        onclick="return confirm('Are you sure you want to delete this contract?')" 
        title="Delete Contract">
    <img src="../assets/icons/delete.svg" alt="Delete" class="btn-icon">
</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addContractModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="contractForm">
                    <input type="hidden" name="action" value="add_contract">
                    <input type="hidden" name="approval_signature_data" id="approvalSignatureData">
                    
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Add New Partner Contract</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Business Name</label>
                                    <input type="text" name="business_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Owner Name</label>
                                    <input type="text" name="owner_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Owner Email</label>
                                    <input type="email" name="owner_email" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Owner Phone</label>
                                    <input type="tel" name="owner_phone" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Business Address</label>
                                    <textarea name="business_address" class="form-control" rows="2" required></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Start Date</label>
                                    <input type="date" name="start_date" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Contract Duration</label>
                                    <select name="duration" class="form-select" required>
                                        <option value="1 month">1 Month</option>
                                        <option value="3 months">3 Months</option>
                                        <option value="6 months">6 Months</option>
                                        <option value="1 year">1 Year</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Number of Ads</label>
                                    <input type="number" name="ad_count" class="form-control" min="1" value="1" required>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Approval Signature</label>
                                    <div id="signaturePad" class="signature-container">
                                    </div>
                                    <div class="signature-actions">
                                        <button type="button" id="clearSignature" class="btn btn-sm btn-outline-secondary">
                                            Clear Signature
                                        </button>
                                        <small class="text-muted ms-2">Sign in the box above</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="generate_contract" class="btn btn-success">
                            <i class="bi bi-file-earmark-pdf"></i> Save & Generate Contract
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.createElement('canvas');
    const signaturePad = document.getElementById('signaturePad');
    signaturePad.appendChild(canvas);
    
    function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = signaturePad.offsetWidth * ratio;
        canvas.height = signaturePad.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        canvas.style.width = signaturePad.offsetWidth + 'px';
        canvas.style.height = signaturePad.offsetHeight + 'px';
        signaturePadObj.clear(); 
    }

    const signaturePadObj = new SignaturePad(canvas, {
        backgroundColor: 'rgb(255, 255, 255)',
        penColor: 'rgb(0, 0, 0)',
        minWidth: 1,
        maxWidth: 3,
        throttle: 16
    });

    resizeCanvas();

    window.addEventListener('resize', resizeCanvas);

    document.getElementById('contractForm').addEventListener('submit', function(e) {
        if (signaturePadObj.isEmpty()) {
            e.preventDefault();
            alert('Please provide your approval signature');
            return;
        }
        document.getElementById('approvalSignatureData').value = signaturePadObj.toDataURL('image/jpeg');
    });

    document.getElementById('clearSignature').addEventListener('click', function() {
        signaturePadObj.clear();
    });

    function preventScrolling(e) {
        if (e.touches.length === 1) {
            e.preventDefault();
        }
    }

    canvas.addEventListener('touchstart', preventScrolling, { passive: false });
    canvas.addEventListener('touchmove', preventScrolling, { passive: false });

    canvas.style.cursor = 'crosshair';
    
    document.getElementById('addContractModal').addEventListener('shown.bs.modal', function() {
        resizeCanvas();
    });
});
    </script>
</body>
</html>
<?php
$page_content = ob_get_clean();
include '../includes/header.php';
?>