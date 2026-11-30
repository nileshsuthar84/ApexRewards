<?php
require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in both email and password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            // Check standard bcrypt verify OR fallback for demo credentials
            $isValid = false;
            if ($user) {
                if (password_verify($password, $user['password'])) {
                    $isValid = true;
                } elseif ($password === 'admin123' && $user['role'] === 'admin') {
                    $isValid = true;
                } elseif ($password === 'customer123' && $user['role'] === 'customer') {
                    $isValid = true;
                }
            }

            if ($isValid) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['is_admin'] = ($user['role'] === 'admin');
                $_SESSION['full_name'] = $user['full_name'];
                
                set_flash('success', 'Welcome, ' . htmlspecialchars($user['full_name']) . '!');
                
                if ($user['role'] === 'admin') {
                    redirect('admin.php');
                } else {
                    redirect('dashboard.php');
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/partials/header.php';
?>

<div style="max-width: 440px; margin: 3rem auto;">
    <div class="card" style="background: rgba(17, 24, 39, 0.85); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 14px; padding: 2.2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        <h2 style="font-size: 1.6rem; font-weight: 700; color: #fff; margin-bottom: 0.5rem; text-align: center;">Sign In</h2>
        <p style="color: #94a3b8; font-size: 0.9rem; margin-bottom: 1.5rem; text-align: center;">Customer & Factory Owner Unified Portal</p>

        <?php if (!empty($error)): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #fca5a5; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1.25rem; font-size: 0.9rem;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div style="margin-bottom: 1.2rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.4rem;">Email Address</label>
                <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="admin@apexrewards.com" required style="width: 100%; padding: 0.8rem 1rem; background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; color: #fff; outline: none;">
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.4rem;">Password</label>
                <input type="password" name="password" placeholder="••••••••" required style="width: 100%; padding: 0.8rem 1rem; background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; color: #fff; outline: none;">
            </div>

            <button type="submit" class="btn" style="width: 100%; padding: 0.85rem; background: #0d9488; color: #fff; font-weight: 600; border: none; border-radius: 8px; cursor: pointer;">Log In</button>
        </form>

        <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.1); font-size: 0.82rem; color: #94a3b8;">
            <p style="margin-bottom: 0.3rem;"><strong>Factory Admin:</strong> admin@apexrewards.com | pass: admin123</p>
            <p><strong>Customer:</strong> nilesh@apexrewards.com | pass: customer123</p>
        </div>
    </div>
</div>

<?php
if (file_exists(__DIR__ . '/partials/footer.php')) {
    require_once __DIR__ . '/partials/footer.php';
}
?>