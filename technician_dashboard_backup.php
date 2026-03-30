<?php
// technician_dashboard.php - Dashboard for technicians
// Enock Made this site!

// Include configuration file
require_once __DIR__ . '/includes/config.php';

// Include header file
include __DIR__ . '/includes/header.php';

// Check if user is logged in and is a technician
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'technician') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Fetch technician details
$stmt = $pdo->prepare('SELECT * FROM technician_details WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$tech_details = $stmt->fetch();

// If no details found (shouldn't happen if registered correctly), create dummy
if (!$tech_details) {
    $tech_details = ['status' => 'pending', 'category' => 'Not Set', 'location' => 'Not Set'];
}
?>

<!-- Dashboard Section -->
<section class="container" style="padding: 60px 20px;">
    
    <!-- Welcome Message -->
    <div style="margin-bottom: 30px;">
        <h1>Welcome, Technician!</h1>
        <p>Manage your profile and view your status.</p>
    </div>
    
    <!-- Status Card -->
    <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 30px;">
        <h3 style="margin-bottom: 20px;">Profile Status</h3>
        
        <div style="display: flex; align-items: center; gap: 15px;">
            <!-- Status Badge -->
            <span class="badge" style="font-size: 1rem; padding: 8px 16px; background-color: <?php echo $tech_details['status'] === 'approved' ? 'var(--accent-color)' : '#f39c12'; ?>;">
                <?php echo ucfirst($tech_details['status']); ?>
            </span>
            
            <!-- Status Description -->
            <p style="margin: 0;">
                <?php if ($tech_details['status'] === 'approved'): ?>
                    Your profile is live and visible to customers.
                <?php elseif ($tech_details['status'] === 'rejected'): ?>
                    Your profile was rejected. Please update your documents.
                <?php else: ?>
                    Your profile is currently under review.
                <?php endif; ?>
            </p>
        </div>
    </div>
    
    <!-- Actions Grid -->
    <div class="tech-grid">
        
        <!-- Upload ID Card -->
        <div class="tech-card" style="text-align: center; padding: 30px;">
            <i class="fas fa-id-card" style="font-size: 3rem; color: var(--primary-color); margin-bottom: 20px;"></i>
            <h3>Upload ID</h3>
            <p>Verify your identity to get approved.</p>
            <a href="<?php echo BASE_URL; ?>/technician_upload.php" class="btn btn-outline" style="margin-top: 15px;">Upload Document</a>
        </div>
        
        <!-- Edit Profile Card -->
        <div class="tech-card" style="text-align: center; padding: 30px;">
            <i class="fas fa-user-edit" style="font-size: 3rem; color: var(--primary-color); margin-bottom: 20px;"></i>
            <h3>Edit Profile</h3>
            <p>Update your category, location, and bio.</p>
            <button class="btn btn-outline" style="margin-top: 15px;" disabled>Coming Soon</button>
        </div>
        
        <!-- View Requests Card -->
        <div class="tech-card" style="text-align: center; padding: 30px;">
            <i class="fas fa-list-alt" style="font-size: 3rem; color: var(--primary-color); margin-bottom: 20px;"></i>
            <h3>Service Requests</h3>
            <p>View jobs requested by customers.</p>
            <button class="btn btn-outline" style="margin-top: 15px;" disabled>Coming Soon</button>
        </div>
        
    </div>

</section>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
