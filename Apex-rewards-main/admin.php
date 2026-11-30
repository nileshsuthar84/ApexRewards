<?php
// =============================================================================
// ApexRewards - Factory Owner & Admin Monitoring Portal
// Assignment: Customer Loyalty Rewards System
// =============================================================================

require_once __DIR__ . '/config.php';
require_admin();

$user = current_user();
$error = '';
$success = '';

// -----------------------------------------------------------------------------
// 1. Handle New Batch & Box Code Generation (Owner Feature)
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_batch') {
    $batch_number   = trim($_POST['batch_number'] ?? '');
    $product_name   = trim($_POST['product_name'] ?? '');
    $units_count    = (int)($_POST['units_count'] ?? 0);
    $points_per_box = (int)($_POST['points_per_box'] ?? 50);

    if (empty($batch_number) || empty($product_name) || $units_count <= 0) {
        $error = 'Please enter a valid batch code, product name, and positive quantity.';
    } else {
        try {
            $pdo->beginTransaction();

            $batchStmt = $pdo->prepare("INSERT INTO product_batches (batch_number, product_name, units_count, points_per_box, created_by) 
                                        VALUES (:bnum, :pname, :units, :pts, :uid)");
            $batchStmt->execute([
                ':bnum'  => $batch_number,
                ':pname' => $product_name,
                ':units' => $units_count,
                ':pts'   => $points_per_box,
                ':uid'   => $user['id']
            ]);
            $batch_id = $pdo->lastInsertId();

            $codeStmt = $pdo->prepare("INSERT INTO voucher_codes (batch_id, code_hash, masked_code, is_redeemed) 
                                       VALUES (:bid, :hash, :masked, 0)");

            for ($i = 1; $i <= $units_count; $i++) {
                $rawCode = strtoupper(substr($batch_number, 0, 4) . '-' . bin2hex(random_bytes(2)) . '-' . str_pad($i, 4, '0', STR_PAD_LEFT));
                $codeHash = hash('sha256', $rawCode);
                $masked = substr($rawCode, 0, 4) . '-****-' . substr($rawCode, -4);

                $codeStmt->execute([
                    ':bid'    => $batch_id,
                    ':hash'   => $codeHash,
                    ':masked' => $masked
                ]);
            }

            $pdo->commit();
            $success = "Successfully registered batch {$batch_number} with {$units_count} secured box voucher codes.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Batch creation error: ' . $e->getMessage();
        }
    }
}

// -----------------------------------------------------------------------------
// 2. Fetch Factory KPIs & Analytics (Fixes Table Not Found issue)
// -----------------------------------------------------------------------------
try {
    $totalBatches = (int)$pdo->query("SELECT COUNT(*) FROM product_batches")->fetchColumn();
    $totalBoxes   = (int)$pdo->query("SELECT COUNT(*) FROM voucher_codes")->fetchColumn();
    $claimedBoxes = (int)$pdo->query("SELECT COUNT(*) FROM voucher_codes WHERE is_redeemed = 1")->fetchColumn();
    $fraudAttempts= (int)$pdo->query("SELECT COUNT(*) FROM redemption_logs WHERE status != 'success'")->fetchColumn();

    $redemptionRate = $totalBoxes > 0 ? round(($claimedBoxes / $totalBoxes) * 100, 1) : 0;

    // Batches Overview
    $batches = $pdo->query("
        SELECT b.*, 
               COUNT(v.id) as total_codes,
               SUM(CASE WHEN v.is_redeemed = 1 THEN 1 ELSE 0 END) as claimed_codes
        FROM product_batches b
        LEFT JOIN voucher_codes v ON b.id = v.batch_id
        GROUP BY b.id
        ORDER BY b.created_at DESC
    ")->fetchAll();

    // Live Anti-Fraud & Redemption Audit Trail
    $logs = $pdo->query("
        SELECT r.*, u.full_name, u.email
        FROM redemption_logs r
        LEFT JOIN users u ON r.user_id = u.id
        ORDER BY r.attempted_at DESC
        LIMIT 15
    ")->fetchAll();
} catch (PDOException $e) {
    die("Database Query Error: " . $e->getMessage());
}

require_once __DIR__ . '/partials/header.php';
?>

<div style="margin-bottom: 2rem;">
    <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff;">Factory Owner Command Center</h1>
    <p style="color: #94a3b8;">Monitor production batches, verify customer redemption rates, and detect fraudulent attempts.</p>
</div>

<?php if ($error): ?>
    <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #fca5a5; padding: 0.8rem 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #6ee7b7; padding: 0.8rem 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<!-- Factory Metrics Overview -->
<div class="stat-grid">
    <div class="stat-box">
        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 600; text-transform: uppercase;">Manufactured Batches</span>
        <div class="number"><?= $totalBatches ?></div>
    </div>
    <div class="stat-box">
        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 600; text-transform: uppercase;">Total Box Codes</span>
        <div class="number"><?= number_format($totalBoxes) ?></div>
    </div>
    <div class="stat-box">
        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 600; text-transform: uppercase;">Redeemed / Verified</span>
        <div class="number" style="color: #14b8a6;"><?= number_format($claimedBoxes) ?> <span style="font-size: 0.9rem; color: #94a3b8;">(<?= $redemptionRate ?>%)</span></div>
    </div>
    <div class="stat-box">
        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 600; text-transform: uppercase;">Anti-Fraud Flags</span>
        <div class="number" style="color: <?= $fraudAttempts > 0 ? '#f87171' : '#14b8a6' ?>;"><?= $fraudAttempts ?></div>
    </div>
</div>

<!-- Generate New Production Batch -->
<div class="card" style="margin-top: 2rem;">
    <h3 style="font-size: 1.25rem; margin-bottom: 0.4rem; color: #fff;">Generate Production Batch & Codes</h3>
    <p style="margin-bottom: 1.2rem; font-size: 0.9rem; color: #94a3b8;">Create a unique lot of physical box vouchers with cryptographic SHA-256 hashes.</p>

    <form method="POST" action="admin.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: flex-end;">
        <input type="hidden" name="action" value="generate_batch">
        <div>
            <label style="display: block; font-size: 0.8rem; color: #cbd5e1; margin-bottom: 0.3rem;">Batch Identifier</label>
            <input type="text" name="batch_number" placeholder="e.g. BATCH-2026-DEC" required style="width: 100%;">
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; color: #cbd5e1; margin-bottom: 0.3rem;">Product Name</label>
            <input type="text" name="product_name" placeholder="e.g. Smart Wireless Unit" required style="width: 100%;">
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; color: #cbd5e1; margin-bottom: 0.3rem;">Quantity (Boxes)</label>
            <input type="number" name="units_count" min="1" max="500" value="50" required style="width: 100%;">
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; color: #cbd5e1; margin-bottom: 0.3rem;">Reward Pts/Box</label>
            <input type="number" name="points_per_box" min="10" max="500" value="50" required style="width: 100%;">
        </div>
        <div>
            <button type="submit" class="btn" style="width: 100%;">Generate Lot</button>
        </div>
    </form>
</div>

<!-- Active Batches Table -->
<div class="card" style="margin-top: 2rem;">
    <h3 style="font-size: 1.2rem; margin-bottom: 1rem; color: #fff;">Packaging Batches Overview</h3>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
            <thead>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); color: #94a3b8;">
                    <th style="padding: 0.75rem;">Batch #</th>
                    <th style="padding: 0.75rem;">Product</th>
                    <th style="padding: 0.75rem;">Total Boxes</th>
                    <th style="padding: 0.75rem;">Claimed</th>
                    <th style="padding: 0.75rem;">Points / Unit</th>
                    <th style="padding: 0.75rem;">Created</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($batches)): ?>
                    <tr><td colspan="6" style="padding: 1rem; color: #64748b;">No batches created yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($batches as $b): ?>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); color: #cbd5e1;">
                            <td style="padding: 0.75rem; font-weight: 600; color: #14b8a6;"><?= htmlspecialchars($b['batch_number']) ?></td>
                            <td style="padding: 0.75rem;"><?= htmlspecialchars($b['product_name']) ?></td>
                            <td style="padding: 0.75rem;"><?= number_format($b['units_count']) ?></td>
                            <td style="padding: 0.75rem;"><?= (int)$b['claimed_codes'] ?> / <?= (int)$b['total_codes'] ?></td>
                            <td style="padding: 0.75rem;"><?= (int)$b['points_per_box'] ?> Pts</td>
                            <td style="padding: 0.75rem;"><?= date('d M Y', strtotime($b['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Anti-Fraud Audit Trail -->
<div class="card" style="margin-top: 2rem;">
    <h3 style="font-size: 1.2rem; margin-bottom: 1rem; color: #fff;">Real-Time Redemption & Anti-Fraud Logs</h3>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
            <thead>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); color: #94a3b8;">
                    <th style="padding: 0.6rem;">Time</th>
                    <th style="padding: 0.6rem;">Customer</th>
                    <th style="padding: 0.6rem;">Attempted Code</th>
                    <th style="padding: 0.6rem;">Verification Status</th>
                    <th style="padding: 0.6rem;">Points</th>
                    <th style="padding: 0.6rem;">IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6" style="padding: 1rem; color: #64748b;">No redemption logs recorded.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $l): ?>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); color: #cbd5e1;">
                            <td style="padding: 0.6rem;"><?= date('d M, h:i A', strtotime($l['attempted_at'])) ?></td>
                            <td style="padding: 0.6rem;"><?= htmlspecialchars($l['full_name'] ?: 'Guest') ?></td>
                            <td style="padding: 0.6rem; font-family: monospace;"><?= htmlspecialchars($l['attempted_code']) ?></td>
                            <td style="padding: 0.6rem;">
                                <?php if ($l['status'] === 'success'): ?>
                                    <span style="color: #34d399; font-weight: 600;">Verified (Claimed)</span>
                                <?php elseif ($l['status'] === 'failed_used'): ?>
                                    <span style="color: #f87171; font-weight: 600;">Blocked (Reused)</span>
                                <?php else: ?>
                                    <span style="color: #fbbf24; font-weight: 600;">Invalid Attempt</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.6rem;"><?= (int)$l['points_awarded'] ?></td>
                            <td style="padding: 0.6rem; color: #94a3b8;"><?= htmlspecialchars($l['ip_address'] ?: '127.0.0.1') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
if (file_exists(__DIR__ . '/partials/footer.php')) {
    require_once __DIR__ . '/partials/footer.php';
}
?>