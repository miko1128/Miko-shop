const menuToggle = document.getElementById('menuToggle');
const siteNav = document.getElementById('siteNav');
const cursor = document.getElementById('cursor');

if (menuToggle && siteNav) {
    menuToggle.addEventListener('click', () => {
        siteNav.classList.toggle('open');
    });
}

window.addEventListener('mousemove', (event) => {
    cursor.style.left = `${event.clientX}px`;
    cursor.style.top = `${event.clientY}px`;
});

const fadeElements = document.querySelectorAll('.section, .hero-copy, .hero-card, .product-card, .arrival-card, .seller-card, .review-card, .social-card, .footer-inner');
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add('fade-in-visible');
        }
    });
}, { threshold: 0.15 });

fadeElements.forEach((element) => observer.observe(element));
