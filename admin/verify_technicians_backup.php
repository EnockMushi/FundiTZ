<?php
// verify_technicians.php - Admin page to verify technicians
// Enock Made this site!

// Include configuration and mailer
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/mailer.php';

// Include header (adjust path as this is in admin folder)
// We need to be careful with paths here. 
// Since header.php uses BASE_URL, it should work fine if included correctly.
// But header.php assumes it's in includes/ relative to root, which is fine.
include __DIR__ . '/../includes/header.php';

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect to login if not admin
    echo "<script>window.location.href='" . BASE_URL . "/login.php';</script>";
    exit;
}

// Handle approval/rejection actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['user_id'])) {
    $action = $_POST['action'];
    $user_id = (int)$_POST['user_id'];
    
    // Determine new status
    $status = $action === 'approve' ? 'approved' : 'rejected';
    
    // Update technician_details status
    $stmt = $pdo->prepare('UPDATE technician_details SET status = ? WHERE user_id = ?');
    $stmt->execute([$status, $user_id]);
    
    // Update users table verified status
    $verifiedValue = $action === 'approve' ? 1 : 0;
    $pdo->prepare('UPDATE users SET verified = ? WHERE id = ?')->execute([$verifiedValue, $user_id]);

    // Fetch user email to send notification
    $u = $pdo->prepare('SELECT email, name FROM users WHERE id = ? LIMIT 1');
    $u->execute([$user_id]);
    $user = $u->fetch();
    
    // Send email notification
    if ($user) {
        $subject = $action === 'approve' ? 'Fundi Profile Approved' : 'Fundi Profile Rejected';
        $body = '<p>Hi ' . htmlspecialchars($user['name']) . ',</p>';
        if ($action === 'approve') {
            $body .= '<p>Your registration as a fundi has been approved. Congratulations — you are now visible to customers on FUNDI TZ.</p>';
        } else {
            $body .= '<p>We are sorry — your application was rejected. Please review your uploaded documents and try again.</p>';
        }
        $body .= '<p>Regards,<br>FUNDI TZ Team</p>';
        
        // Use mailer function (assuming it's defined in mailer.php)
        if (function_exists('send_mail')) {
            send_mail($user['email'], $user['name'], $subject, $body);
        }
    }
    
    // Show success message
    $message = "Technician " . ($action === 'approve' ? 'approved' : 'rejected') . " successfully.";
}

// Fetch pending technicians
$stmt = $pdo->query("SELECT td.*, u.email, u.name FROM technician_details td JOIN users u ON u.id = td.user_id WHERE td.status = 'pending'");
$pendings = $stmt->fetchAll();
?>

<!-- Admin Verification Section -->
<section class="container" style="padding: 60px 20px;">
    
    <!-- Page Header -->
    <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
        <h1>Admin Dashboard</h1>
        <span class="badge" style="background: var(--primary-color);">Admin Access</span>
    </div>
    
    <!-- Message Display -->
    <?php if (isset($message)): ?>
        <div style="background: #e8f5e9; color: #2e7d32; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <!-- Pending Requests List -->
    <h2 style="margin-bottom: 20px;">Pending Verifications (<?php echo count($pendings); ?>)</h2>
    
    <?php if (count($pendings) > 0): ?>
        <div class="tech-grid">
            <?php foreach ($pendings as $p): ?>
                <!-- Verification Card -->
                <div class="tech-card">
                    <div class="tech-info">
                        <!-- Applicant Name -->
                        <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                        <p class="text-muted"><?php echo htmlspecialchars($p['email']); ?></p>
                        
                        <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0;">
                        
                        <!-- Details -->
                        <p><strong>Category:</strong> <?php echo htmlspecialchars($p['category']); ?></p>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($p['location']); ?></p>
                        
                        <!-- ID Document Link -->
                        <?php if (!empty($p['id_doc'])): ?>
                            <div style="margin: 15px 0;">
                                <a target="_blank" href="<?php echo BASE_URL; ?>/assets/uploads/<?php echo htmlspecialchars($p['id_doc']); ?>" class="btn btn-outline btn-sm">
                                    <i class="fas fa-file-alt"></i> View ID Document
                                </a>
                            </div>
                        <?php else: ?>
                            <p style="color: var(--danger-color);">No ID uploaded</p>
                        <?php endif; ?>
                        
                        <!-- Action Buttons -->
                        <form method="post" style="display: flex; gap: 10px; margin-top: 20px;">
                            <input type="hidden" name="user_id" value="<?php echo $p['user_id']; ?>">
                            
                            <button name="action" value="approve" class="btn btn-sm" style="background-color: var(--accent-color); flex: 1;">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            
                            <button name="action" value="reject" class="btn btn-sm" style="background-color: var(--danger-color); flex: 1;">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <!-- Empty State -->
        <div style="padding: 40px; background: #f9f9f9; text-align: center; border-radius: 8px;">
            <p>No pending verification requests at the moment.</p>
        </div>
    <?php endif; ?>

</section>

<?php 
// Include footer file
include __DIR__ . '/../includes/footer.php'; 
// Enock Made this site!
?>
