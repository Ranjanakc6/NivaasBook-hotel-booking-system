// Contact Form Validation
document.addEventListener('DOMContentLoaded', function() {
    const contactForm = document.getElementById('contactForm');
    
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            // Basic client-side validation
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const subject = document.getElementById('subject').value.trim();
            const message = document.getElementById('message').value.trim();
            
            if (!name || !email || !phone || !subject || !message) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return false;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return false;
            }
            
            // Message length validation
            if (message.length < 10) {
                e.preventDefault();
                alert('Message must be at least 10 characters long.');
                return false;
            }
        });
    }
    
    // Initialize FAQ Accordion
    initializeFAQ();
});

// FAQ Accordion Functionality
function initializeFAQ() {
    const faqHeaders = document.querySelectorAll('.faq-header');
    
    faqHeaders.forEach(header => {
        header.addEventListener('click', function() {
            const faqItem = this.parentElement;
            
            // Close other open items
            document.querySelectorAll('.faq-item.active').forEach(item => {
                if (item !== faqItem) {
                    item.classList.remove('active');
                }
            });
            
            // Toggle current item
            faqItem.classList.toggle('active');
        });
    });
    
    // Open first FAQ item by default
    const firstFAQ = document.querySelector('.faq-item');
    if (firstFAQ) {
        firstFAQ.classList.add('active');
    }
}

// Form field character counter for message
document.addEventListener('DOMContentLoaded', function() {
    const messageField = document.getElementById('message');
    
    if (messageField) {
        messageField.addEventListener('input', function() {
            const count = this.value.length;
            // You can add visual feedback here if needed
            if (count < 10) {
                this.style.borderColor = '#ff6b6b';
            } else {
                this.style.borderColor = '#ddd';
            }
        });
    }
});

// Smooth scroll to contact form
function scrollToContactForm() {
    const formSection = document.querySelector('.contact-form-section');
    if (formSection) {
        formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Clear form after successful submission (optional)
function clearContactForm() {
    const form = document.getElementById('contactForm');
    if (form) {
        form.reset();
    }
}

// Phone number formatting (optional)
document.addEventListener('DOMContentLoaded', function() {
    const phoneField = document.getElementById('phone');
    
    if (phoneField) {
        phoneField.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            
            if (value.length > 0) {
                if (value.length <= 4) {
                    this.value = value;
                } else if (value.length <= 7) {
                    this.value = value.slice(0, 4) + '-' + value.slice(4);
                } else {
                    this.value = value.slice(0, 4) + '-' + value.slice(4, 7) + '-' + value.slice(7, 10);
                }
            }
        });
    }
});

// Add animation to info cards on scroll
document.addEventListener('DOMContentLoaded', function() {
    const infoCards = document.querySelectorAll('.info-card');
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'slideInUp 0.6s ease forwards';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    infoCards.forEach(card => observer.observe(card));
});

// Add keyframe animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);