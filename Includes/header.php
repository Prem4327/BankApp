<?php
// includes/header.php - common <head>, navigation and flash messages
// Pages set $pageTitle before including this file.

$pageTitle  = $pageTitle ?? 'Bank Management';
$isLoggedIn = isset($_SESSION['admin_id']);
$flash      = flash_get();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | BankCore</title>

    <!-- Typeface: Inter (Google Fonts). Falls back to Segoe UI when offline. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= $isLoggedIn ? 'dashboard.php' : 'login.php' ?>">
            <span class="brand-mark">B</span>
            <span>BankCore</span>
        </a>
    

        <nav class="topnav">
            <?php if ($isLoggedIn): ?>
                <a href="dashboard.php" class="<?= $pageTitle === 'Dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="customers.php" class="<?= $pageTitle === 'Customers' ? 'active' : '' ?>">Customers</a>
                <a href="accounts.php" class="<?= in_array($pageTitle, ['Accounts', 'Transactions'], true) ? 'active' : '' ?>">Accounts</a>
                <span class="user-chip"><?= e($_SESSION['admin_name'] ?? 'Staff') ?></span>
                <a href="logout.php" class="btn btn-ghost">Sign out</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary-sm">Staff sign in</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
