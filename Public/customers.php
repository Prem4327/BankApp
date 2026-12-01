<?php
// public/customers.php - add and list bank customers
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

require_admin();

$pageTitle = 'Customers';
$errors    = [];
$old       = [
    'full_name'     => '',
    'email'         => '',
    'phone'         => '',
    'address'       => '',
    'date_of_birth' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    foreach (array_keys($old) as $field) {
        $old[$field] = trim($_POST[$field] ?? '');
    }
    $old['email'] = strtolower($old['email']);

    if (strlen($old['full_name']) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^\d{10}$/', $old['phone'])) {
        $errors[] = 'Phone number must be exactly 10 digits.';
    }
    if ($old['address'] === '') {
        $errors[] = 'Address is required.';
    }

    $dob = DateTime::createFromFormat('Y-m-d', $old['date_of_birth']);
    if (!$dob || $dob->format('Y-m-d') !== $old['date_of_birth'] || $dob > new DateTime('today')) {
        $errors[] = 'Enter a valid date of birth (not in the future).';
    } elseif ($dob->diff(new DateTime('today'))->y < 18) {
        $errors[] = 'Customer must be at least 18 years old.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE email = ?');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'A customer with this email already exists.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO customers (full_name, email, phone, address, date_of_birth)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $old['full_name'],
                $old['email'],
                $old['phone'],
                $old['address'],
                $old['date_of_birth'],
            ]);

            flash_set('success', 'Customer added. You can now open an account for them.');
            redirect('customers.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Customer could not be saved. Please try again.';
        }
    }
}

$customers = $pdo->query(
    'SELECT c.id, c.full_name, c.email, c.phone, COUNT(a.id) AS account_count
     FROM customers c
     LEFT JOIN accounts a ON a.customer_id = c.id
     GROUP BY c.id, c.full_name, c.email, c.phone
     ORDER BY c.id DESC'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Customers</h1>
        <p class="page-sub">Register customers before opening accounts for them.</p>
    </div>
</section>

<div class="card">
    <h2>Add new customer</h2>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul class="error-list">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="customers.php">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="full_name">Full name</label>
                <input class="form-control" type="text" id="full_name" name="full_name"
                       value="<?= e($old['full_name']) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email"
                       value="<?= e($old['email']) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control" type="tel" id="phone" name="phone"
                       value="<?= e($old['phone']) ?>" placeholder="10 digits" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="date_of_birth">Date of birth</label>
                <input class="form-control" type="date" id="date_of_birth" name="date_of_birth"
                       value="<?= e($old['date_of_birth']) ?>" required>
            </div>
            <div class="form-group" style="grid-column: span 2;">
                <label class="form-label" for="address">Address</label>
                <input class="form-control" type="text" id="address" name="address"
                       value="<?= e($old['address']) ?>" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save customer</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>All customers (<?= count($customers) ?>)</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th class="num">Accounts</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$customers): ?>
                    <tr><td class="empty" colspan="5">No customers yet. Add the first one above.</td></tr>
                <?php endif; ?>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?= (int) $c['id'] ?></td>
                        <td><?= e($c['full_name']) ?></td>
                        <td><?= e($c['email']) ?></td>
                        <td><?= e($c['phone']) ?></td>
                        <td class="num"><?= (int) $c['account_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
