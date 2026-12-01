<?php
// public/index.php - entry point
require_once __DIR__ . '/../includes/auth.php';

redirect(isset($_SESSION['admin_id']) ? 'dashboard.php' : 'login.php');
