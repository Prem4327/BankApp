<?php
// public/setup.php - create the FIRST staff account.
// Use once, then DELETE this file.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';

$total = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
if ($total > 0) {
    exit('Setup is already completed. Please delete public/setup.php for security.');
}

$pageTitle = 'First-time setup';
$errors    = [];
$username  = '';
$fullName  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3 to 50 characters: letters, numbers, dot or underscore.';
    }
    if (strlen($fullName) < 2) {
        $errors[] = 'Full name is required.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO admins (username, password, full_name) VALUES (?, ?, ?)');
        $stmt->execute([$username, hash_staff_password($password), $fullName]);

        flash_set('success', 'Staff account created. Sign in now, then delete public/setup.php.');
        redirect('login.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap wide">
    <div class="card">
        <h1 class="auth-title">First-time setup</h1>
        <p class="auth-sub">Create the first staff account. This page closes automatically after one account exists.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="setup.php">
            <?= csrf_field() ?>
            <div class="form-grid two">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control" type="text" id="username" name="username" value="<?= e($username) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="full_name">Full name</label>
                    <input class="form-control" type="text" id="full_name" name="full_name" value="<?= e($fullName) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" required>
                    <span class="form-hint">Minimum 8 characters</span>
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm password</label>
                    <input class="form-control" type="password" id="confirm_password" name="confirm_password" required>
                </div>
            </div>
            <div class="form-actions center">
                <button type="submit" class="btn btn-primary btn-block">Create staff account</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
