<?php
require_once '../../config.php';
ob_start();

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect('/auth/login.php');
}

$db = getDB();

$positions = [
    'Writer','Chief_Editor','Sales_Manager','Graphic_Designer',
    'Project_Designer','Customer_Assistant','Web_Designer','Senior_Developer',
    'Chief_Innovation_Officer','Media_Communication_Officer','Agent','Superagent',
    'Billing_Officer','Intern','Supporter','Frontend_Dev','Other'
];


$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = $db->real_escape_string($_POST['first_name']);
    $lastName = $db->real_escape_string($_POST['last_name']);
    $email = $db->real_escape_string($_POST['email']);
    $telephone = $db->real_escape_string($_POST['telephone']);
    $position = $db->real_escape_string($_POST['position']);
    
  
    $baseSalary = (float)$_POST['base_salary'];
    $workingZone = $db->real_escape_string($_POST['working_zone'] ?? null);
    $startDate = date('Y-m-d');
 
    if ($db->query("SELECT id FROM employees WHERE email = '$email'")->num_rows > 0) {
        $error = "Employee with this email already exists";
    } else {
        if ($db->query("INSERT INTO employees (first_name, last_name, email, telephone, position) 
                       VALUES ('$firstName', '$lastName', '$email', '$telephone', '$position')")) {
            $employeeId = $db->insert_id;
            
            $salaryQuery = "INSERT INTO salaries (employee_id, amount, start_date, working_zone) 
                           VALUES (?, ?, ?, ?)";
            $salaryStmt = $db->prepare($salaryQuery);
            $salaryStmt->bind_param("idss", $employeeId, $baseSalary, $startDate, $workingZone);
            $salaryStmt->execute();
            $salaryStmt->close();
            
            $tempPassword = bin2hex(random_bytes(4));
            $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);
            
            $db->query("INSERT INTO users (email, password, role) 
                        VALUES ('$email', '$hashedPassword', 'employee')");
            $userId = $db->insert_id;
            
            $db->query("UPDATE employees SET user_id = $userId WHERE id = $employeeId");
            
            $success = "Employee added successfully. Temporary password: $tempPassword";
        } else {
            $error = "Error adding employee: " . $db->error;
        }
    }
}


?>

<div class="container-fluid">
    <h2>Add New Employee</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Basic Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label required">First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required">Last Name</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required">Telephone</label>
                            <input type="tel" name="telephone" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required">Position</label>
                            <select name="position" class="form-select" required>
                                <option value="">Select Position</option>
                                <?php foreach ($positions as $pos): ?>
                                    <option value="<?= htmlspecialchars($pos) ?>">
                                        <?= htmlspecialchars(ucwords(str_replace('_', ' ', $pos))) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Salary Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label required">Base Salary ($)</label>
                            <input type="number" name="base_salary" class="form-control" 
                                   step="0.01" min="0" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Working Zone</label>
                            <input type="text" name="working_zone" class="form-control">
                            <small class="text-muted">Optional - department or location</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Add Employee</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>


<?php
$page_content = ob_get_clean();
include '../../includes/header.php';
?>
