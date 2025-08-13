<?php
require_once '../../config.php';
ob_start();

if (!isLoggedIn() || !isEmployee()) {
    redirect('/Mission/auth/login.php');
}

$db = getDB();
$user_id = $_SESSION['user_id'];
$employee_result = $db->prepare("SELECT id FROM employees WHERE user_id = ?");
$employee_result->bind_param("i", $user_id);
$employee_result->execute();
$employee_result->bind_result($employee_id);
$employee_result->fetch();
$employee_result->close();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $reason = $_POST['reason'] ?? ''; 
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    $stmt = $db->prepare("INSERT INTO missions (employee_id, title, description, reason, start_date, end_date, status) 
                         VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    if ($stmt) {
        $stmt->bind_param("isssss", $employee_id, $title, $description, $reason, $start_date, $end_date);
        
        if ($stmt->execute()) {
            $success = "Mission request submitted successfully";
        } else {
            $error = "Error submitting mission request: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Database error: " . $db->error;
    }
}
?>

<?php 
$pageTitle = "Create Mission Request";
?>

<div class="card">
    <div class="card-header">
        <h4>Create Mission Request</h4>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Title</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="5" required></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Reason for Mission</label>
                <textarea name="reason" class="form-control" rows="3" required></textarea>
                <small class="text-muted">Explain why this mission is necessary</small>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">Submit Request</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
$page_content = ob_get_clean();
include '../../includes/header.php';
?>