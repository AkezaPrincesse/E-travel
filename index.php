<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect(isSuperAdmin() ? '/admin/dashboard.php' : '/employee/dashboard.php');
} else {
    redirect(BASE_PATH . '/auth/login.php');
}
?>