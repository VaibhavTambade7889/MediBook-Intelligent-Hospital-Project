<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Quick utility to generate password hashes for manual database entry
$password = $_GET['pwd'] ?? '';
$hash = '';

if ($password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Password Hash - Admin Utility</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body style="padding: 3rem; background: var(--bg-main);">
    <div class="glass-card" style="max-width: 600px; margin: 0 auto;">
        <h2>Generate Password Hash</h2>
        <p class="text-muted" style="margin-bottom: 2rem;">Use this utility to generate secure bcrypt hashes for manual SQL database insertion.</p>
        
        <form method="GET" style="margin-bottom: 2rem;">
            <div class="form-group">
                <label>Plaintext Password:</label>
                <input type="text" name="pwd" class="form-control" value="<?php echo htmlspecialchars($password); ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Generate Hash</button>
        </form>

        <?php if ($hash): ?>
            <div style="background: #f8fafc; padding: 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border);">
                <strong>Generated Hash:</strong>
                <pre style="margin-top: 0.5rem; background: #1e293b; color: #fff; padding: 1rem; border-radius: 0.5rem; overflow-x: auto;"><?php echo htmlspecialchars($hash); ?></pre>
                
                <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid var(--border);">
                
                <strong>Example SQL Insert:</strong>
                <pre style="margin-top: 0.5rem; background: #1e293b; color: #fff; padding: 1rem; border-radius: 0.5rem; white-space: pre-wrap; word-break: break-all;">
INSERT INTO users (full_name, email, password, phone, role, is_active)
VALUES ('New Admin', 'admin2@example.com', '<?php echo htmlspecialchars($hash); ?>', '+1234567899', 'admin', true);
                </pre>
            </div>
        <?php
endif; ?>
    </div>
</body>
</html>