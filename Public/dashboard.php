<?php
// public/dashboard.php - bank overview
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/bank.php';

require_admin();

$pageTitle = 'Dashboard';

$totalCustomers = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$activeAccounts = (int) $pdo->query("SELECT COUNT(*) FROM accounts WHERE status = 'active'")->fetchColumn();
$totalDeposits  = (float) $pdo->query('SELECT COALESCE(SUM(balance), 0) FROM accounts')->fetchColumn();
$todayTxns      = (int) $pdo->query('SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()')->fetchColumn();

$recent = $pdo->query(
    'SELECT t.type, t.amount, t.balance_after, t.created_at, a.account_number, c.full_name
     FROM transactions t
     JOIN accounts a ON a.id = t.account_id
     JOIN customers c ON c.id = a.customer_id
     ORDER BY t.id DESC
     LIMIT 8'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Welcome, <?= e($_SESSION['admin_name'] ?? 'Staff') ?></h1>
        <p class="page-sub">Bank overview at a glance.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="customers.php">Add customer</a>
        <a class="btn btn-primary-sm" href="accounts.php">Open account</a>
    </div>
</section>

<section class="stats">
    <div class="stat">
        <div class="stat-label">Total customers</div>
        <div class="stat-value"><?= $totalCustomers ?></div>
    </div>
    <div class="stat">
        <div class="stat-label">Active accounts</div>
        <div class="stat-value"><?= $activeAccounts ?></div>
    </div>
    <div class="stat">
        <div class="stat-label">Total deposits held</div>
        <div class="stat-value"><?= e(money($totalDeposits)) ?></div>
    </div>
    <div class="stat">
        <div class="stat-label">Transactions today</div>
        <div class="stat-value"><?= $todayTxns ?></div>
    </div>
</section>

<div class="card">
    <h2>Recent transactions</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Date &amp; time</th>
                    <th>Customer</th>
                    <th>Account</th>
                    <th>Type</th>
                    <th class="num">Amount</th>
                    <th class="num">Balance after</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$recent): ?>
                    <tr><td class="empty" colspan="6">No transactions yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td><?= e($row['created_at']) ?></td>
                        <td><?= e($row['full_name']) ?></td>
                        <td class="mono"><?= e($row['account_number']) ?></td>
                        <td><?= e(txn_label($row['type'])) ?></td>
                        <td class="num <?= txn_is_credit($row['type']) ? 'amt-in' : 'amt-out' ?>">
                            <?= txn_is_credit($row['type']) ? '+' : '-' ?><?= e(money($row['amount'])) ?>
                        </td>
                        <td class="num"><?= e(money($row['balance_after'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
