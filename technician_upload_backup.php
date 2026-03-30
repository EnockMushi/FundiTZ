<?php
// technician_upload.php - Page for technicians to upload ID documents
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

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['id_doc'])) {
    $file = $_FILES['id_doc'];
    
    // Check for upload errors
    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg','jpeg','png','pdf'];
        
        // Validate file type
        if (!in_array(strtolower($ext), $allowed)) {
            $error = 'Invalid file type. Only JPG, PNG, and PDF allowed.';
        } else {
            // Generate unique filename
            $filename = 'id_'.$_SESSION['user_id'].'_'.time().'.'. $ext;
            
            // Ensure upload directory exists
            $uploadDir = __DIR__ . '/assets/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $target = $uploadDir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $target)) {
                // Update database with filename
                $stmt = $pdo->prepare('UPDATE technician_details SET id_doc = ? WHERE user_id = ?');
                $stmt->execute([$filename, $_SESSION['user_id']]);
                
                // Redirect with success message
                header('Location: ' . BASE_URL . '/technician_dashboard.php?uploaded=1');
                exit;
            } else {
                $error = 'Upload failed. Please try again.';
            }
        }
    } else {
        $error = 'Upload error code: ' . $file['error'];
    }
}
?>

<!-- Upload Page Content -->
<section class="container" style="padding: 60px 20px; max-width: 600px;">
    
    <!-- Page Title -->
    <h2 class="text-center" style="margin-bottom: 30px;">Upload Verification Document</h2>
    
    <!-- Upload Form Card -->
    <div style="background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
        
        <!-- Instructions -->
        <p style="margin-bottom: 20px; text-align: center; color: #666;">
            Please upload a clear copy of your National ID, Driving License, or Voter ID to verify your account.
        </p>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div style="background-color: #ffebee; color: var(--danger-color); padding: 15px; border-radius: 4px; margin-bottom: 20px; text-align: center;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Form -->
        <form method="post" enctype="multipart/form-data">
            
            <!-- File Input -->
            <div class="form-group" style="margin-bottom: 20px; text-align: center;">
                <label for="id_doc" class="btn btn-outline" style="cursor: pointer; display: inline-block; width: 100%; padding: 40px 20px; border-style: dashed;">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                    Click to Select File
                </label>
                <input id="id_doc" name="id_doc" type="file" required style="display: none;" onchange="document.getElementById('file-name').textContent = this.files[0].name">
                <div id="file-name" style="margin-top: 10px; font-weight: bold;"></div>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="btn" style="width: 100%;">
                <i class="fas fa-upload"></i> Upload Document
            </button>
            
        </form>
        
        <!-- Back Link -->
        <div class="text-center" style="margin-top: 20px;">
            <a href="<?php echo BASE_URL; ?>/technician_dashboard.php" style="color: #666;">Cancel and Go Back</a>
        </div>
        
    </div>

</section>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
