<?php
// public/login.php - staff sign in
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';

if (isset($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$pageTitle = 'Staff sign in';
$errors    = [];
$username  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, full_name, password FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && verify_staff_password($password, $admin['password'])) {
        session_regenerate_id(true);   // protects against session fixation
        $_SESSION['admin_id']   = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        flash_set('success', 'Welcome back, ' . $admin['full_name'] . '.');
        redirect('dashboard.php');
    }

    // Same message for wrong username or wrong password
    $errors[] = 'Incorrect username or password.';
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
    <div class="card">
        <h1 class="auth-title">Staff sign in</h1>
        <p class="auth-sub">Access the BankCore administration panel.</p>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form method="post" action="login.php">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" type="text" id="username" name="username"
                       value="<?= e($username) ?>" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>

            <div class="form-actions center">
                <button type="submit" class="btn btn-primary btn-block">Sign in</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
