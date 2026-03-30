<?php
// index.php - Home Page of FundiTZ
// Enock Made this site!

// Include configuration file for database connection and settings
require_once __DIR__ . '/includes/config.php'; 

// Include the header file which contains the navigation and starting HTML structure
include __DIR__ . '/includes/header.php'; 
?>

<!-- Hero Section: The main visual entry point of the website -->
<section class="hero">
  <div class="container">
    <!-- Main Headline with animation -->
    <h1><?php echo t('site_name'); ?> - Professional Services</h1> 
    
    <!-- Subheadline description -->
    <p>Karibu <?php echo t('site_name'); ?> — The most trusted platform to find verified technicians near you in Dar es Salaam.</p>
    
    <!-- Call to Action Buttons -->
    <div style="margin-top: 30px;">
      <!-- Button to find a technician -->
      <a class="btn btn-secondary" href="<?php echo BASE_URL; ?>/technicians.php" style="margin-right: 15px;">
        <i class="fas fa-search"></i> <?php echo t('find_technician'); ?>
      </a>
      
      <!-- Button to register as a professional -->
      <a class="btn btn-outline" href="<?php echo BASE_URL; ?>/register.php">
        <i class="fas fa-user-plus"></i> Join as a Pro
      </a>
    </div>
  </div>
</section>

<!-- Features Section: Highlighting why users should choose this platform -->
<section class="features">
  <div class="container">
    <!-- Section Title -->
    <h2>Why Choose Us</h2>
    
    <!-- Grid layout for feature cards -->
    <div class="features-grid">
      
      <!-- Feature 1: Verified Professionals -->
      <div class="feature-card">
        <div class="feature-icon">
          <i class="fas fa-check-circle"></i> <!-- Icon -->
        </div>
        <h3>Verified Professionals</h3> <!-- Feature Title -->
        <p>Every technician is vetted and background-checked for your safety and peace of mind.</p> <!-- Feature Description -->
      </div>

      <!-- Feature 2: Fast Response -->
      <div class="feature-card">
        <div class="feature-icon">
          <i class="fas fa-bolt"></i> <!-- Icon -->
        </div>
        <h3>Fast Response</h3> <!-- Feature Title -->
        <p>Get connected with available technicians in minutes, not days.</p> <!-- Feature Description -->
      </div>

      <!-- Feature 3: Quality Guarantee -->
      <div class="feature-card">
        <div class="feature-icon">
          <i class="fas fa-star"></i> <!-- Icon -->
        </div>
        <h3>Quality Guarantee</h3> <!-- Feature Title -->
        <p>Rate your experience and ensure high standards are maintained.</p> <!-- Feature Description -->
      </div>
      
    </div>
  </div>
</section>

<!-- Featured Technicians Section: Showcase some top rated technicians -->
<section class="featured-technicians" style="background-color: #f9f9f9;">
  <div class="container">
    <!-- Section Title -->
    <h2>Top Rated Technicians</h2>
    
    <!-- Technicians Grid -->
    <div class="tech-grid">
      <?php
      // Fetch 4 random verified technicians from the database
      // Prepare the SQL query to select technicians with 'approved' status
      // We join users table with technician_details table to get full info
      $stmt = $pdo->prepare("
          SELECT u.id, u.name, td.category, td.location, td.rating, u.verified 
          FROM users u 
          JOIN technician_details td ON u.id = td.user_id 
          WHERE u.role = 'technician' AND td.status = 'approved' 
          ORDER BY RAND() LIMIT 4
      ");
      
      // Execute the query
      $stmt->execute();
      
      // Fetch all results as an associative array
      $technicians = $stmt->fetchAll();
      
      // Loop through each technician to display their card
      foreach ($technicians as $tech): 
      ?>
        <!-- Technician Card -->
        <div class="tech-card">
            <!-- Technician Image (Placeholder or Actual) -->
            <!-- We use a placeholder image here as photo column might not exist or be empty -->
            <div class="tech-image" style="background-image: url('https://via.placeholder.com/300x200?text=<?php echo urlencode($tech['name']); ?>');"></div>
            
            <!-- Technician Info Body -->
            <div class="tech-info">
                <!-- Technician Name -->
                <div class="tech-name"><?php echo htmlspecialchars($tech['name']); ?></div>
                
                <!-- Technician Rating (Dynamic) -->
                <div class="tech-rating">
                    <?php 
                    // Display stars based on rating
                    $rating = $tech['rating'] ?? 0;
                    for($i=1; $i<=5; $i++) {
                        if($i <= $rating) {
                            echo '<i class="fas fa-star"></i>';
                        } elseif($i - 0.5 <= $rating) {
                            echo '<i class="fas fa-star-half-alt"></i>';
                        } else {
                            echo '<i class="far fa-star"></i>';
                        }
                    }
                    ?>
                    <span>(<?php echo number_format($rating, 1); ?>)</span>
                </div>
                
                <!-- Technician Specialization -->
                <p><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($tech['category'] ?? 'General'); ?></p>
                
                <!-- Technician Location -->
                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($tech['location'] ?? 'Dar es Salaam'); ?></p>
                
                <!-- View Profile Button -->
                <a href="<?php echo BASE_URL; ?>/technicians.php?id=<?php echo $tech['id']; ?>" class="btn btn-sm" style="width:100%; text-align:center;">View Profile</a>
            </div>
        </div>
      <?php endforeach; ?>
      
      <!-- If no technicians found, display a message -->
      <?php if(empty($technicians)): ?>
        <p class="text-center">No technicians featured at the moment. Be the first to join!</p>
      <?php endif; ?>
    </div>
    
    <!-- View All Button -->
    <div class="text-center mt-40">
        <a href="<?php echo BASE_URL; ?>/technicians.php" class="btn btn-outline" style="color:var(--primary-color); border-color:var(--primary-color);">Browse All Technicians</a>
    </div>
  </div>
</section>

<!-- Testimonials Section: User feedback -->
<section class="testimonials">
  <div class="container">
    <!-- Section Title -->
    <h2>What Our Customers Say</h2>
    
    <!-- Horizontal Slider for testimonials -->
    <div class="testimonial-slider">
      
      <!-- Testimonial 1 -->
      <div class="testimonial-card">
        <div class="testimonial-text">"Found a plumber within 10 minutes. He was professional and fixed the leak quickly. Highly recommended!"</div>
        <div class="testimonial-author">- Juma H.</div>
      </div>
      
      <!-- Testimonial 2 -->
      <div class="testimonial-card">
        <div class="testimonial-text">"The electrician I hired through FundiTZ did an amazing job wiring my new shop. Great service."</div>
        <div class="testimonial-author">- Sarah M.</div>
      </div>
      
      <!-- Testimonial 3 -->
      <div class="testimonial-card">
        <div class="testimonial-text">"Finally a platform that I can trust. The verification process gives me peace of mind."</div>
        <div class="testimonial-author">- David K.</div>
      </div>
      
    </div>
  </div>
</section>

<!-- Call to Action Section -->
<section class="cta text-center" style="padding: 80px 0;">
  <div class="container">
    <h2>Ready to get started?</h2>
    <p>Join thousands of satisfied customers and professionals today.</p>
    <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-secondary btn-lg">Create an Account</a>
  </div>
</section>

<?php 
// Include the footer file which contains the closing HTML tags and scripts
include __DIR__ . '/includes/footer.php'; 
?>
