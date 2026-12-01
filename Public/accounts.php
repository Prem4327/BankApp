<?php
// public/accounts.php - open new accounts and list all accounts
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/bank.php';

require_admin();

$pageTitle = 'Accounts';
$errors    = [];
$old       = ['customer_id' => '', 'account_type' => 'savings', 'initial_deposit' => '0'];

$customerList = $pdo->query('SELECT id, full_name, email FROM customers ORDER BY full_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $old['customer_id']     = trim($_POST['customer_id'] ?? '');
    $old['account_type']    = trim($_POST['account_type'] ?? '');
    $old['initial_deposit'] = trim($_POST['initial_deposit'] ?? '0');

    $validCustomerIds = array_map(fn ($c) => (string) $c['id'], $customerList);

    if (!in_array($old['customer_id'], $validCustomerIds, true)) {
        $errors[] = 'Please select a customer.';
    }
    if (!in_array($old['account_type'], ['savings', 'current'], true)) {
        $errors[] = 'Please select an account type.';
    }
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $old['initial_deposit'])) {
        $errors[] = 'Initial deposit must be a number with up to 2 decimals (0 is allowed).';
    }

    if (!$errors) {
        $openingBalance = number_format((float) $old['initial_deposit'], 2, '.', '');

        try {
            $pdo->beginTransaction();

            $accountNumber = generate_account_number($pdo);

            $stmt = $pdo->prepare(
                "INSERT INTO accounts (account_number, customer_id, account_type, balance, status)
                 VALUES (?, ?, ?, ?, 'active')"
            );
            $stmt->execute([$accountNumber, (int) $old['customer_id'], $old['account_type'], $openingBalance]);
            $accountId = (int) $pdo->lastInsertId();

            if ((float) $openingBalance > 0) {
                record_transaction($pdo, $accountId, 'deposit', $openingBalance, $openingBalance, null, 'Opening deposit');
            }

            $pdo->commit();

            flash_set('success', 'Account ' . $accountNumber . ' opened successfully.');
            redirect('accounts.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $errors[] = 'Account could not be opened. Please try again.';
        }
    }
}

$accounts = $pdo->query(
    'SELECT a.id, a.account_number, a.account_type, a.balance, a.status, c.full_name
     FROM accounts a
     JOIN customers c ON c.id = a.customer_id
     ORDER BY a.id DESC'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Accounts</h1>
        <p class="page-sub">Open savings or current accounts and manage transactions.</p>
    </div>
</section>

<div class="card">
    <h2>Open new account</h2>

    <?php if (!$customerList): ?>
        <div class="alert alert-error">No customers yet. <a href="customers.php">Add a customer first</a>.</div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul class="error-list">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="accounts.php">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group" style="grid-column: span 2;">
                <label class="form-label" for="customer_id">Customer</label>
                <select class="form-control" id="customer_id" name="customer_id" required>
                    <option value="">Select customer</option>
                    <?php foreach ($customerList as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $old['customer_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['full_name']) ?> (<?= e($c['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="account_type">Account type</label>
                <select class="form-control" id="account_type" name="account_type" required>
                    <option value="savings" <?= $old['account_type'] === 'savings' ? 'selected' : '' ?>>Savings</option>
                    <option value="current" <?= $old['account_type'] === 'current' ? 'selected' : '' ?>>Current</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="initial_deposit">Initial deposit (optional)</label>
                <input class="form-control" type="number" id="initial_deposit" name="initial_deposit"
                       step="0.01" min="0" value="<?= e($old['initial_deposit']) ?>" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary" <?= !$customerList ? 'disabled' : '' ?>>Open account</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>All accounts (<?= count($accounts) ?>)</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Account number</th>
                    <th>Customer</th>
                    <th>Type</th>
                    <th class="num">Balance</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$accounts): ?>
                    <tr><td class="empty" colspan="6">No accounts yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($accounts as $a): ?>
                    <tr>
                        <td class="mono"><?= e($a['account_number']) ?></td>
                        <td><?= e($a['full_name']) ?></td>
                        <td><span class="pill pill-<?= e($a['account_type']) ?>"><?= e(ucfirst($a['account_type'])) ?></span></td>
                        <td class="num"><?= e(money($a['balance'])) ?></td>
                        <td><span class="pill pill-<?= e($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
                        <td>
                            <a class="btn btn-ghost btn-small" href="transaction.php?account_id=<?= (int) $a['id'] ?>">Transactions</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
