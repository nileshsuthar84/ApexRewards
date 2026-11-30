<?php
require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $checkStmt->execute([':email' => $email]);
            
            if ($checkStmt->fetch()) {
                $error = 'This email is already registered. Please log in.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                
                $insertStmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, phone, password, role, points_balance)
                    VALUES (:full_name, :email, :phone, :password, 'customer', 0)
                ");
                $insertStmt->execute([
                    ':full_name' => $full_name,
                    ':email'     => $email,
                    ':phone'     => $phone,
                    ':password'  => $hashedPassword
                ]);

                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['role'] = 'customer';
                $_SESSION['full_name'] = $full_name;

                set_flash('success', 'Account created successfully! Welcome to ApexRewards.');
                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Registration failed: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/partials/header.php';
?>

<div style="max-width: 480px; margin: 2.5rem auto;">
    <div class="card" style="background: rgba(17, 24, 39, 0.85); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 14px; padding: 2.2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        <h2 style="font-size: 1.6rem; font-weight: 700; color: #fff; margin-bottom: 0.5rem; text-align: center;">Join ApexRewards</h2>
        <p style="color: #94a3b8; font-size: 0.9rem; margin-bottom: 1.5rem; text-align: center;">Verify product box codes and redeem direct rewards</p>

        <?php if (!empty($error)): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #fca5a5; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1.25rem; font-size: 0.9rem;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div style="margin-bottom: 1.1rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.4rem;">Full Name *</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" placeholder="e.g. Parth Darji" required style="width: 100%; padding: 0.75rem 1rem; background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; color: #fff; outline: none;">
            </div>

            <div style="margin-bottom: 1.1rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.4rem;">Email Address *</label>
                <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="name@example.com" required style="width: 100%; padding: 0.75rem 1rem; background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; color: #fff; outline: none;">
            </div>

            <div style="margin-bottom: 1.1rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.4rem;">Phone Number (Optional)</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="+91 98765 43210" style="width: 100%; padding: 0.75rem 1rem; background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; color: #fff; outline: none;">
            </div>

            <div style="margin-bottom: 1.1rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.4rem;">Password (Min 6 chars) *</label>
                <input type="password" name="password" placeholder="••••••••" required style="width: 100%; padding: 0.75rem 1rem; background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; color: #fff; outline: none;">
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.4rem;">Confirm Password *</label>
                <input type="password" name="confirm_password" placeholder="••••••••" required style="width: 100%; padding: 0.75rem 1rem; background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; color: #fff; outline: none;">
            </div>

            <button type="submit" class="btn" style="width: 100%; padding: 0.85rem; background: #0d9488; color: #fff; font-weight: 600; border: none; border-radius: 8px; cursor: pointer; transition: 0.2s;">Create Account</button>
        </form>

        <div style="margin-top: 1.5rem; text-align: center; font-size: 0.9rem; color: #94a3b8;">
            Already have an account? <a href="login.php" style="color: #14b8a6; text-decoration: none; font-weight: 600;">Sign in here</a>
        </div>
    </div>
</div>

<?php
if (file_exists(__DIR__ . '/partials/footer.php')) {
    require_once __DIR__ . '/partials/footer.php';
}
?>