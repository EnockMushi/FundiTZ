// assets/js/scripts.js - Main JavaScript file
// Enock Made this site!

// Execute when the DOM is fully loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('Fundi TZ scripts loaded');

    // Add scroll animation for elements with .fade-in-up class
    // Create an Intersection Observer
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            // If element is in viewport
            if (entry.isIntersecting) {
                // Add the visible class to trigger animation
                entry.target.classList.add('visible');
                // Stop observing once animated
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1 // Trigger when 10% of element is visible
    });

    // Select all elements to animate
    // Note: You need to add 'fade-in-up' class to elements in HTML
    document.querySelectorAll('.fade-in-up, .tech-card, .testimonial-card, .feature-card').forEach((el) => {
        // Add base style for animation if not already handled by CSS
        if (!el.classList.contains('fade-in-up')) {
            el.classList.add('fade-in-up');
        }
        
        // Observe the element
        observer.observe(el);
    });
    
    // Add 'visible' class style dynamically if not in CSS
    const style = document.createElement('style');
    style.innerHTML = `
        .fade-in-up.visible {
            opacity: 1 !important;
            transform: translateY(0) !important;
        }
    `;
    document.head.appendChild(style);

    // Mobile Navigation Toggle
    const mobileToggle = document.querySelector('.mobile-toggle');
    const navLinks = document.querySelector('.nav-links');

    if (mobileToggle && navLinks) {
        // Add click event listener
        mobileToggle.addEventListener('click', () => {
            // Toggle the 'active' class on the menu
            navLinks.classList.toggle('active');
            
            // Toggle icon between bars and times (close)
            const icon = mobileToggle.querySelector('i');
            if (icon) {
                if (navLinks.classList.contains('active')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            }
        });
    }

    // Toast container setup
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        document.body.appendChild(toastContainer);
    }
});
// Enock Made this site!

// Global toast function
function showToast(message, type = 'success', duration = 4000) {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    const classes = ['toast'];
    if (type === 'success') classes.push('toast-success');
    else if (type === 'error') classes.push('toast-error');
    else if (type === 'warning') classes.push('toast-warning');
    else classes.push('toast-info');
    toast.className = classes.join(' ');
    const iconMap = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    const iconClass = iconMap[type] || iconMap.info;
    toast.innerHTML = `
        <i class="fas ${iconClass}" aria-hidden="true"></i>
        <div class="toast-message">${message}</div>
        <button class="toast-close" aria-label="Close">&times;</button>
    `;
    const closeBtn = toast.querySelector('.toast-close');
    closeBtn.onclick = () => {
        toast.remove();
    };
    container.appendChild(toast);
    setTimeout(() => {
        if (toast && toast.parentNode) toast.remove();
    }, duration);
}
