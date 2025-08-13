<?php
error_reporting(E_ALL & ~E_DEPRECATED);
require_once '../../config.php';
require_once '../../includes/tcpdf/tcpdf.php';

ob_start();

$db = getDB();
if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

if (!isLoggedIn() || !isSuperAdmin()) {
    header("Location: " . BASE_PATH . '/auth/login.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];
$user_query = "SELECT email, first_name, last_name, role 
               FROM users 
               WHERE id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param("i", $current_user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$authorized_by = $user_result->fetch_assoc();
if (!$authorized_by) {
    die("Error: Could not fetch authorized user details.");
}
$user_stmt->close();

$transport_types = [
    'Private' => 'Private Vehicle',
    'Public' => 'Public Transport',
    'Company' => 'Company Vehicle',
    'Air' => 'Air Travel',
    'Other' => 'Other'
];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: list.php");
    exit();
}

$id = (int)$_GET['id'];

$query = "SELECT m.*, e.first_name, e.last_name, e.position
          FROM missions m
          JOIN employees e ON m.employee_id = e.id
          WHERE m.id = ?";

$stmt = $db->prepare($query);
if (!$stmt) {
    die("Error preparing query: " . $db->error);
}

if (!$stmt->bind_param("i", $id)) {
    die("Error binding parameters: " . $stmt->error);
}

if (!$stmt->execute()) {
    die("Error executing query: " . $stmt->error);
}

$result = $stmt->get_result();
if (!$result) {
    die("Error getting result: " . $stmt->error);
}

$mission = $result->fetch_assoc();
$stmt->close();

if (!$mission) {
    header("Location: list.php");
    exit();
}

$mission['reason'] = $mission['reason'] ?? '';
$mission['transport_type'] = $mission['transport_type'] ?? 'Private';
$mission['issued_at'] = $mission['issued_at'] ?? 'Nyamabuye';
$mission['budget'] = $mission['budget'] ?? null;
$mission['superadmin_signature_path'] = $mission['superadmin_signature_path'] ?? null;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'];
    $budget = !empty($_POST['budget']) ? (float)$_POST['budget'] : null;
    $reason = $_POST['reason'] ?? '';
    $transport_type = $_POST['transport_type'] ?? 'Private';
    $issued_at = $_POST['issued_at'] ?? 'Nyamabuye';
    $signaturePath = $mission['superadmin_signature_path'];

    if (!empty($_POST['signatureData'])) {
        $signatureData = $_POST['signatureData'];

        if (!file_exists(SIGNATURE_DIR) && !mkdir(SIGNATURE_DIR, 0777, true)) {
            $error = "Failed to create signature directory";
        } elseif (strpos($signatureData, 'data:image/jpeg;base64,') === 0) {
            $imageData = base64_decode(str_replace('data:image/jpeg;base64,', '', $signatureData));
            
            if ($imageData !== false) {
                $filename = 'sig_' . uniqid() . '.jpg';
                $signaturePath = SIGNATURE_DIR . $filename;

                if (file_put_contents($signaturePath, $imageData) === false) {
                    $error = "Failed to save signature file";
                    $signaturePath = $mission['superadmin_signature_path'];
                } elseif (!empty($mission['superadmin_signature_path']) && 
                         file_exists($mission['superadmin_signature_path'])) {
                    unlink($mission['superadmin_signature_path']);
                }
            } else {
                $error = "Failed to decode signature data";
            }
        } else {
            $error = "Invalid signature format - must be JPEG";
        }
    }

    if (empty($error)) {
        $updateQuery = "UPDATE missions SET 
                        status = ?, 
                        budget = ?, 
                        superadmin_signature_path = ?, 
                        reason = ?, 
                        transport_type = ?, 
                        issued_at = ? 
                        WHERE id = ?";
        
        $stmt = $db->prepare($updateQuery);
        if (!$stmt) {
            $error = "Error preparing update query: " . $db->error;
        } else {
            if (!$stmt->bind_param("sdssssi", 
                $status, 
                $budget, 
                $signaturePath, 
                $reason, 
                $transport_type, 
                $issued_at, 
                $id)) {
                $error = "Error binding parameters: " . $stmt->error;
            } elseif (!$stmt->execute()) {
                $error = "Error executing update: " . $stmt->error;
            } else {
                $success = "Mission updated successfully";
                
                $stmt = $db->prepare($query);
                if ($stmt && $stmt->bind_param("i", $id) && $stmt->execute()) {
                    $mission = $stmt->get_result()->fetch_assoc();
                    $mission['reason'] = $mission['reason'] ?? '';
                    $mission['transport_type'] = $mission['transport_type'] ?? 'Private';
                    $mission['issued_at'] = $mission['issued_at'] ?? 'Nyamabuye';
                    $mission['budget'] = $mission['budget'] ?? null;
                    $mission['superadmin_signature_path'] = $mission['superadmin_signature_path'] ?? null;
                }
                $stmt->close();
            
                if (isset($_POST['generate_pdf']) && empty($error)) {
                  
                    ob_end_clean();
                    generateMissionPDF($mission, $authorized_by);
                    exit(); 
                }
            }
            if (isset($stmt)) $stmt->close();
        }
    }
}

function generateMissionPDF($mission, $authorized_by) {
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    $pdf->SetCreator('Muhanga District');
    $pdf->SetAuthor('Nyamabuye Sector');
    $pdf->SetTitle('Mission Authorization - ' . $mission['title']);
    
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 15);
    
    $pdf->AddPage();

    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 6, 'Republic of Rwanda', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(0, 6, 'Southern Province', 0, 1, 'C');
    $pdf->Cell(0, 6, 'Muhanga District', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'IN COUNTRY MISSION AUTHORIZATION', 0, 1, 'C');
    $pdf->Ln(5);

    $pdf->SetFont('helvetica', '', 12);
    
    $pdf->Cell(0, 8, '1. Issued to Mr/Mrs/Ms: ' . $mission['first_name'] . ' ' . $mission['last_name'], 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $pdf->Cell(0, 8, '2. Position: ' . $mission['position'], 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $pdf->Cell(0, 8, '3. Title: ' . $mission['title'], 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $pdf->MultiCell(0, 8, '4. Reason for mission: ' . $mission['reason'], 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $departureDate = date('M j, Y', strtotime($mission['start_date']));
    $pdf->Cell(0, 8, '5. Date of departure: ' . $departureDate, 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $returnDate = date('M j, Y', strtotime($mission['end_date']));
    $pdf->Cell(0, 8, '6. Returning date: ' . $returnDate, 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $start = new DateTime($mission['start_date']);
    $end = new DateTime($mission['end_date']);
    $duration = $start->diff($end)->days + 1;
    $pdf->Cell(0, 8, '7. Mission duration: ' . $duration . ' day' . ($duration > 1 ? 's' : ''), 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $pdf->Cell(0, 8, '8. Means of transport: ' . $mission['transport_type'], 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $pdf->Cell(0, 8, '11. Total amount: ' . ($mission['budget'] ? number_format($mission['budget'], 2) . ' $' : '____________ $'), 0, 1);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(5);
    
    $issuedAt = $mission['issued_at'];
    if (strpos($issuedAt, date('M d, Y')) === false) {
        $issuedAt .= ', ' . date('M d, Y');
    }
    $pdf->Cell(0, 8, 'Issued at ' . $issuedAt, 0, 1);
    $pdf->Ln(10);
    $pdf->Cell(0, 8, 'Authorized by:', 0, 1);
    $pdf->Ln(10);
    $pdf->Cell(0, 8, $authorized_by['first_name'] . ' ' . $authorized_by['last_name'], 0, 1);
    $pdf->Cell(0, 8, $authorized_by['role'], 0, 1);
    $pdf->Ln(15);
    
    if (!empty($mission['superadmin_signature_path']) && file_exists($mission['superadmin_signature_path'])) {
        $pdf->Image($mission['superadmin_signature_path'], 40, $pdf->GetY() + 10, 60, 20, 'JPG');
    }

    $filename = 'mission_authorization_' . $mission['id'] . '.pdf';
    $pdf->Output($filename, 'D');
    exit();
}

if (!isset($_POST['generate_pdf'])) {
    ob_end_flush();
}
?>

<?php 
$pageTitle = "Review Mission: " . htmlspecialchars($mission['title']);
?>

<div class="container py-4">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Mission Request Review</h4>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-bordered table-striped">
                        <tr>
                            <th width="30%">Employee</th>
                            <td><?php echo htmlspecialchars($mission['first_name'] . ' ' . $mission['last_name']); ?></td>
                        </tr>
                        <tr>
                            <th>Position</th>
                            <td><?php echo ucwords(str_replace('_', ' ', $mission['position'])); ?></td>
                        </tr>
                        <tr>
                            <th>Mission Title</th>
                            <td><?php echo htmlspecialchars($mission['title']); ?></td>
                        </tr>
                        <tr>
                            <th>Reason for Mission</th>
                            <td><?php echo nl2br(htmlspecialchars($mission['reason'] ?? 'N/A')); ?></td>
                        </tr>
                        <tr>
                            <th>Dates</th>
                            <td>
                                <?php echo date('M d, Y', strtotime($mission['start_date'])); ?> - 
                                <?php echo date('M d, Y', strtotime($mission['end_date'])); ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Transport Type</th>
                            <td><?php echo htmlspecialchars($mission['transport_type'] ?? 'Private'); ?></td>
                        </tr>
                        <tr>
                            <th>Status</th>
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
                        </tr>
                        <tr>
                            <th>Budget</th>
                            <td><?php echo $mission['budget'] ? '$' . number_format($mission['budget'], 2) : 'N/A'; ?></td>
                        </tr>
                    </table>
                </div>
                
            </div>
            
            <div class="mt-4">
                <h5 class="border-bottom pb-2">Mission Description</h5>
                <div class="p-3 bg-light rounded">
                    <?php echo nl2br(htmlspecialchars($mission['description'])); ?>
                </div>
            </div>
            
            <form method="POST" id="approvalForm" class="mt-4" enctype="multipart/form-data">
                <input type="hidden" name="signatureData" id="signatureData">
                
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="pending" <?= $mission['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= $mission['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= $mission['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Budget (if approved)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" name="budget" class="form-control" step="0.01" 
                                       value="<?= htmlspecialchars($mission['budget'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Transport Type</label>
                            <select name="transport_type" class="form-select" required>
                                <?php foreach ($transport_types as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($mission['transport_type'] ?? 'Private') === $value ? 'selected' : '' ?>>
                                        <?= $label ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Issued At</label>
                            <input type="text" name="issued_at" class="form-control" 
                                   value="<?= htmlspecialchars($mission['issued_at'] ?? 'Nyamabuye, ' . date('M d, Y')) ?>" required>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Reason for Mission</label>
                            <textarea name="reason" class="form-control" rows="3"><?= htmlspecialchars($mission['reason'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Approval Signature</label>
                            <div id="signaturePad" style="border: 1px solid #ddd; height: 200px; background: white; cursor: crosshair;"></div>
                            <div class="mt-2">
                                <button type="button" id="clearSignature" class="btn btn-sm btn-outline-secondary">
                                    Clear Signature
                                </button>
                                <small class="text-muted ms-2">Sign in the box above</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between mt-4">
                    <a href="list.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to List
                    </a>
                    <div>
                        <button type="submit" name="update_only" class="btn btn-primary me-2">
                            <i class="bi bi-check-circle"></i> Update Mission
                        </button>
                        <button type="submit" name="generate_pdf" class="btn btn-success">
                            <i class="bi bi-file-earmark-pdf"></i> Update & Download PDF
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.createElement('canvas');
    const signaturePad = document.getElementById('signaturePad');
    canvas.width = signaturePad.offsetWidth;
    canvas.height = 200;
    signaturePad.appendChild(canvas);
    
    const signaturePadObj = new SignaturePad(canvas, {
        backgroundColor: 'rgb(255, 255, 255)',
        penColor: 'rgb(0, 0, 0)',
        minWidth: 1,
        maxWidth: 3,
        throttle: 16
    });
    

    document.getElementById('approvalForm').addEventListener('submit', function(e) {
        if (!signaturePadObj.isEmpty()) {

            document.getElementById('signatureData').value = signaturePadObj.toDataURL('image/jpeg', 0.95);
        }
    });
  
    document.getElementById('clearSignature').addEventListener('click', function() {
        signaturePadObj.clear();
    });
    
   
    function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        signaturePadObj.clear(); 
    }
    
    window.addEventListener('resize', resizeCanvas);
    resizeCanvas(); 
});
</script>

<?php
$page_content = ob_get_clean();
include '../../includes/header.php';
?>