// BankCore.java - BankCore Teller Desktop (Java Swing + JDBC)
//
// Needs: JDK 17 or newer, and the MySQL Connector/J jar (mysql-connector-j-x.x.x.jar)
//
// Compile (Windows CMD, inside the java folder):
//   javac -encoding UTF-8 -cp ".;mysql-connector-j-x.x.x.jar" BankCore.java
// Run:
//   java  -cp ".;mysql-connector-j-x.x.x.jar" BankCore
//
// Staff login uses the same admins table as the web portal (PBKDF2 format from includes/security.php).

import javax.crypto.SecretKeyFactory;
import javax.crypto.spec.PBEKeySpec;
import javax.swing.*;
import javax.swing.table.DefaultTableModel;
import javax.swing.table.JTableHeader;
import java.awt.*;
import java.math.BigDecimal;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.sql.*;
import java.util.ArrayList;

public class BankCore
 {

    // ---- Database (same values as config/db.php) ----
    private static final String DB_URL =
            "jdbc:mysql://127.0.0.1:3306/bank_management?useSSL=false&allowPublicKeyRetrieval=true&serverTimezone=UTC";
    private static final String DB_USER = "root";
    private static final String DB_PASS = "";

    // ---- Theme (same navy and gold as public/css/style.css) ----
    static final Color NAVY      = new Color(0x0B, 0x3D, 0x91);
    static final Color GOLD      = new Color(0xC9, 0xA2, 0x27);
    static final Color BG        = new Color(0xF4, 0xF6, 0xFA);
    static final Color TEXT      = new Color(0x0F, 0x1B, 0x2D);
    static final Color MUTED     = new Color(0x5B, 0x6B, 0x82);
    static final Color SELECTION = new Color(0xE8, 0xF0, 0xFE);
    static final Font  FONT      = new Font("Segoe UI", Font.PLAIN, 14);
    static final Font  FONT_BOLD = new Font("Segoe UI", Font.BOLD, 14);
    static final Font  FONT_TITLE = new Font("Segoe UI", Font.BOLD, 20);

    // ---- Shared state ----
    private static Connection con;
    private static long staffId;
    private static String staffName = "Staff";

    // ---- UI ----
    private JFrame frame;
    private JLabel statCustomers, statAccounts, statDeposits, statToday, statusBar;
    private DefaultTableModel accountsModel, txnModel;
    private JTable accountsTable;

    /** One account row, used for locking during money movements. */
    private static class Account {
        final long id;
        final String number;
        final BigDecimal balance;
        final String status;

        Account(long id, String number, BigDecimal balance, String status) {
            this.id = id;
            this.number = number;
            this.balance = balance;
            this.status = status;
        }
    }

    // =====================================================================
    // Start-up
    // =====================================================================
    public static void main(String[] args) {
        SwingUtilities.invokeLater(() -> {
            try {
                UIManager.setLookAndFeel(UIManager.getSystemLookAndFeelClassName());
            } catch (Exception ignored) {
                // default look and feel is fine
            }

            try {
                Class.forName("com.mysql.cj.jdbc.Driver");
                con = DriverManager.getConnection(DB_URL, DB_USER, DB_PASS);
            } catch (ClassNotFoundException e) {
                JOptionPane.showMessageDialog(null,
                        "MySQL driver not found.\nAdd mysql-connector-j jar to the classpath.",
                        "BankCore", JOptionPane.ERROR_MESSAGE);
                return;
            } catch (SQLException e) {
                JOptionPane.showMessageDialog(null,
                        "Database connection failed:\n" + e.getMessage()
                                + "\n\nMake sure MySQL is running in XAMPP.",
                        "BankCore", JOptionPane.ERROR_MESSAGE);
                return;
            }

            if (!showLogin()) {
                System.exit(0);
            }
            new BankCore().buildAndShow();
        });
    }

    // =====================================================================
    // Staff login
    // =====================================================================
    private static boolean showLogin() {
        JTextField userField = new JTextField(18);
        JPasswordField passField = new JPasswordField(18);

        JPanel form = new JPanel(new GridLayout(0, 1, 6, 6));
        form.add(new JLabel("Username"));
        form.add(userField);
        form.add(new JLabel("Password"));
        form.add(passField);

        while (true) {
            int result = JOptionPane.showConfirmDialog(null, form, "BankCore - Staff sign in",
                    JOptionPane.OK_CANCEL_OPTION, JOptionPane.PLAIN_MESSAGE);
            if (result != JOptionPane.OK_OPTION) {
                return false;
            }
            try {
                if (authenticate(userField.getText().trim(), new String(passField.getPassword()))) {
                    return true;
                }
                JOptionPane.showMessageDialog(null, "Incorrect username or password.",
                        "Sign in failed", JOptionPane.ERROR_MESSAGE);
                passField.setText("");
            } catch (SQLException e) {
                JOptionPane.showMessageDialog(null, "Database error: " + e.getMessage(),
                        "BankCore", JOptionPane.ERROR_MESSAGE);
                return false;
            }
        }
    }

    private static boolean authenticate(String username, String password) throws SQLException {
        try (PreparedStatement ps = con.prepareStatement(
                "SELECT id, full_name, password FROM admins WHERE username = ?")) {
            ps.setString(1, username);
            try (ResultSet rs = ps.executeQuery()) {
                if (!rs.next()) {
                    return false;
                }
                if (!verifyPassword(password, rs.getString("password"))) {
                    return false;
                }
                staffId = rs.getLong("id");
                staffName = rs.getString("full_name");
                return true;
            }
        }
    }

    /** Verifies pbkdf2_sha256$iterations$salt$hash (same format as includes/security.php). */
    static boolean verifyPassword(String password, String stored) {
        if (stored == null) {
            return false;
        }
        String[] parts = stored.split("\\$");
        if (parts.length != 4 || !"pbkdf2_sha256".equals(parts[0])) {
            return false;
        }
        try {
            int iterations = Integer.parseInt(parts[1]);
            byte[] salt = parts[2].getBytes(StandardCharsets.UTF_8);
            byte[] expected = fromHex(parts[3]);
            byte[] actual = pbkdf2(password, salt, iterations, expected.length);
            return MessageDigest.isEqual(expected, actual);
        } catch (Exception e) {
            return false;
        }
    }

    private static byte[] pbkdf2(String password, byte[] salt, int iterations, int lengthBytes) throws Exception {
        PBEKeySpec spec = new PBEKeySpec(password.toCharArray(), salt, iterations, lengthBytes * 8);
        SecretKeyFactory factory = SecretKeyFactory.getInstance("PBKDF2WithHmacSHA256");
        return factory.generateSecret(spec).getEncoded();
    }

    private static byte[] fromHex(String hex) {
        byte[] out = new byte[hex.length() / 2];
        for (int i = 0; i < out.length; i++) {
            out[i] = (byte) Integer.parseInt(hex.substring(i * 2, i * 2 + 2), 16);
        }
        return out;
    }

    // =====================================================================
    // Main window
    // =====================================================================
    private void buildAndShow() {
        frame = new JFrame("BankCore - Teller Desktop");
        frame.setDefaultCloseOperation(JFrame.EXIT_ON_CLOSE);
        frame.setSize(1120, 720);
        frame.setMinimumSize(new Dimension(900, 600));
        frame.setLocationRelativeTo(null);
        frame.setLayout(new BorderLayout());

        frame.add(buildHeader(), BorderLayout.NORTH);
        frame.add(buildBody(), BorderLayout.CENTER);

        statusBar = new JLabel("  Connected to bank_management on 127.0.0.1:3306");
        statusBar.setFont(FONT);
        statusBar.setForeground(MUTED);
        statusBar.setBorder(BorderFactory.createEmptyBorder(6, 12, 6, 12));
        frame.add(statusBar, BorderLayout.SOUTH);

        refreshAll();
        frame.setVisible(true);
    }

    private JPanel buildHeader() {
        JPanel header = new JPanel(new BorderLayout());
        header.setBackground(NAVY);
        header.setBorder(BorderFactory.createEmptyBorder(14, 22, 14, 22));

        JLabel title = new JLabel("BankCore");
        title.setFont(FONT_TITLE);
        title.setForeground(GOLD);

        JLabel subtitle = new JLabel("Teller Desktop  |  Signed in as " + staffName);
        subtitle.setFont(FONT);
        subtitle.setForeground(Color.WHITE);

        JPanel titles = new JPanel(new GridLayout(2, 1));
        titles.setOpaque(false);
        titles.add(title);
        titles.add(subtitle);
        header.add(titles, BorderLayout.WEST);

        JButton refresh = styledButton("Refresh", false);
        refresh.addActionListener(e -> refreshAll());
        header.add(refresh, BorderLayout.EAST);
        return header;
    }

    private JComponent buildBody() {
        JPanel body = new JPanel(new BorderLayout(0, 16));
        body.setBackground(BG);
        body.setBorder(BorderFactory.createEmptyBorder(18, 22, 18, 22));

        JPanel stats = new JPanel(new GridLayout(1, 4, 14, 0));
        stats.setOpaque(false);
        statCustomers = addStatCard(stats, "Total customers");
        statAccounts  = addStatCard(stats, "Active accounts");
        statDeposits  = addStatCard(stats, "Total deposits held");
        statToday     = addStatCard(stats, "Transactions today");
        body.add(stats, BorderLayout.NORTH);

        JTabbedPane tabs = new JTabbedPane();
        tabs.setFont(FONT_BOLD);
        tabs.addTab("Accounts", buildAccountsTab());
        tabs.addTab("Transactions", buildTransactionsTab());
        body.add(tabs, BorderLayout.CENTER);
        return body;
    }

    private JLabel addStatCard(JPanel parent, String label) {
        JPanel card = new JPanel(new BorderLayout());
        card.setBackground(Color.WHITE);
        card.setBorder(BorderFactory.createCompoundBorder(
                BorderFactory.createMatteBorder(0, 4, 0, 0, NAVY),
                BorderFactory.createEmptyBorder(14, 16, 14, 16)));

        JLabel name = new JLabel(label);
        name.setFont(FONT);
        name.setForeground(MUTED);

        JLabel value = new JLabel("-");
        value.setFont(new Font("Segoe UI", Font.BOLD, 22));
        value.setForeground(TEXT);

        JPanel inner = new JPanel(new GridLayout(2, 1));
        inner.setOpaque(false);
        inner.add(name);
        inner.add(value);
        card.add(inner, BorderLayout.CENTER);

        parent.add(card);
        return value;
    }

    private JComponent buildAccountsTab() {
        JPanel panel = new JPanel(new BorderLayout(0, 12));
        panel.setBackground(Color.WHITE);
        panel.setBorder(BorderFactory.createEmptyBorder(14, 14, 14, 14));

        accountsModel = new DefaultTableModel(
                new Object[]{"Account number", "Customer", "Type", "Balance", "Status"}, 0) {
            @Override
            public boolean isCellEditable(int row, int column) {
                return false;
            }
        };
        accountsTable = styledTable(accountsModel);
        panel.add(new JScrollPane(accountsTable), BorderLayout.CENTER);

        JPanel actions = new JPanel(new FlowLayout(FlowLayout.RIGHT, 10, 0));
        actions.setBackground(Color.WHITE);

        JButton deposit = styledButton("Deposit", true);
        JButton withdraw = styledButton("Withdraw", true);
        JButton transfer = styledButton("Transfer", true);
        deposit.addActionListener(e -> openTransactionDialog("deposit"));
        withdraw.addActionListener(e -> openTransactionDialog("withdraw"));
        transfer.addActionListener(e -> openTransactionDialog("transfer"));

        actions.add(deposit);
        actions.add(withdraw);
        actions.add(transfer);
        panel.add(actions, BorderLayout.SOUTH);
        return panel;
    }

    private JComponent buildTransactionsTab() {
        JPanel panel = new JPanel(new BorderLayout());
        panel.setBackground(Color.WHITE);
        panel.setBorder(BorderFactory.createEmptyBorder(14, 14, 14, 14));

        txnModel = new DefaultTableModel(
                new Object[]{"When", "Account", "Type", "Amount", "Balance after", "Description"}, 0) {
            @Override
            public boolean isCellEditable(int row, int column) {
                return false;
            }
        };
        panel.add(new JScrollPane(styledTable(txnModel)), BorderLayout.CENTER);
        return panel;
    }

    // =====================================================================
    // Dialogs
    // =====================================================================
    private void openTransactionDialog(String mode) {
        String title = switch (mode) {
            case "deposit"  -> "Deposit money";
            case "withdraw" -> "Withdraw money";
            default         -> "Transfer money";
        };

        int row = accountsTable.getSelectedRow();
        String selected = row >= 0 ? String.valueOf(accountsModel.getValueAt(row, 0)) : "";

        JTextField accountField = new JTextField(selected, 16);
        JTextField targetField = new JTextField(16);
        JTextField amountField = new JTextField(16);
        JTextField descField = new JTextField(16);

        JPanel form = new JPanel(new GridLayout(0, 2, 10, 10));
        form.add(new JLabel(mode.equals("transfer") ? "From account:" : "Account number:"));
        form.add(accountField);
        if (mode.equals("transfer")) {
            form.add(new JLabel("To account:"));
            form.add(targetField);
        }
        form.add(new JLabel("Amount (Rs.):"));
        form.add(amountField);
        form.add(new JLabel("Description:"));
        form.add(descField);

        int result = JOptionPane.showConfirmDialog(frame, form, title,
                JOptionPane.OK_CANCEL_OPTION, JOptionPane.PLAIN_MESSAGE);
        if (result != JOptionPane.OK_OPTION) {
            return;
        }

        try {
            BigDecimal amount = parseAmount(amountField.getText());
            String description = descField.getText().trim();
            if (description.isEmpty()) {
                description = title;
            }

            String message;
            if (mode.equals("transfer")) {
                message = transfer(accountField.getText().trim(), targetField.getText().trim(), amount, description);
            } else {
                message = changeBalance(accountField.getText().trim(), amount, mode.equals("deposit"), description);
            }

            JOptionPane.showMessageDialog(frame, message, "BankCore", JOptionPane.INFORMATION_MESSAGE);
            refreshAll();
        } catch (IllegalArgumentException | IllegalStateException e) {
            showError(e.getMessage());
        } catch (SQLException e) {
            showError("Database error: " + e.getMessage());
        }
    }

    private void showError(String message) {
        JOptionPane.showMessageDialog(frame, message, "BankCore", JOptionPane.ERROR_MESSAGE);
    }

    // =====================================================================
    // Money movement (all inside DB transactions with row locks)
    // =====================================================================
    private static String changeBalance(String accountNumber, BigDecimal amount, boolean deposit, String description)
            throws SQLException {
        con.setAutoCommit(false);
        try {
            Account acc = lockAccount(accountNumber);
            if (acc == null) {
                throw new IllegalStateException("Account not found.");
            }
            if (!"active".equals(acc.status)) {
                throw new IllegalStateException("This account is not active.");
            }
            if (!deposit && acc.balance.compareTo(amount) < 0) {
                throw new IllegalStateException("Insufficient balance.");
            }

            BigDecimal newBalance = deposit ? acc.balance.add(amount) : acc.balance.subtract(amount);
            updateBalance(acc.id, newBalance);
            recordTransaction(acc.id, deposit ? "deposit" : "withdrawal", amount, newBalance, null, description);

            con.commit();
            return (deposit ? "Deposit successful." : "Withdrawal successful.")
                    + "\nNew balance: Rs. " + newBalance.toPlainString();
        } catch (SQLException | RuntimeException e) {
            con.rollback();
            throw e;
        } finally {
            con.setAutoCommit(true);
        }
    }

    private static String transfer(String fromNo, String toNo, BigDecimal amount, String description)
            throws SQLException {
        if (fromNo.equals(toNo)) {
            throw new IllegalArgumentException("Source and destination cannot be the same.");
        }

        con.setAutoCommit(false);
        try {
            // Lock both accounts in id order so two transfers can never deadlock
            ArrayList<Account> pair = new ArrayList<>();
            try (PreparedStatement ps = con.prepareStatement(
                    "SELECT id, account_number, balance, status FROM accounts " +
                    "WHERE account_number IN (?, ?) ORDER BY id FOR UPDATE")) {
                ps.setString(1, fromNo);
                ps.setString(2, toNo);
                try (ResultSet rs = ps.executeQuery()) {
                    while (rs.next()) {
                        pair.add(readAccount(rs));
                    }
                }
            }
            if (pair.size() != 2) {
                throw new IllegalStateException("One of the account numbers was not found.");
            }

            Account src = pair.get(0).number.equals(fromNo) ? pair.get(0) : pair.get(1);
            Account dst = (src == pair.get(0)) ? pair.get(1) : pair.get(0);

            if (!"active".equals(src.status) || !"active".equals(dst.status)) {
                throw new IllegalStateException("Both accounts must be active.");
            }
            if (src.balance.compareTo(amount) < 0) {
                throw new IllegalStateException("Insufficient balance for this transfer.");
            }

            BigDecimal srcNew = src.balance.subtract(amount);
            BigDecimal dstNew = dst.balance.add(amount);

            updateBalance(src.id, srcNew);
            updateBalance(dst.id, dstNew);
            recordTransaction(src.id, "transfer_out", amount, srcNew, dst.id, description);
            recordTransaction(dst.id, "transfer_in", amount, dstNew, src.id, description);

            con.commit();
            return "Transfer successful.\nYour new balance: Rs. " + srcNew.toPlainString();
        } catch (SQLException | RuntimeException e) {
            con.rollback();
            throw e;
        } finally {
            con.setAutoCommit(true);
        }
    }

    private static Account readAccount(ResultSet rs) throws SQLException {
        return new Account(rs.getLong("id"), rs.getString("account_number"),
                rs.getBigDecimal("balance"), rs.getString("status"));
    }

    private static Account lockAccount(String accountNumber) throws SQLException {
        try (PreparedStatement ps = con.prepareStatement(
                "SELECT id, account_number, balance, status FROM accounts WHERE account_number = ? FOR UPDATE")) {
            ps.setString(1, accountNumber);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() ? readAccount(rs) : null;
            }
        }
    }

    private static void updateBalance(long accountId, BigDecimal newBalance) throws SQLException {
        try (PreparedStatement ps = con.prepareStatement("UPDATE accounts SET balance = ? WHERE id = ?")) {
            ps.setBigDecimal(1, newBalance);
            ps.setLong(2, accountId);
            ps.executeUpdate();
        }
    }

    private static void recordTransaction(long accountId, String type, BigDecimal amount,
                                          BigDecimal balanceAfter, Long relatedId, String description)
            throws SQLException {
        try (PreparedStatement ps = con.prepareStatement(
                "INSERT INTO transactions (account_id, related_account_id, type, amount, balance_after, description) " +
                "VALUES (?, ?, ?, ?, ?, ?)")) {
            ps.setLong(1, accountId);
            if (relatedId == null) {
                ps.setNull(2, Types.INTEGER);
            } else {
                ps.setLong(2, relatedId);
            }
            ps.setString(3, type);
            ps.setBigDecimal(4, amount);
            ps.setBigDecimal(5, balanceAfter);
            ps.setString(6, description.length() > 255 ? description.substring(0, 255) : description);
            ps.executeUpdate();
        }
    }

    /** Amount must be greater than 0 with at most 2 decimals (ASCII digits only). */
    private static BigDecimal parseAmount(String text) {
        BigDecimal amount;
        try {
            amount = new BigDecimal(text.trim());
        } catch (NumberFormatException e) {
            throw new IllegalArgumentException("Enter a valid amount.");
        }
        if (amount.signum() <= 0 || amount.scale() > 2) {
            throw new IllegalArgumentException("Amount must be greater than 0 with at most 2 decimals.");
        }
        return amount;
    }

    // =====================================================================
    // Loading data for the screen
    // =====================================================================
    private void refreshAll() {
        try {
            loadStats();
            loadAccounts();
            loadTransactions();
        } catch (SQLException e) {
            showError("Could not load data: " + e.getMessage());
        }
    }

    private void loadStats() throws SQLException {
        String sql = "SELECT (SELECT COUNT(*) FROM customers), " +
                     "(SELECT COUNT(*) FROM accounts WHERE status = 'active'), " +
                     "(SELECT COALESCE(SUM(balance), 0) FROM accounts), " +
                     "(SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE())";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            if (rs.next()) {
                statCustomers.setText(String.valueOf(rs.getLong(1)));
                statAccounts.setText(String.valueOf(rs.getLong(2)));
                statDeposits.setText("Rs. " + rs.getBigDecimal(3).toPlainString());
                statToday.setText(String.valueOf(rs.getLong(4)));
            }
        }
    }

    private void loadAccounts() throws SQLException {
        accountsModel.setRowCount(0);
        String sql = "SELECT a.account_number, c.full_name, a.account_type, a.balance, a.status " +
                     "FROM accounts a JOIN customers c ON c.id = a.customer_id ORDER BY a.id";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                accountsModel.addRow(new Object[]{
                        rs.getString("account_number"),
                        rs.getString("full_name"),
                        capitalize(rs.getString("account_type")),
                        "Rs. " + rs.getBigDecimal("balance").toPlainString(),
                        capitalize(rs.getString("status"))
                });
            }
        }
    }

    private void loadTransactions() throws SQLException {
        txnModel.setRowCount(0);
        String sql = "SELECT t.created_at, a.account_number, t.type, t.amount, t.balance_after, t.description " +
                     "FROM transactions t JOIN accounts a ON a.id = t.account_id " +
                     "ORDER BY t.id DESC LIMIT 100";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                String type = rs.getString("type");
                boolean credit = type.equals("deposit") || type.equals("transfer_in");
                txnModel.addRow(new Object[]{
                        String.valueOf(rs.getTimestamp("created_at")),
                        rs.getString("account_number"),
                        typeLabel(type),
                        (credit ? "+" : "-") + "Rs. " + rs.getBigDecimal("amount").toPlainString(),
                        "Rs. " + rs.getBigDecimal("balance_after").toPlainString(),
                        rs.getString("description")
                });
            }
        }
    }

    // =====================================================================
    // Small UI and text helpers
    // =====================================================================
    private static JButton styledButton(String text, boolean primary) {
        JButton button = new JButton(text);
        button.setFont(FONT_BOLD);
        button.setFocusPainted(false);
        button.setOpaque(true);
        button.setCursor(Cursor.getPredefinedCursor(Cursor.HAND_CURSOR));
        button.setBorder(BorderFactory.createEmptyBorder(9, 18, 9, 18));
        if (primary) {
            button.setBackground(NAVY);
            button.setForeground(Color.WHITE);
        } else {
            button.setBackground(Color.WHITE);
            button.setForeground(NAVY);
        }
        return button;
    }

    private static JTable styledTable(DefaultTableModel model) {
        JTable table = new JTable(model);
        table.setFont(FONT);
        table.setRowHeight(28);
        table.setShowVerticalLines(false);
        table.setGridColor(new Color(0xE3, 0xE8, 0xF0));
        table.setSelectionMode(ListSelectionModel.SINGLE_SELECTION);
        table.setSelectionBackground(SELECTION);
        table.setSelectionForeground(TEXT);

        JTableHeader header = table.getTableHeader();
        header.setFont(FONT_BOLD);
        header.setBackground(new Color(0xF8, 0xFA, 0xFC));
        header.setForeground(MUTED);
        return table;
    }

    private static String typeLabel(String type) {
        return switch (type) {
            case "deposit"      -> "Deposit";
            case "withdrawal"   -> "Withdrawal";
            case "transfer_in"  -> "Transfer in";
            case "transfer_out" -> "Transfer out";
            default             -> type;
        };
    }

    private static String capitalize(String text) {
        if (text == null || text.isEmpty()) {
            return "";
        }
        return Character.toUpperCase(text.charAt(0)) + text.substring(1);
    }
}
