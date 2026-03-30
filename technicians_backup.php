<?php
// technicians.php - Page to list and search for technicians
// Enock Made this site!

// Include configuration file
require_once __DIR__ . '/includes/config.php';

// Include header file
include __DIR__ . '/includes/header.php';

// Get search query from URL parameter
$q = $_GET['q'] ?? '';

// Build the SQL query
// We join users table with technician_details table to get full info
$sql = "SELECT u.id, u.name, u.phone, td.category, td.location, td.status, u.verified, td.rating 
        FROM users u 
        LEFT JOIN technician_details td ON td.user_id = u.id
        WHERE u.role = 'technician' AND td.status = 'approved'";

// Initialize parameters array for prepared statement
$params = [];

// If there is a search query, append WHERE clause
if ($q) {
    $sql .= " AND (u.name LIKE ? OR td.category LIKE ? OR td.location LIKE ?)";
    $like = "%" . $q . "%"; // Add wildcards for partial matching
    $params = [$like, $like, $like];
}

// Prepare the SQL statement
$stmt = $pdo->prepare($sql);

// Execute with parameters
$stmt->execute($params);

// Fetch all matching technicians
$techs = $stmt->fetchAll();
?>

<!-- Technicians Page Content -->
<section class="container" style="padding: 60px 20px;">
    
    <!-- Page Header -->
    <div class="text-center" style="margin-bottom: 40px;">
        <h1><?php echo t('find_technician'); ?></h1>
        <p>Browse our list of verified professionals ready to help you.</p>
    </div>
    
    <!-- Search Bar Section -->
    <div style="max-width: 600px; margin: 0 auto 50px;">
        <form action="" method="get" style="display: flex; gap: 10px;">
            <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search by name, category, or location..." style="margin-bottom: 0;">
            <button type="submit" class="btn" style="border-radius: 8px;">
                <i class="fas fa-search"></i> Search
            </button>
        </form>
    </div>

    <!-- Technicians Grid -->
    <?php if (count($techs) > 0): ?>
        <div class="tech-grid">
            <?php foreach ($techs as $t): ?>
                <!-- Technician Card -->
                <div class="tech-card">
                    
                    <!-- Technician Image -->
                    <div class="tech-image" style="background-image: url('https://via.placeholder.com/300x200?text=<?php echo urlencode($t['name']); ?>');">
                        <?php if($t['verified']): ?>
                            <div style="position: absolute; top: 10px; right: 10px; background: var(--accent-color); color: #fff; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold;">
                                <i class="fas fa-check-circle"></i> Verified
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Technician Info -->
                    <div class="tech-info">
                        <h3 class="tech-name"><?php echo htmlspecialchars($t['name']); ?></h3>
                        
                        <!-- Rating -->
                        <div class="tech-rating">
                            <?php 
                            $rating = $t['rating'] ?? 0;
                            echo number_format($rating, 1) . ' ';
                            for($i=1; $i<=5; $i++) {
                                if($i <= $rating) echo '<i class="fas fa-star"></i>';
                                elseif($i - 0.5 <= $rating) echo '<i class="fas fa-star-half-alt"></i>';
                                else echo '<i class="far fa-star"></i>';
                            }
                            ?>
                        </div>
                        
                        <!-- Details -->
                        <p><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($t['category']); ?></p>
                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($t['location']); ?></p>
                        
                        <!-- Actions -->
                        <div style="margin-top: 15px; display: flex; gap: 10px;">
                            <a href="tel:<?php echo htmlspecialchars($t['phone']); ?>" class="btn btn-outline" style="flex: 1; text-align: center; border-color: var(--primary-color); color: var(--primary-color);">
                                <i class="fas fa-phone"></i> Call
                            </a>
                            <a href="#" class="btn" style="flex: 1; text-align: center;">
                                <i class="fas fa-envelope"></i> Message
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <!-- No Results State -->
        <div class="text-center" style="padding: 40px; background: #f9f9f9; border-radius: 8px;">
            <i class="fas fa-search" style="font-size: 3rem; color: #ddd; margin-bottom: 20px;"></i>
            <h3>No technicians found</h3>
            <p>Try adjusting your search terms or browse all technicians.</p>
            <a href="technicians.php" class="btn btn-outline" style="margin-top: 20px; color: var(--primary-color); border-color: var(--primary-color);">Clear Search</a>
        </div>
    <?php endif; ?>

</section>

<?php 
// Include footer file
include __DIR__ . '/includes/footer.php'; 
// Enock Made this site!
?>
