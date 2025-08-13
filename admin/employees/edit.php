<?php
require_once '../../config.php';
ob_start();

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect('/auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('list.php');
}

$db = getDB();
$id = (int)$_GET['id'];

$positions = [
    'writer', 'chief_editor', 'sales_manager', 'graphic_designer', 
    'project_designer', 'customer_assistant', 'web_designer', 
    'senior_developer', 'chief_innovation_officer', 
    'media_communication_officer', 'agent_superagent', 
    'billing_officer', 'intern', 'supporter', 'frontend_dev', 'other'
];

$workingZones = [
    'Kigali', 'Northern Province', 'Southern Province', 'Eastern Province', 'Western Province',
    'International', 'Remote'
];

$employee = $db->query("SELECT e.*, s.amount as salary, s.working_zone 
                       FROM employees e 
                       LEFT JOIN salaries s ON e.id = s.employee_id 
                       WHERE e.id = $id")->fetch_assoc();

if (!$employee) {
    redirect('list.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $firstName = $_POST['first_name'];
    $lastName = $_POST['last_name'];
    $position = $_POST['position'];
    $telephone = $_POST['telephone'];
    $email = $_POST['email'];
    $nationality = $_POST['nationality'];
    $residenceType = $_POST['residence_type'];
    $salaryAmount = !empty($_POST['salary']) ? (float)$_POST['salary'] : null;
    $workingZone = $_POST['working_zone'];
    

    if ($residenceType === 'rwandan') {
        $province = $_POST['province'];
        $district = $_POST['district'];
        $sector = $_POST['sector'];
        $cell = $_POST['cell'];
        $village = $_POST['village'];
        $country = $city = null;
    } else {
        $country = $_POST['country'];
        $city = $_POST['city'];
        $province = $district = $sector = $cell = $village = null;
    }
    

    $photoPath = !empty($_FILES['photo']['name']) ? uploadFile($_FILES['photo'], PHOTO_DIR) : $employee['photo_path'];
    

    $db->begin_transaction();
    
    try {

        $query = "UPDATE employees SET 
            first_name = ?, last_name = ?, position = ?, telephone = ?, email = ?, 
            nationality = ?, photo_path = ?, residence_type = ?,
            province = ?, district = ?, sector = ?, cell = ?, village = ?, 
            country = ?, city = ?
            WHERE id = ?";
        
        $stmt = $db->prepare($query);
        if (!$stmt) {
            throw new Exception("Database error: " . $db->error);
        }
        
        $stmt->bind_param(
            "sssssssssssssssi",
            $firstName, $lastName, $position, $telephone, $email,
            $nationality, $photoPath, $residenceType,
            $province, $district, $sector, $cell, $village,
            $country, $city, $id
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Error updating employee: " . $stmt->error);
        }
        $stmt->close();
        
        if ($salaryAmount !== null) {
            if (isset($employee['salary'])) {
                $salaryQuery = "UPDATE salaries SET 
                    amount = ?, 
                    working_zone = ?,
                    updated_at = NOW() 
                    WHERE employee_id = ?";
            } else {
                $salaryQuery = "INSERT INTO salaries 
                    (employee_id, amount, working_zone, created_at, updated_at) 
                    VALUES (?, ?, ?, NOW(), NOW())";
            }
            
            $stmt = $db->prepare($salaryQuery);
            if (!$stmt) {
                throw new Exception("Database error: " . $db->error);
            }
            
            if (isset($employee['salary'])) {
                $stmt->bind_param("dsi", $salaryAmount, $workingZone, $id);
            } else {
                $stmt->bind_param("ids", $id, $salaryAmount, $workingZone);
            }
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating salary: " . $stmt->error);
            }
            $stmt->close();
        }
        
        $db->commit();
        $success = "Employee updated successfully";
        
        $employee = $db->query("SELECT e.*, s.amount as salary, s.working_zone 
                               FROM employees e 
                               LEFT JOIN salaries s ON e.id = s.employee_id 
                               WHERE e.id = $id")->fetch_assoc();
        
    } catch (Exception $e) {
        $db->rollback();
        $error = $e->getMessage();
    }
}
?>

<?php 
$pageTitle = "Edit Employee: " . htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']);
?>

<div class="card">
    <div class="card-header">
        <h4>Edit Employee</h4>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" class="form-control" 
                               value="<?php echo htmlspecialchars($employee['first_name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" class="form-control" 
                               value="<?php echo htmlspecialchars($employee['last_name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Position</label>
                        <select name="position" class="form-select" required>
                            <?php foreach ($positions as $pos): ?>
                                <option value="<?php echo $pos; ?>" 
                                    <?php echo $pos === $employee['position'] ? 'selected' : ''; ?>>
                                    <?php echo ucwords(str_replace('_', ' ', $pos)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Working Zone</label>
                        <select name="working_zone" class="form-select" required>
                            <?php foreach ($workingZones as $zone): ?>
                                <option value="<?php echo $zone; ?>" 
                                    <?php echo isset($employee['working_zone']) && $zone === $employee['working_zone'] ? 'selected' : ''; ?>>
                                    <?php echo $zone; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Telephone</label>
                        <input type="tel" name="telephone" class="form-control" 
                               value="<?php echo htmlspecialchars($employee['telephone']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($employee['email']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Nationality</label>
                        <input type="text" name="nationality" class="form-control" 
                               value="<?php echo htmlspecialchars($employee['nationality']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Salary ($)</label>
                        <input type="number" name="salary" class="form-control" step="0.01"
                               value="<?php echo isset($employee['salary']) ? htmlspecialchars($employee['salary']) : ''; ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Photo</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                        <?php if ($employee['photo_path']): ?>
                            <div class="mt-2">
                                <img src="<?php echo BASE_PATH; ?>/uploads/photos/<?php echo basename($employee['photo_path']); ?>" 
                                     class="img-thumbnail" style="max-height: 100px;">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Residence Type</label>
                        <select name="residence_type" class="form-select" id="residenceType" required>
                            <option value="rwandan" <?php echo $employee['residence_type'] === 'rwandan' ? 'selected' : ''; ?>>Rwandan</option>
                            <option value="abroad" <?php echo $employee['residence_type'] === 'abroad' ? 'selected' : ''; ?>>Abroad</option>
                        </select>
                    </div>
                    
                    <div id="rwandanAddress" style="display: <?php echo $employee['residence_type'] === 'rwandan' ? 'block' : 'none'; ?>;">
                        <div class="mb-3">
                            <label class="form-label">Province</label>
                            <input type="text" name="province" class="form-control" 
                                   value="<?php echo htmlspecialchars($employee['province']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">District</label>
                            <input type="text" name="district" class="form-control" 
                                   value="<?php echo htmlspecialchars($employee['district']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Sector</label>
                            <input type="text" name="sector" class="form-control" 
                                   value="<?php echo htmlspecialchars($employee['sector']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Cell</label>
                            <input type="text" name="cell" class="form-control" 
                                   value="<?php echo htmlspecialchars($employee['cell']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Village</label>
                            <input type="text" name="village" class="form-control" 
                                   value="<?php echo htmlspecialchars($employee['village']); ?>">
                        </div>
                    </div>
                    
                    <div id="abroadAddress" style="display: <?php echo $employee['residence_type'] === 'abroad' ? 'block' : 'none'; ?>;">
                        <div class="mb-3">
                            <label class="form-label">Country</label>
                            <input type="text" name="country" class="form-control" 
                                   value="<?php echo htmlspecialchars($employee['country']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" 
                                   value="<?php echo htmlspecialchars($employee['city']); ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Update Employee</button>
                <a href="list.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('residenceType').addEventListener('change', function() {
    const isRwandan = this.value === 'rwandan';
    document.getElementById('rwandanAddress').style.display = isRwandan ? 'block' : 'none';
    document.getElementById('abroadAddress').style.display = isRwandan ? 'none' : 'block';
});
</script>
<?php
$page_content = ob_get_clean();
include '../../includes/header.php';
?>