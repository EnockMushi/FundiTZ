<?php
// includes/header.php - Global Header File
// Enock Made this site!

// Ensure session is started for user login and language data
if (session_status() === PHP_SESSION_NONE) session_start(); 
?>
<!doctype html>
<!-- Set the language attribute dynamically based on session -->
<html lang="<?php echo htmlspecialchars($_SESSION['lang'] ?? 'sw'); ?>">
<head>
  <meta charset="utf-8"> <!-- Character encoding -->
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- Responsive viewport -->
  
  <!-- Dynamic Title -->
  <title><?php echo t('site_name'); ?> | Professional Technician Services</title>
  
  <!-- Google Fonts - Inter for modern typography -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome Icons for UI elements -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <!-- Main Stylesheet linked with BASE_URL for correct path resolution -->
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/styles.css">
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar">
  <div class="container">
    <!-- Brand Logo and Name -->
    <a class="brand" href="<?php echo BASE_URL; ?>/index.php">
      <i class="fas fa-tools"></i> <!-- Brand Icon -->
      <?php echo t('site_name'); ?> <!-- Brand Text -->
    </a>

    <!-- Navigation Links and Forms -->
    <div class="nav-links">
      
      <!-- Search Form -->
      <form action="<?php echo BASE_URL; ?>/technicians.php" method="get" class="search-form" style="display:flex; gap:10px;">
        <input name="q" placeholder="<?php echo t('search_placeholder'); ?>" style="margin-bottom:0; width:200px;"> <!-- Search Input -->
        <button type="submit" class="btn btn-secondary" style="padding: 10px 20px;">
          <i class="fas fa-search"></i> <!-- Search Button Icon -->
        </button>
      </form>

      <!-- Language Switcher Form -->
      <form id="lang-form" action="<?php echo BASE_URL; ?>/set_language.php" method="post" style="margin:0;">
        <!-- Auto-submit on change -->
        <select name="lang" onchange="document.getElementById('lang-form').submit();" style="margin-bottom:0; padding: 10px;">
          <option value="sw" <?php if(($_SESSION['lang'] ?? 'sw')=='sw') echo 'selected'; ?>><?php echo t('swahili'); ?></option>
          <option value="en" <?php if(($_SESSION['lang'] ?? 'sw')=='en') echo 'selected'; ?>><?php echo t('english'); ?></option>
        </select>
      </form>

      <!-- User Authentication Links -->
      <?php if(isset($_SESSION['user_id'])): ?>
        <!-- Links for Logged-in Users -->
        <a href="<?php echo BASE_URL; ?>/customer_dashboard.php">
          <i class="fas fa-tachometer-alt"></i> <?php echo t('dashboard'); ?>
        </a>
        <a class="logout" href="<?php echo BASE_URL; ?>/logout.php">
          <i class="fas fa-sign-out-alt"></i> <?php echo t('logout'); ?>
        </a>
      <?php else: ?>
        <!-- Links for Visitors -->
        <a href="<?php echo BASE_URL; ?>/login.php">
          <i class="fas fa-sign-in-alt"></i> <?php echo t('login'); ?>
        </a>
        <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-secondary" style="padding: 8px 20px; color: var(--dark-color); text-decoration: none;">
          <?php echo t('register'); ?>
        </a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<!-- Main Content Area Starts Here -->
<main>
<?php 
// End of Header
// Enock Made this site!
?>
