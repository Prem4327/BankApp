<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';

require_admin();

$pageTitle = 'Create New Admin';
$errors = [];
$username = '';
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $errors[] = 'Invalid username.';
    }

    if (strlen($fullName) < 2) {
        $errors[] = 'Enter a valid full name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $check = $pdo->prepare(
            'SELECT id FROM admins
             WHERE username = ? OR email = ?'
        );
        $check->execute([$username, $email]);

        if ($check->fetch()) {
            $errors[] = 'Username or email already exists.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO admins
                (username, password, full_name, email)
                VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $username,
                hash_staff_password($password),
                $fullName,
                $email
            ]);

            flash_set('success', 'New admin created successfully.');
            redirect('dashboard.php');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap wide">
    <div class="card">
        <h1 class="auth-title">Create New Admin</h1>
        <p class="auth-sub">
            Add a new administrator to BankCore.
        </p>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="add_admin.php">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input class="form-control"
                       type="text" name="full_name"
                       value="<?= e($fullName) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input class="form-control"
                       type="email" name="email"
                       value="<?= e($email) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Username</label>
                <input class="form-control"
                       type="text" name="username"
                       value="<?= e($username) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input class="form-control"
                       type="password" name="password"
                       minlength="8" required>
            </div>

            <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <input class="form-control"
                       type="password" name="confirm_password"
                       minlength="8" required>
            </div>

            <button class="btn btn-primary btn-block" type="submit">
                Create Admin
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


