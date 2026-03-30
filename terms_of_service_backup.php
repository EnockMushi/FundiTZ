<?php
// terms_of_service.php - Terms of Service Page
// Enock Made this site!

// Include configuration file
require_once __DIR__ . '/includes/config.php';

// Include header file
include __DIR__ . '/includes/header.php';
?>

<!-- Terms of Service Content Section -->
<section class="container" style="padding: 60px 20px; max-width: 800px;">
    
    <!-- Page Title -->
    <h1 style="margin-bottom: 30px;">Terms of Service</h1>
    
    <!-- Last Updated Date -->
    <p class="text-muted" style="margin-bottom: 40px;">Last updated: <?php echo date('F j, Y'); ?></p>
    
    <!-- Terms Content -->
    <div class="policy-content" style="line-height: 1.8;">
        
        <!-- Section 1: Agreement to Terms -->
        <h3>1. Agreement to Terms</h3>
        <p>These Terms of Use constitute a legally binding agreement made between you, whether personally or on behalf of an entity (“you”) and FundiTZ (“we,” “us” or “our”), concerning your access to and use of the FundiTZ website as well as any other media form, media channel, mobile website or mobile application related, linked, or otherwise connected thereto (collectively, the “Site”).</p>
        <p>You agree that by accessing the Site, you have read, understood, and agree to be bound by all of these Terms of Use. If you do not agree with all of these Terms of Use, then you are expressly prohibited from using the Site and you must discontinue use immediately.</p>
        
        <!-- Section 2: User Representations -->
        <h3>2. User Representations</h3>
        <p>By using the Site, you represent and warrant that:</p>
        <ul>
            <li>All registration information you submit will be true, accurate, current, and complete.</li>
            <li>You will maintain the accuracy of such information and promptly update such registration information as necessary.</li>
            <li>You have the legal capacity and you agree to comply with these Terms of Use.</li>
            <li>You will not access the Site through automated or non-human means, whether through a bot, script or otherwise.</li>
        </ul>
        
        <!-- Section 3: User Registration -->
        <h3>3. User Registration</h3>
        <p>You may be required to register with the Site. You agree to keep your password confidential and will be responsible for all use of your account and password. We reserve the right to remove, reclaim, or change a username you select if we determine, in our sole discretion, that such username is inappropriate, obscene, or otherwise objectionable.</p>
        
        <!-- Section 4: Prohibited Activities -->
        <h3>4. Prohibited Activities</h3>
        <p>You may not access or use the Site for any purpose other than that for which we make the Site available. The Site may not be used in connection with any commercial endeavors except those that are specifically endorsed or approved by us.</p>
        
        <!-- Section 5: Termination -->
        <h3>5. Termination</h3>
        <p>We may terminate or suspend your account and bar access to the Service immediately, without prior notice or liability, under our sole discretion, for any reason whatsoever and without limitation, including but not limited to a breach of the Terms.</p>
        
        <!-- Section 6: Contact Us -->
        <h3>6. Contact Us</h3>
        <p>In order to resolve a complaint regarding the Site or to receive further information regarding use of the Site, please contact us at support@funditz.com.</p>
        
    </div>

</section>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
