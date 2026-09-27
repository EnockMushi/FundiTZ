</main>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col">
        <!-- Site Name in Footer -->
        <h3><?php echo t('site_name'); ?></h3>
        <!-- Footer Description -->
        <p>Connecting you with verified, professional technicians in Dar es Salaam. Quality service you can trust.</p>
        
        <!-- Social Media Links -->
        <div class="social-links" style="margin-top: 20px;">
          <a href="#" style="margin-right: 15px;"><i class="fab fa-facebook fa-lg"></i></a> <!-- Facebook -->
          <a href="#" style="margin-right: 15px;"><i class="fab fa-twitter fa-lg"></i></a>   <!-- Twitter -->
          <a href="#" style="margin-right: 15px;"><i class="fab fa-instagram fa-lg"></i></a> <!-- Instagram -->
          <a href="#"><i class="fab fa-linkedin fa-lg"></i></a>                             <!-- LinkedIn -->
        </div>
      </div>
      
      <div class="footer-col">
        <h3>Quick Links</h3>
        <!-- Navigation Links with BASE_URL -->
        <ul>
          <li><a href="<?php echo BASE_URL; ?>/index.html"><i class="fas fa-chevron-right"></i> Home</a></li>
          <li><a href="<?php echo BASE_URL; ?>/technicians.html"><i class="fas fa-chevron-right"></i> Find Technicians</a></li>
          <li><a href="<?php echo BASE_URL; ?>/register.html"><i class="fas fa-chevron-right"></i> Join as Pro</a></li>
          <li><a href="<?php echo BASE_URL; ?>/login.html"><i class="fas fa-chevron-right"></i> Login</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Legal</h3>
        <!-- Legal Links with BASE_URL -->
        <ul>
          <li><a href="<?php echo BASE_URL; ?>/privacy_policy.html"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
          <li><a href="<?php echo BASE_URL; ?>/terms_of_service.html"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
          <li><a href="<?php echo BASE_URL; ?>/licensing.html"><i class="fas fa-id-badge"></i> Licensing</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Contact Us</h3>
        <!-- Contact Information -->
        <ul>
          <li><i class="fas fa-map-marker-alt"></i> Dar es Salaam, Tanzania</li>
          <li><i class="fas fa-phone"></i> +255 700 000 000</li>
          <li><i class="fas fa-envelope"></i> info@funditz.com</li>
        </ul>
      </div>
    </div>
    
    <div class="footer-bottom">
      <!-- Copyright Notice -->
      <p>&copy; <?php echo date('Y'); ?> <?php echo t('site_name'); ?>. All Rights Reserved.</p>
      <!-- Signature -->
      <p style="font-size: 0.8rem; color: #757575; margin-top: 5px;">Made by <a href="https://enockmushi.ct.ws" target="_blank" rel="noopener" style="color: #757575;">Enock Mushi</a></p>
    </div>
  </div>
</footer>
<!-- Main Scripts File -->
<script src="<?php echo BASE_URL; ?>/assets/js/scripts.js"></script>
</body>
</html>
<!-- Enock Made this site! -->
