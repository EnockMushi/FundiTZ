<?php
// privacy_policy.php - Privacy Policy Page
// Enock Made this site!

// Include configuration file
require_once __DIR__ . '/includes/config.php';

// Include header file
include __DIR__ . '/includes/header.php';
?>

<!-- Privacy Policy Content Section -->
<section class="container" style="padding: 60px 20px; max-width: 800px;">
    
    <!-- Page Title -->
    <h1 style="margin-bottom: 30px;">Privacy Policy</h1>
    
    <!-- Last Updated Date -->
    <p class="text-muted" style="margin-bottom: 40px;">Last updated: <?php echo date('F j, Y'); ?></p>
    
    <!-- Policy Introduction -->
    <div class="policy-content" style="line-height: 1.8;">
        
        <!-- Section 1: Introduction -->
        <h3>1. Introduction</h3>
        <p>Welcome to FundiTZ ("we," "our," or "us"). We are committed to protecting your personal information and your right to privacy. If you have any questions or concerns about our policy, or our practices with regards to your personal information, please contact us.</p>
        
        <!-- Section 2: Information We Collect -->
        <h3>2. Information We Collect</h3>
        <p>We collect personal information that you voluntarily provide to us when registering at the Services expressing an interest in obtaining information about us or our products and services, when participating in activities on the Services or otherwise contacting us.</p>
        <p>The personal information that we collect depends on the context of your interactions with us and the Services, the choices you make and the products and features you use. The personal information we collect can include the following:</p>
        <ul>
            <li>Name and Contact Data</li>
            <li>Credentials</li>
            <li>Payment Data (if applicable)</li>
        </ul>
        
        <!-- Section 3: How We Use Your Information -->
        <h3>3. How We Use Your Information</h3>
        <p>We use personal information collected via our Services for a variety of business purposes described below. We process your personal information for these purposes in reliance on our legitimate business interests, in order to enter into or perform a contract with you, with your consent, and/or for compliance with our legal obligations.</p>
        <ul>
            <li>To facilitate account creation and logon process.</li>
            <li>To send you marketing and promotional communications.</li>
            <li>To fulfill and manage your orders.</li>
        </ul>
        
        <!-- Section 4: Sharing Your Information -->
        <h3>4. Sharing Your Information</h3>
        <p>We only share information with your consent, to comply with laws, to provide you with services, to protect your rights, or to fulfill business obligations.</p>
        
        <!-- Section 5: Contact Us -->
        <h3>5. Contact Us</h3>
        <p>If you have questions or comments about this policy, you may email us at privacy@funditz.com.</p>
        
    </div>

</section>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
