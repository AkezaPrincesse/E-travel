<?php
define('BASE_URL', '/Mission/');
require_once '../config.php';

if (isLoggedIn()) {
    $redirectUrl = BASE_URL;
    if (isSuperAdmin()) {
        $redirectUrl .= 'admin/dashboard.php';
    } elseif (isBillingOfficer()) {
        $redirectUrl .= 'billing/dashboard.php'; // Direct access to missions for billing officers
    } else {
        $redirectUrl .= 'employee/dashboard.php';
    }
    header("Location: " . $redirectUrl);
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $error = "Email and password are required";
    } else {
        $email = $_POST['email'];
        $stmt = $db->prepare("SELECT users.*, employees.position 
                             FROM users 
                             LEFT JOIN employees ON users.email = employees.email 
                             WHERE users.email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($_POST['password'], $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                if (isset($user['position'])) {
                    $_SESSION['position'] = $user['position'];
                }
                
                $redirectUrl = BASE_URL;
                if ($user['role'] === 'superadmin') {
                    $redirectUrl .= 'admin/dashboard.php';
                } elseif ($user['position'] === 'billing_officer') {
                    $redirectUrl .= 'billing/missions.php'; // Direct to missions for billing officers
                } else {
                    $redirectUrl .= 'employee/dashboard.php';
                }
                
                header("Location: " . $redirectUrl);
                exit;
            } else {
                $error = "Invalid email or password";
            }
        } else {
            $error = "Invalid email or password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Employee Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .login-container {
            margin-top: 80px; 
            margin-bottom: 40px;
        }
        
        .login-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 500px;
            margin: 0 auto;
        }
        
        .login-card .card-header {
            background-color: #fff;
            color: black;
            padding: 1.5rem;
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .login-card .card-body {
            padding: 2rem;
        }
        
        .login-card .form-control {
            border-radius: 6px;
            padding: 12px 15px;
            margin-bottom: 1.2rem;
        }
        
        .login-card .btn-primary {
            background-color: #450468;
            border: none;
            padding: 12px;
            border-radius: 6px;
            font-weight: 500;
        }
        
        .login-card .btn-primary:hover {
            background-color: #380456;
        }
        
        .login-card .card-footer {
            background-color: transparent;
            border-top: none;
            padding: 1.5rem;
            text-align: center;
        }
        
        .login-card .alert-danger {
            border-radius: 6px;
            margin-bottom: 1.5rem;
        }
        
        @media (max-width: 576px) {
            .login-container {
                margin-top: 50px;
                padding: 0 15px;
            }
            
            .login-card .card-body {
                padding: 1.5rem;
            }
        }
    </style>
    <script src="<?php echo BASE_URL; ?>assets/js/script.js" defer></script>
</head>
<body>
    

    <div class="container login-container"> 
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card login-card"> 
                    <div class="card-header">
                        <h3 class="text-center">Login</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                    </div>
                    <div class="card-footer text-center">
                        Don't have an account? <a href="<?php echo BASE_URL; ?>auth/register.php">Register here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>


</body>
</html>