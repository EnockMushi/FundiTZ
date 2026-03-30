<?php
// login.php - User Login Page
// Enock Made this site!

// Include configuration file
require_once __DIR__ . '/includes/config.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get email from POST data
    $email = $_POST['email'];
    
    // Get password from POST data
    $password = $_POST['password'];
    
    // Prepare SQL statement to find user by email
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    
    // Execute the statement with the provided email
    $stmt->execute([$email]);
    
    // Fetch the user record
    $user = $stmt->fetch();
    
    // Verify password if user exists
    if ($user && password_verify($password, $user['password'])) {
        // Set session variables for logged-in user
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        
        // Redirect to home page using BASE_URL
        header('Location: ' . BASE_URL . '/index.php');
        exit; // Stop script execution after redirect
    } else {
        // Set error message for invalid credentials
        $error = 'Invalid email or password. Please try again.';
    }
}

// Include header file
include __DIR__ . '/includes/header.php';
?>

<!-- Login Section -->
<section class="container" style="padding: 80px 20px; min-height: 60vh; display: flex; align-items: center; justify-content: center;">
    
    <!-- Login Card -->
    <div style="background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); width: 100%; max-width: 400px;">
        
        <!-- Page Title -->
        <h2 class="text-center" style="margin-bottom: 30px; color: var(--primary-color);">
            <i class="fas fa-sign-in-alt"></i> <?php echo t('login'); ?>
        </h2>
        
        <!-- Error Message Display -->
        <?php if (!empty($error)): ?>
            <div style="background-color: #ffebee; color: var(--danger-color); padding: 15px; border-radius: 4px; margin-bottom: 20px; text-align: center;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Login Form -->
        <form method="post" action="">
            
            <!-- Email Input -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="email" style="display: block; margin-bottom: 8px; font-weight: 500;">Email Address</label>
                <div style="position: relative;">
                    <i class="fas fa-envelope" style="position: absolute; left: 15px; top: 15px; color: #aaa;"></i>
                    <input id="email" name="email" type="email" required placeholder="Enter your email" style="padding-left: 40px;">
                </div>
            </div>
            
            <!-- Password Input -->
            <div class="form-group" style="margin-bottom: 25px;">
                <label for="password" style="display: block; margin-bottom: 8px; font-weight: 500;">Password</label>
                <div style="position: relative;">
                    <i class="fas fa-lock" style="position: absolute; left: 15px; top: 15px; color: #aaa;"></i>
                    <input id="password" name="password" type="password" required placeholder="Enter your password" style="padding-left: 40px;">
                </div>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="btn" style="width: 100%; padding: 12px; font-size: 1rem;">
                <?php echo t('login'); ?>
            </button>
            
        </form>
        
        <!-- Register Link -->
        <div class="text-center" style="margin-top: 20px; font-size: 0.9rem;">
            <p>Don't have an account? <a href="<?php echo BASE_URL; ?>/register.php" style="color: var(--primary-color); font-weight: 600;">Register here</a></p>
        </div>
        
    </div>
</section>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
