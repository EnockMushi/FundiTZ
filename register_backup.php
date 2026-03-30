<?php
// register.php - User Registration Page
// Enock Made this site!

// Include configuration file
require_once __DIR__ . '/includes/config.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize inputs
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    
    // Validate role selection
    $role = in_array($_POST['role'], ['technician','customer']) ? $_POST['role'] : 'customer';

    // Basic validation
    if ($name && $password) {
        // Hash the password for security
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Prepare SQL to insert new user
        $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password, role, language) VALUES (?, ?, ?, ?, ?, ?)');
        
        try {
            // Execute the insertion
            $stmt->execute([$name, $email, $phone, $hash, $role, $_SESSION['lang'] ?? 'sw']);
            
            // Get the new user's ID
            $user_id = $pdo->lastInsertId();
            
            // If the user is a technician, create a corresponding record in technician_details
            if ($role === 'technician') {
                // Insert technician details with 'pending' status
                $pdo->prepare('INSERT INTO technician_details (user_id, category, location, status) VALUES (?, ?, ?, ?)')->execute([$user_id, $_POST['category'] ?? '', $_POST['location'] ?? '', 'pending']);
            }
            
            // Redirect to login page with success message
            header('Location: ' . BASE_URL . '/login.php?registered=1');
            exit;
            
        } catch (PDOException $e) {
            // Handle database errors (e.g., duplicate email)
            $error = 'Unable to register: ' . $e->getMessage();
        }
    } else {
        // Handle validation errors
        $error = 'Please provide all required fields.';
    }
}

// Include header file
include __DIR__ . '/includes/header.php';
?>

<!-- Registration Section -->
<section class="container" style="padding: 60px 20px;">
    
    <!-- Registration Card -->
    <div style="background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); width: 100%; max-width: 600px; margin: 0 auto;">
        
        <!-- Page Title -->
        <h2 class="text-center" style="margin-bottom: 30px; color: var(--primary-color);">
            <i class="fas fa-user-plus"></i> <?php echo t('register'); ?>
        </h2>
        
        <!-- Error Message Display -->
        <?php if (!empty($error)): ?>
            <div style="background-color: #ffebee; color: var(--danger-color); padding: 15px; border-radius: 4px; margin-bottom: 20px; text-align: center;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Registration Form -->
        <form method="post" enctype="multipart/form-data">
            
            <!-- Full Name Input -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="name" style="display: block; margin-bottom: 8px; font-weight: 500;">Full Name</label>
                <input id="name" name="name" required placeholder="John Doe">
            </div>
            
            <!-- Email Input -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="email" style="display: block; margin-bottom: 8px; font-weight: 500;">Email Address</label>
                <input id="email" name="email" type="email" placeholder="john@example.com">
            </div>
            
            <!-- Phone Input -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="phone" style="display: block; margin-bottom: 8px; font-weight: 500;">Phone Number</label>
                <input id="phone" name="phone" placeholder="+255...">
            </div>
            
            <!-- Password Input -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="password" style="display: block; margin-bottom: 8px; font-weight: 500;">Password</label>
                <input id="password" name="password" type="password" required placeholder="Create a strong password">
            </div>
            
            <!-- Role Selection -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="role" style="display: block; margin-bottom: 8px; font-weight: 500;">I want to join as a:</label>
                <select id="role" name="role" onchange="toggleTechFields(this.value)">
                    <option value="customer">Customer (I want to hire)</option>
                    <option value="technician">Technician (I want to work)</option>
                </select>
            </div>
            
            <!-- Technician Specific Fields (Hidden by default via JS if needed, but here simplified) -->
            <div id="tech-fields" style="display:none; padding: 20px; background-color: #f9f9f9; border-radius: 8px; margin-bottom: 20px;">
                <h4 style="margin-bottom: 15px; color: var(--primary-color);">Professional Details</h4>
                
                <!-- Category Input -->
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="category" style="display: block; margin-bottom: 8px; font-weight: 500;">Category (e.g., Plumber, Electrician)</label>
                    <input id="category" name="category" placeholder="What is your specialization?">
                </div>
                
                <!-- Location Input -->
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="location" style="display: block; margin-bottom: 8px; font-weight: 500;">Location</label>
                    <input id="location" name="location" placeholder="Where are you based?">
                </div>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="btn" style="width: 100%; padding: 12px; font-size: 1rem; margin-top: 10px;">
                <?php echo t('register'); ?>
            </button>
            
        </form>
        
        <!-- Login Link -->
        <div class="text-center" style="margin-top: 20px; font-size: 0.9rem;">
            <p>Already have an account? <a href="<?php echo BASE_URL; ?>/login.php" style="color: var(--primary-color); font-weight: 600;">Login here</a></p>
        </div>
        
    </div>
</section>

<!-- JavaScript to toggle technician fields -->
<script>
function toggleTechFields(role) {
    const techFields = document.getElementById('tech-fields');
    if (role === 'technician') {
        techFields.style.display = 'block';
    } else {
        techFields.style.display = 'none';
    }
}
</script>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
