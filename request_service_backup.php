<?php
// request_service.php - Page for customers to request a service
// Enock Made this site!

// Include configuration file
require_once __DIR__ . '/includes/config.php';

// Include header file
include __DIR__ . '/includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Get technician ID from URL if provided
$tech_id = isset($_GET['tech_id']) ? (int)$_GET['tech_id'] : null;
$tech_name = '';

// If tech_id is provided, fetch their name
if ($tech_id) {
    $stmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $stmt->execute([$tech_id]);
    $tech = $stmt->fetch();
    if ($tech) {
        $tech_name = $tech['name'];
    }
}

// Handle form submission
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect form data
    $category = $_POST['category'];
    $description = $_POST['description'];
    $location = $_POST['location'];
    
    // Insert into service_requests table
    $stmt = $pdo->prepare('INSERT INTO service_requests (customer_id, technician_id, category, description, location, status) VALUES (?, ?, ?, ?, ?, ?)');
    if ($stmt->execute([$_SESSION['user_id'], $tech_id, $category, $description, $location, 'open'])) {
        $success = true;
    }
}
?>

<!-- Request Service Content -->
<section class="container" style="padding: 60px 20px; max-width: 600px;">
    
    <!-- Page Title -->
    <h2 class="text-center" style="margin-bottom: 30px;">Request a Service</h2>
    
    <?php if ($success): ?>
        <!-- Success Message -->
        <div style="text-align: center; padding: 40px; background: #fff; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
            <i class="fas fa-check-circle" style="font-size: 4rem; color: var(--accent-color); margin-bottom: 20px;"></i>
            <h3>Request Sent!</h3>
            <p>Your service request has been submitted successfully.</p>
            <a href="<?php echo BASE_URL; ?>/index.php" class="btn" style="margin-top: 20px;">Return Home</a>
        </div>
    <?php else: ?>
        <!-- Request Form -->
        <div style="background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
            
            <?php if ($tech_name): ?>
                <div style="background: #f0f9ff; padding: 15px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid var(--primary-color);">
                    You are requesting service from <strong><?php echo htmlspecialchars($tech_name); ?></strong>.
                </div>
            <?php endif; ?>
            
            <form method="post">
                
                <!-- Category Input -->
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="category" style="display: block; margin-bottom: 8px; font-weight: 500;">Service Category</label>
                    <select id="category" name="category" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="">Select a category...</option>
                        <option value="Plumbing">Plumbing</option>
                        <option value="Electrical">Electrical</option>
                        <option value="Carpentry">Carpentry</option>
                        <option value="Cleaning">Cleaning</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <!-- Location Input -->
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="location" style="display: block; margin-bottom: 8px; font-weight: 500;">Location</label>
                    <input id="location" name="location" required placeholder="Where is the service needed?">
                </div>
                
                <!-- Description Input -->
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="description" style="display: block; margin-bottom: 8px; font-weight: 500;">Description</label>
                    <textarea id="description" name="description" rows="4" required placeholder="Describe the issue in detail..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit;"></textarea>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn" style="width: 100%;">Submit Request</button>
                
            </form>
        </div>
    <?php endif; ?>

</section>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
