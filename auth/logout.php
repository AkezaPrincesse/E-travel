<?php
require_once '../config.php';

session_destroy();
redirect( '/Mission/auth/login.php');
?>