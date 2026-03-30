<?php
// licensing.php - Licensing Information Page
// Enock Made this site!

// Include configuration file
require_once __DIR__ . '/includes/config.php';

// Include header file
include __DIR__ . '/includes/header.php';
?>

<!-- Licensing Content Section -->
<section class="container" style="padding: 60px 20px; max-width: 800px;">
    
    <!-- Page Title -->
    <h1 style="margin-bottom: 30px;">Licensing</h1>
    
    <!-- Introduction -->
    <p style="margin-bottom: 30px;">This page outlines the licensing terms for the content, code, and assets used on FundiTZ.</p>
    
    <!-- Content -->
    <div class="policy-content" style="line-height: 1.8;">
        
        <!-- Section 1: Copyright -->
        <h3>1. Copyright</h3>
        <p>&copy; <?php echo date('Y'); ?> FundiTZ. All rights reserved.</p>
        <p>All content, design, and code on this website are the property of FundiTZ unless otherwise stated. Unauthorized reproduction or distribution is strictly prohibited.</p>
        
        <!-- Section 2: Open Source Libraries -->
        <h3>2. Open Source Libraries</h3>
        <p>We use the following open source libraries and assets:</p>
        <ul>
            <li><strong>Font Awesome:</strong> Used for icons. Licensed under CC BY 4.0.</li>
            <li><strong>Google Fonts:</strong> Inter font family. Licensed under the Open Font License.</li>
        </ul>
        
        <!-- Section 3: User Content License -->
        <h3>3. User Content License</h3>
        <p>By posting content to FundiTZ (e.g., technician profiles, reviews), you grant us a non-exclusive, worldwide, royalty-free license to use, modify, publicly display, and reproduce such content on our platform.</p>
        
        <!-- Section 4: Commercial Use -->
        <h3>4. Commercial Use</h3>
        <p>Technicians listed on FundiTZ are independent contractors. FundiTZ provides the platform for connection but does not employ these technicians directly. Service agreements are between the customer and the technician.</p>
        
    </div>

</section>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
