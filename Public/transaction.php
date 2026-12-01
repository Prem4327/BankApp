<?php
// public/transaction.php - deposit, withdraw, transfer and account history
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/bank.php';

require_admin();

$pageTitle = 'Transactions';
$accountId = (int) ($_GET['account_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT a.id, a.account_number, a.account_type, a.balance, a.status, c.full_name
     FROM accounts a
     JOIN customers c ON c.id = a.customer_id
     WHERE a.id = ?'
);
$stmt->execute([$accountId]);
$account = $stmt->fetch();

if (!$account) {
    flash_set('error', 'Account not found.');
    redirect('accounts.php');
}

$errors = [];
$form   = ['action' => 'deposit', 'amount' => '', 'target_account' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $form['action']         = trim($_POST['action'] ?? '');
    $form['amount']         = trim($_POST['amount'] ?? '');
    $form['target_account'] = trim($_POST['target_account'] ?? '');
    $form['description']    = trim($_POST['description'] ?? '');

    if (!in_array($form['action'], ['deposit', 'withdraw', 'transfer'], true)) {
        $errors[] = 'Please choose a valid transaction type.';
    }
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $form['amount']) || (float) $form['amount'] <= 0) {
        $errors[] = 'Enter an amount greater than 0 (up to 2 decimal places).';
    }
    if ($form['action'] === 'transfer' && !preg_match('/^\d{12}$/', $form['target_account'])) {
        $errors[] = 'Enter the 12-digit account number to transfer to.';
    }
    if ($account['status'] !== 'active') {
        $errors[] = 'This account is not active, so transactions are blocked.';
    }

    if (!$errors) {
        $amount      = number_format((float) $form['amount'], 2, '.', '');
        $description = $form['description'] !== '' ? $form['description'] : ucfirst($form['action']);

        try {
            $pdo->beginTransaction();

            if ($form['action'] === 'transfer') {
                // 1. Find the destination account
                $stmt = $pdo->prepare('SELECT id FROM accounts WHERE account_number = ?');
                $stmt->execute([$form['target_account']]);
                $target = $stmt->fetch();

                if (!$target) {
                    throw new RuntimeException('Destination account was not found.');
                }
                $targetId = (int) $target['id'];
                if ($targetId === $accountId) {
                    throw new RuntimeException('You cannot transfer to the same account.');
                }

                // 2. Lock both rows in id order (two transfers can never deadlock)
                $ids = [$accountId, $targetId];
                sort($ids);
                $stmt = $pdo->prepare('SELECT id, balance, status FROM accounts WHERE id IN (?, ?) ORDER BY id FOR UPDATE');
                $stmt->execute($ids);

                $rows = [];
                foreach ($stmt->fetchAll() as $row) {
                    $rows[(int) $row['id']] = $row;
                }
                $src = $rows[$accountId];
                $dst = $rows[$targetId];

                // 3. Validate
                if ($src['status'] !== 'active' || $dst['status'] !== 'active') {
                    throw new RuntimeException('Both accounts must be active to transfer money.');
                }
                if ((float) $src['balance'] < (float) $amount) {
                    throw new RuntimeException('Insufficient balance for this transfer.');
                }

                // 4. Move the money
                $srcAfter = number_format((float) $src['balance'] - (float) $amount, 2, '.', '');
                $dstAfter = number_format((float) $dst['balance'] + (float) $amount, 2, '.', '');

                $pdo->prepare('UPDATE accounts SET balance = ? WHERE id = ?')->execute([$srcAfter, $accountId]);
                $pdo->prepare('UPDATE accounts SET balance = ? WHERE id = ?')->execute([$dstAfter, $targetId]);

                // 5. Record both sides
                record_transaction($pdo, $accountId, 'transfer_out', $amount, $srcAfter, $targetId, $description);
                record_transaction($pdo, $targetId, 'transfer_in', $amount, $dstAfter, $accountId, $description);
            } else {
                $stmt = $pdo->prepare('SELECT balance, status FROM accounts WHERE id = ? FOR UPDATE');
                $stmt->execute([$accountId]);
                $row = $stmt->fetch();

                if ($row['status'] !== 'active') {
                    throw new RuntimeException('This account is not active.');
                }

                if ($form['action'] === 'deposit') {
                    $newBalance = number_format((float) $row['balance'] + (float) $amount, 2, '.', '');
                    $type       = 'deposit';
                } else {
                    if ((float) $row['balance'] < (float) $amount) {
                        throw new RuntimeException('Insufficient balance.');
                    }
                    $newBalance = number_format((float) $row['balance'] - (float) $amount, 2, '.', '');
                    $type       = 'withdrawal';
                }

                $pdo->prepare('UPDATE accounts SET balance = ? WHERE id = ?')->execute([$newBalance, $accountId]);
                record_transaction($pdo, $accountId, $type, $amount, $newBalance, null, $description);
            }

            $pdo->commit();
            flash_set('success', 'Transaction completed successfully.');
            redirect('transaction.php?account_id=' . $accountId);
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $errors[] = 'Transaction could not be completed. Please try again.';
        }
    }
}

// Account history (latest 50)
$stmt = $pdo->prepare(
    'SELECT t.type, t.amount, t.balance_after, t.description, t.created_at, ra.account_number AS related_number
     FROM transactions t
     LEFT JOIN accounts ra ON ra.id = t.related_account_id
     WHERE t.account_id = ?
     ORDER BY t.id DESC
     LIMIT 50'
);
$stmt->execute([$accountId]);
$history = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Account <span class="mono"><?= e($account['account_number']) ?></span></h1>
        <p class="page-sub"><?= e($account['full_name']) ?> &middot; <?= e(ucfirst($account['account_type'])) ?> account</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="accounts.php">Back to accounts</a>
    </div>
</section>

<div class="card">
    <dl class="summary">
        <div>
            <dt>Current balance</dt>
            <dd class="big"><?= e(money($account['balance'])) ?></dd>
        </div>
        <div>
            <dt>Status</dt>
            <dd><span class="pill pill-<?= e($account['status']) ?>"><?= e(ucfirst($account['status'])) ?></span></dd>
        </div>
        <div>
            <dt>Account type</dt>
            <dd><?= e(ucfirst($account['account_type'])) ?></dd>
        </div>
    </dl>
</div>

<div class="two-col" style="margin-top: 20px;">
    <div class="card">
        <h2>New transaction</h2>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="transaction.php?account_id=<?= $accountId ?>">
            <?= csrf_field() ?>
            <div class="form-grid two">
                <div class="form-group">
                    <label class="form-label" for="action">Type</label>
                    <select class="form-control" id="action" name="action" required>
                        <option value="deposit" <?= $form['action'] === 'deposit' ? 'selected' : '' ?>>Deposit</option>
                        <option value="withdraw" <?= $form['action'] === 'withdraw' ? 'selected' : '' ?>>Withdraw</option>
                        <option value="transfer" <?= $form['action'] === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="amount">Amount (&#8377;)</label>
                    <input class="form-control" type="number" id="amount" name="amount"
                           step="0.01" min="0.01" value="<?= e($form['amount']) ?>" required>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label" for="target_account">Destination account (transfers only)</label>
                    <input class="form-control mono" type="text" id="target_account" name="target_account"
                           maxlength="12" value="<?= e($form['target_account']) ?>" placeholder="12-digit account number">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label" for="description">Description (optional)</label>
                    <input class="form-control" type="text" id="description" name="description"
                           maxlength="255" value="<?= e($form['description']) ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" <?= $account['status'] !== 'active' ? 'disabled' : '' ?>>Submit</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Recent activity</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Type</th>
                        <th class="num">Amount</th>
                        <th class="num">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$history): ?>
                        <tr><td class="empty" colspan="4">No transactions on this account yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= e($h['created_at']) ?></td>
                            <td>
                                <?= e(txn_label($h['type'])) ?>
                                <?php if ($h['related_number']): ?>
                                    <div class="form-hint mono"><?= e($h['related_number']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="num <?= txn_is_credit($h['type']) ? 'amt-in' : 'amt-out' ?>">
                                <?= txn_is_credit($h['type']) ? '+' : '-' ?><?= e(money($h['amount'])) ?>
                            </td>
                            <td class="num"><?= e(money($h['balance_after'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
