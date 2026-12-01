<?php
// includes/bank.php - shared banking helpers (no HTML output here)

/** Format a number as Indian rupees, e.g. 15000 -> ₹15,000.00 */
function money($amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

/** Create a unique 12-digit account number. */
function generate_account_number(PDO $pdo): string
{
    do {
        $number = (string) random_int(100000000000, 999999999999);
        $stmt = $pdo->prepare('SELECT id FROM accounts WHERE account_number = ?');
        $stmt->execute([$number]);
    } while ($stmt->fetch());

    return $number;
}

/** Human-friendly label for a transaction type. */
function txn_label(string $type): string
{
    return match ($type) {
        'deposit'      => 'Deposit',
        'withdrawal'   => 'Withdrawal',
        'transfer_in'  => 'Transfer in',
        'transfer_out' => 'Transfer out',
        default        => ucfirst($type),
    };
}

/** True when the transaction adds money to the account. */
function txn_is_credit(string $type): bool
{
    return $type === 'deposit' || $type === 'transfer_in';
}

/** Insert one row in the transactions table. Call this inside a DB transaction. */
function record_transaction(
    PDO $pdo,
    int $accountId,
    string $type,
    string $amount,
    string $balanceAfter,
    ?int $relatedAccountId,
    string $description
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO transactions (account_id, related_account_id, type, amount, balance_after, description)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $accountId,
        $relatedAccountId,
        $type,
        $amount,
        $balanceAfter,
        mb_substr($description, 0, 255),
    ]);
}
