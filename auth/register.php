<?php
require_once '../config.php';
require_once __DIR__ . '/../includes/phpqrcode/qrlib.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isLoggedIn()) {
    redirect(isSuperAdmin() ? '/admin/dashboard.php' : '/employee/dashboard.php');
}


$db = getDB();

$error = '';
$success = '';


function uploadFile($file, $targetDir) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
    $maxSize = 5 * 1024 * 1024;

    $fileType = mime_content_type($file['tmp_name']);
    if (!in_array($fileType, $allowedTypes)) {
        return null;
    }

    if ($file['size'] > $maxSize) {
        return null;
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $targetPath = rtrim($targetDir, '/') . '/' . $filename;

    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $filename;
    }
    return null;
}


function generateQRCode(array $employeeData, string $targetDir): string {
    $qrContent = "EMPLOYEE RECORD\n";
    $qrContent .= "----------------\n";
    $qrContent .= "Name: {$employeeData['first_name']} {$employeeData['last_name']}\n";
    $qrContent .= "Position: {$employeeData['position']}\n";
    $qrContent .= "Email: {$employeeData['email']}\n";
    $qrContent .= "Phone: {$employeeData['telephone']}\n";
    $qrContent .= "Nationality: {$employeeData['nationality']}\n";
    
    if ($employeeData['residence_type'] === 'rwandan') {
        $qrContent .= "Address: {$employeeData['village']}, {$employeeData['cell']}\n";
        $qrContent .= "{$employeeData['sector']}, {$employeeData['district']}\n";
        $qrContent .= "{$employeeData['province']}, Rwanda";
    } else {
        $qrContent .= "Address: {$employeeData['city']}, {$employeeData['country']}";
    }

    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $filename = 'employee_qr_' . uniqid() . '.png';
    $targetPath = rtrim($targetDir, '/') . '/' . $filename;

    try {
        QRcode::png($qrContent, $targetPath, QR_ECLEVEL_L, 10, 2);
        return $filename;
    } catch (Exception $e) {
        error_log("QR Code generation error: " . $e->getMessage());
        return '';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_email'])) {
    $email = $db->real_escape_string($_POST['email']);
    $stmt = $db->prepare("SELECT id, email, first_name, last_name, telephone, position FROM employees WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $employee = $result->fetch_assoc();
    $stmt->close();
    
    if ($employee) {
        $_SESSION['verified_email'] = $email;
        $_SESSION['employee_data'] = $employee;
        $success = "Email verified. Please complete the registration form.";
    } else {
        $error = "This email is not registered in our system. You must be added by admin first.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['verify_email'])) {
    if (!isset($_SESSION['verified_email']) || !isset($_SESSION['employee_data'])) {
        $error = "Please verify your email first";
    } else {
        $email = $_SESSION['verified_email'];
        $employeeData = $_SESSION['employee_data'];
        $position = $employeeData['position'];
        
        $required = ['password', 'confirm_password', 'nationality', 'residence_type'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $error = ucfirst(str_replace('_', ' ', $field)) . " is required";
                break;
            }
        }

        if (empty($error)) {
            if ($_POST['password'] !== $_POST['confirm_password']) {
                $error = "Passwords do not match";
            } elseif (strlen($_POST['password']) < 8) {
                $error = "Password must be at least 8 characters";
            } else {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $nationality = $db->real_escape_string($_POST['nationality']);
                
                $residenceType = $db->real_escape_string($_POST['residence_type']);
                $employeeId = $employeeData['id'];

                if ($residenceType === 'rwandan') {
                    $addressFields = ['province', 'district', 'sector', 'cell', 'village'];
                    foreach ($addressFields as $field) {
                        if (empty($_POST[$field])) {
                            $error = ucfirst($field) . " is required for Rwandan residence";
                            break;
                        }
                    }
                    
                    if (empty($error)) {
                        $province = $db->real_escape_string($_POST['province']);
                        $district = $db->real_escape_string($_POST['district']);
                        $sector = $db->real_escape_string($_POST['sector']);
                        $cell = $db->real_escape_string($_POST['cell']);
                        $village = $db->real_escape_string($_POST['village']);
                        $country = $city = null;
                    }
                } else {
                    if (empty($_POST['country']) || empty($_POST['city'])) {
                        $error = "Country and City are required for abroad residence";
                    } else {
                        $country = $db->real_escape_string($_POST['country']);
                        $city = $db->real_escape_string($_POST['city']);
                        $province = $district = $sector = $cell = $village = null;
                    }
                }

                if (empty($error)) {
                    $photoPath = uploadFile($_FILES['photo'], PHOTO_DIR);
                    if (!$photoPath) {
                        $error = "Please upload a valid photo (JPEG, PNG, GIF) under 5MB";
                    } else {
                        $qrData = [
                            'first_name' => $employeeData['first_name'],
                            'last_name' => $employeeData['last_name'],
                            'position' => $position,
                            'email' => $email,
                            'telephone' => $employeeData['telephone'],
                            'nationality' => $nationality,
                            'residence_type' => $residenceType,
                            'province' => $province ?? null,
                            'district' => $district ?? null,
                            'sector' => $sector ?? null,
                            'cell' => $cell ?? null,
                            'village' => $village ?? null,
                            'country' => $country ?? null,
                            'city' => $city ?? null
                        ];
                        
                        $qrCodePath = generateQRCode($qrData, QRCODE_DIR);

                        if ($residenceType === 'rwandan') {
                            $criminalRecordPath = uploadFile($_FILES['criminal_record'], DOCUMENT_DIR);
                            $idDocumentPath = uploadFile($_FILES['id_document'], DOCUMENT_DIR);
                            if (!$criminalRecordPath || !$idDocumentPath) {
                                $error = "Please upload valid Criminal Record and ID documents";
                            }
                            $passportPath = $visaPath = null;
                        } else {
                            $passportPath = uploadFile($_FILES['passport'], DOCUMENT_DIR);
                            $visaPath = uploadFile($_FILES['visa'], DOCUMENT_DIR);
                            if (!$passportPath || !$visaPath) {
                                $error = "Please upload valid Passport and Visa documents";
                            }
                            $criminalRecordPath = $idDocumentPath = null;
                        }
                        
                        $academicDocPath = uploadFile($_FILES['academic_doc'], DOCUMENT_DIR);
                        $letterPath = uploadFile($_FILES['letter'], DOCUMENT_DIR);
                        if (!$academicDocPath || !$letterPath) {
                            $error = "Please upload valid Academic Document and Letter";
                        }

                        if (empty($error)) {
                            $db->begin_transaction();
                            try {
                                $stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
                                $stmt->bind_param('ss', $password, $email);
                                $stmt->execute();
                                $stmt->close();

                                $query = "UPDATE employees SET 
                                          nationality = ?, position = ?, photo_path = ?, qr_code_path = ?, residence_type = ?,
                                          province = ?, district = ?, sector = ?, cell = ?, village = ?,
                                          country = ?, city = ?, criminal_record_path = ?, id_document_path = ?,
                                          academic_document_path = ?, letter_path = ?, passport_path = ?, visa_path = ?
                                          WHERE id = ?";

                                $stmt = $db->prepare($query);
                                $stmt->bind_param(
                                    "ssssssssssssssssssi",
                                    $nationality, $position, $photoPath, $qrCodePath, $residenceType,
                                    $province, $district, $sector, $cell, $village,
                                    $country, $city, $criminalRecordPath, $idDocumentPath,
                                    $academicDocPath, $letterPath, $passportPath, $visaPath,
                                    $employeeId
                                );

                                if ($stmt->execute()) {
                                    $db->commit();
                                    unset($_SESSION['verified_email']);
                                    unset($_SESSION['employee_data']);
                                    $_SESSION['success'] = "Registration complete. Please login.";
                                    redirect('/auth/login.php');
                                } else {
                                    throw new Exception("Error updating employee record: " . $stmt->error);
                                }
                                $stmt->close();
                            } catch (Exception $e) {
                                $db->rollback();
                                $error = $e->getMessage();
                            }
                        }
                    }
                }
            }
        }
    }
}


?>
<html>
    <head>
        <style>
            :root{
  --bg:#f6f8fb;
  --card:#ffffff;
  --muted:#6b7280;
  --primary:#2563eb;
  --danger:#ef4444;
  --success:#16a34a;
  --input-bg:#fbfdff;
  --border: #e6e9ef;
  --radius: 12px;
  --shadow: 0 6px 20px rgba(23,32,46,0.06);
  --max-width: 980px;
  --gap: 1rem;
  font-family: Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial;
  font-size: 15px;
  color: #111827;
}


body{
  background: linear-gradient(180deg,var(--bg),#ffffff 60%);
  margin:0;
  padding:36px 16px;
  -webkit-font-smoothing:antialiased;
  -moz-osx-font-smoothing:grayscale;
  display:flex;
  justify-content:center;
  align-items:flex-start;
  min-height:100vh;
}

.container{
  width:100%;
  max-width:var(--max-width);
  margin:0 auto;
}


.card{
  background:var(--card);
  border-radius:var(--radius);
  border:1px solid var(--border);
  box-shadow:var(--shadow);
  overflow:hidden;
  margin-bottom:1.1rem;
}

.card-header{
  padding:18px 20px;
  border-bottom:1px solid #f1f3f6;
  background:linear-gradient(90deg, rgba(255,255,255,0.7), rgba(255,255,255,0.3));
}

.card-header h3,
.card-header h5{
  margin:0;
  font-weight:600;
  letter-spacing: -0.2px;
  color: #0f172a;
}

.card-body{
  padding:20px;
}


.row{
  display:flex;
  gap:var(--gap);
  flex-wrap:wrap;
}

.col-md-6{
  flex:1 1 48%;
  min-width:260px;
}


.col-lg-10{ width:100%; }

.form-label{
  display:block;
  margin-bottom:6px;
  font-weight:600;
  color:#0b1220;
  font-size:0.95rem;
}

.form-label.required::after{
  content: " *";
  color:var(--danger);
  font-weight:700;
  margin-left:3px;
  font-size:0.95rem;
}

.form-control,
.form-select,
input[type="file"]{
  width:100%;
  padding:10px 12px;
  background:var(--input-bg);
  border:1px solid var(--border);
  border-radius:8px;
  font-size:0.95rem;
  outline:none;
  transition:box-shadow .12s, border-color .12s;
  box-sizing:border-box;
}

.form-control:focus,
.form-select:focus{
  border-color: rgba(37,99,235,0.9);
  box-shadow: 0 4px 18px rgba(37,99,235,0.12);
}


.text-muted{
  display:block;
  margin-top:6px;
  color:var(--muted);
  font-size:0.85rem;
}


.alert{
  padding:12px 14px;
  border-radius:8px;
  margin-bottom:16px;
  font-weight:600;
  display:flex;
  gap:10px;
  align-items:center;
}

.alert-danger{ background:#fff5f5; color:var(--danger); border:1px solid rgba(239,68,68,0.12); }
.alert-success{ background:#f0fdf4; color:var(--success); border:1px solid rgba(16,185,129,0.08); }


.btn{
  display:inline-block;
  padding:10px 14px;
  border-radius:10px;
  font-weight:700;
  text-align:center;
  cursor:pointer;
  border: none;
}

.btn-primary{
  background:linear-gradient(180deg,var(--primary), #1e40af);
  color:white;
  box-shadow: 0 6px 18px rgba(37,99,235,0.18);
}

.btn-primary:hover{ transform: translateY(-1px); }

.btn[disabled],
input[disabled]{
  opacity:0.6;
  cursor:not-allowed;
}


.mt-3 .btn.w-100{
  width:100%;
  padding:14px 16px;
  border-radius:10px;
  font-size:1rem;
}


.input-file-wrap{
  position:relative;
  display:flex;
  gap:8px;
  align-items:center;
}

.input-file-wrap input[type="file"]{
  padding:8px 10px;
}


.mb-3{ margin-bottom:12px; }
.mb-4{ margin-bottom:18px; }


@media (max-width:880px){
  .col-md-6{ flex:1 1 100%; }
  .card-header, .card-body{ padding:14px; }
  body{ padding:20px 12px; }
}


input[readonly]{
  background:#f7fafc;
  color:#374151;
}


.text-center{ text-align:center; }


.form-select:focus, input[type="file"]:focus { outline: 3px solid rgba(37,99,235,0.12); border-color: rgba(37,99,235,0.9); }

        </style>
    </head>
    <body>
        
   

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header">
                    <h3 class="text-center">Complete Your Registration</h3>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                    
                    <?php if (!isset($_SESSION['verified_email'])): ?>
             
                    <form method="POST" id="emailVerificationForm">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Email Verification</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label required">Email Address</label>
                                    <input type="email" name="email" class="form-control" required>
                                    <small class="text-muted">Enter the email address provided by your employer</small>
                                </div>
                                <button type="submit" name="verify_email" class="btn btn-primary">Verify Email</button>
                            </div>
                        </div>
                    </form>
                    <?php else: ?>
                  
                    <form method="POST" enctype="multipart/form-data" id="registrationForm">
                        <input type="hidden" name="email" value="<?= htmlspecialchars($_SESSION['verified_email']) ?>">
                        <input type="hidden" name="position" value="<?= htmlspecialchars($_SESSION['employee_data']['position']) ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h5>Account Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Verified Email</label>
                                            <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['verified_email']) ?>" readonly>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label required">Password</label>
                                            <input type="password" name="password" class="form-control" required minlength="8">
                                            <small class="text-muted">Minimum 8 characters</small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label required">Confirm Password</label>
                                            <input type="password" name="confirm_password" class="form-control" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h5>Professional Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Position</label>
                                            <input type="text" class="form-control" 
                                                   value="<?= htmlspecialchars(ucwords(str_replace('_', ' ', $_SESSION['employee_data']['position']))) ?>" 
                                                   readonly>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label required">Nationality</label>
                                            <input type="text" name="nationality" class="form-control" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label required">Photo</label>
                                            <input type="file" name="photo" class="form-control" accept="image/*" required>
                                            <small class="text-muted">Accepted formats: JPEG, PNG, GIF (Max 5MB)</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h5>Address Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label required">Residence Type</label>
                                            <select name="residence_type" class="form-select" id="residenceType" required>
                                                <option value="">Select Residence Type</option>
                                                <option value="rwandan">Rwandan</option>
                                                <option value="abroad">Abroad</option>
                                            </select>
                                        </div>
                                        
                                        <div id="rwandanAddress" style="display: none;">
                                            <div class="mb-3">
                                                <label class="form-label required">Province</label>
                                                <input type="text" name="province" class="form-control">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label required">District</label>
                                                <input type="text" name="district" class="form-control">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label required">Sector</label>
                                                <input type="text" name="sector" class="form-control">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label required">Cell</label>
                                                <input type="text" name="cell" class="form-control">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label required">Village</label>
                                                <input type="text" name="village" class="form-control">
                                            </div>
                                        </div>
                                        
                                        <div id="abroadAddress" style="display: none;">
                                            <div class="mb-3">
                                                <label class="form-label required">Country</label>
                                                <input type="text" name="country" class="form-control">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label required">City</label>
                                                <input type="text" name="city" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Required Documents</h5>
                            </div>
                            <div class="card-body">
                                <div id="rwandanDocuments" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label required">Criminal Record Certificate</label>
                                        <input type="file" name="criminal_record" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                        <small class="text-muted">PDF, JPG, or PNG (Max 5MB)</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label required">National ID/Passport</label>
                                        <input type="file" name="id_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                        <small class="text-muted">PDF, JPG, or PNG (Max 5MB)</small>
                                    </div>
                                </div>
                                
                                <div id="abroadDocuments" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label required">Valid Passport</label>
                                        <input type="file" name="passport" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                        <small class="text-muted">PDF, JPG, or PNG (Max 5MB)</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label required">Valid Visa</label>
                                        <input type="file" name="visa" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                        <small class="text-muted">PDF, JPG, or PNG (Max 5MB)</small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label required">Academic Document</label>
                                    <input type="file" name="academic_doc" class="form-control" required accept=".pdf,.jpg,.jpeg,.png">
                                    <small class="text-muted">PDF, JPG, or PNG (Max 5MB)</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label required">Letter of Application</label>
                                    <input type="file" name="letter" class="form-control" required accept=".pdf,.jpg,.jpeg,.png">
                                    <small class="text-muted">PDF, JPG, or PNG (Max 5MB)</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary w-100">Complete Registration</button>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

 </body>
</html>

<script>
document.getElementById('residenceType')?.addEventListener('change', function() {
    const isRwandan = this.value === 'rwandan';
    
    document.getElementById('rwandanAddress').style.display = isRwandan ? 'block' : 'none';
    document.getElementById('abroadAddress').style.display = isRwandan ? 'none' : 'block';
    
    document.getElementById('rwandanDocuments').style.display = isRwandan ? 'block' : 'none';
    document.getElementById('abroadDocuments').style.display = isRwandan ? 'none' : 'block';
    
    const rwandanFields = document.querySelectorAll('#rwandanAddress input, #rwandanDocuments input');
    const abroadFields = document.querySelectorAll('#abroadAddress input, #abroadDocuments input');
    
    if (isRwandan) {
        rwandanFields.forEach(field => field.required = true);
        abroadFields.forEach(field => field.required = false);
    } else {
        rwandanFields.forEach(field => field.required = false);
        abroadFields.forEach(field => field.required = true);
    }
});

document.getElementById('registrationForm')?.addEventListener('submit', function(e) {
    const password = document.querySelector('input[name="password"]');
    const confirmPassword = document.querySelector('input[name="confirm_password"]');
    
    if (password.value !== confirmPassword.value) {
        e.preventDefault();
        alert('Passwords do not match!');
        confirmPassword.focus();
    }
});
</script>

