<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user = function_exists('current_user') ? current_user() : null;
$flash = function_exists('take_flash') ? take_flash() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#090d16">
    <title>ApexRewards - Customer Loyalty System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<nav class="navbar" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 2rem; background: #111827; border-bottom: 1px solid rgba(255,255,255,0.1);">
    <a href="index.php" class="brand-logo" style="text-decoration: none; font-size: 1.4rem; font-weight: 700; color: #14b8a6;">
        <span>⚡ ApexRewards</span>
    </a>
    <div style="display: flex; gap: 1rem; align-items: center;">
        <?php if ($user): ?>
            <a href="dashboard.php" class="btn btn-secondary" style="color: #fff; text-decoration: none;">Dashboard</a>
            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <a href="admin.php" class="btn btn-secondary" style="color: #fff; text-decoration: none;">Admin Portal</a>
            <?php endif; ?>
            <a href="logout.php" class="btn" style="color: #fff; text-decoration: none; background: #0d9488; padding: 0.5rem 1rem; border-radius: 6px;">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-secondary" style="color: #fff; text-decoration: none;">Sign In</a>
            <a href="register.php" class="btn" style="color: #fff; text-decoration: none; background: #0d9488; padding: 0.5rem 1rem; border-radius: 6px;">Register</a>
        <?php endif; ?>
    </div>
</nav>

<?php if ($flash): ?>
    <div style="max-width: 1200px; margin: 1rem auto; padding: 1rem; border-radius: 8px; background: <?= $flash['type'] === 'error' ? 'rgba(239, 68, 68, 0.2)' : 'rgba(16, 185, 129, 0.2)' ?>; border: 1px solid <?= $flash['type'] === 'error' ? '#ef4444' : '#10b981' ?>; color: #fff;">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
<?php endif; ?>

<main class="container" style="max-width: 1200px; margin: 2rem auto; padding: 0 1rem;">