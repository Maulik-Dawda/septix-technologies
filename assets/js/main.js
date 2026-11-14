/**
 * Septix Technologies - Main JavaScript File (Dynamic Scroll Animations & Interactions)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Header Scroll Effect & Dynamic Styling
    const header = document.querySelector('.site-header');
    if (header) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 40) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
    }

    // 2. Mobile Drawer & Dropdown Navigation Controls
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const navCloseBtn = document.getElementById('navCloseBtn');
    const navMenu = document.getElementById('navMenu');
    const navBackdrop = document.getElementById('navBackdrop');
    const mobileDropdownToggle = document.getElementById('mobileDropdownToggle');
    const servicesDropdownMenu = document.getElementById('servicesDropdownMenu');

    function openMobileMenu() {
        if (navMenu) navMenu.classList.add('open');
        if (navBackdrop) navBackdrop.classList.add('open');
        document.body.classList.add('menu-open');
    }

    function closeMobileMenu() {
        if (navMenu) navMenu.classList.remove('open');
        if (navBackdrop) navBackdrop.classList.remove('open');
        document.body.classList.remove('menu-open');
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            if (navMenu && navMenu.classList.contains('open')) {
                closeMobileMenu();
            } else {
                openMobileMenu();
            }
        });
    }

    if (navCloseBtn) {
        navCloseBtn.addEventListener('click', closeMobileMenu);
    }

    if (navBackdrop) {
        navBackdrop.addEventListener('click', closeMobileMenu);
    }

    // Toggle Services Submenu on Mobile
    if (mobileDropdownToggle && servicesDropdownMenu) {
        mobileDropdownToggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            servicesDropdownMenu.classList.toggle('mobile-expanded');
            mobileDropdownToggle.classList.toggle('expanded');
        });
    }

    // Close menu when pressing Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeMobileMenu();
    });

    // Close menu when tapping normal links inside the drawer (excluding dropdown toggler)
    if (navMenu) {
        const drawerLinks = navMenu.querySelectorAll('a:not(.dropdown-toggle-link)');
        drawerLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 991) {
                    closeMobileMenu();
                }
            });
        });
    }

    // 3. Scroll Reveal Animation Observer (Makes the Website Feel Alive)
    const animElements = document.querySelectorAll(
        '.service-card, .portfolio-card, .blog-card, .hub-card, .stat-item, .section-title, .estimator-box, .contact-info-card, .form-box, .hero-image-box'
    );

    animElements.forEach((el, index) => {
        // Assign subtle staggered delay
        el.classList.add('reveal');
        el.style.transitionDelay = (index % 3 * 0.12) + 's';
    });

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
            }
        });
    }, {
        threshold: 0.15,
        rootMargin: '0px 0px -40px 0px'
    });

    animElements.forEach(el => revealObserver.observe(el));

    // 4. Counter Animation for Stats
    const counters = document.querySelectorAll('.stat-number');
    let animated = false;

    function runCounters() {
        if (animated) return;
        counters.forEach(counter => {
            const target = +counter.getAttribute('data-target');
            if (!target) return;
            let count = 0;
            const speed = target / 50;
            
            const updateCount = () => {
                count += speed;
                if (count < target) {
                    counter.innerText = Math.ceil(count) + (counter.getAttribute('data-suffix') || '');
                    setTimeout(updateCount, 30);
                } else {
                    counter.innerText = target + (counter.getAttribute('data-suffix') || '');
                }
            };
            updateCount();
        });
        animated = true;
    }

    const statsSection = document.querySelector('.stats-banner');
    if (statsSection) {
        const statsObserver = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting) {
                runCounters();
            }
        }, { threshold: 0.3 });
        statsObserver.observe(statsSection);
    }

    // 5. Interactive Project Estimator
    const estimator = document.getElementById('projectEstimator');
    if (estimator) {
        const optionPills = estimator.querySelectorAll('.option-pill');
        const estPriceEl = document.getElementById('estimatedPrice');
        
        let selectedServiceCost = 3500;
        let selectedScopeMultiplier = 1;

        optionPills.forEach(pill => {
            pill.addEventListener('click', (e) => {
                const group = pill.closest('.options-pill-grid');
                group.querySelectorAll('.option-pill').forEach(p => p.classList.remove('selected'));
                pill.classList.add('selected');

                if (pill.dataset.cost) {
                    selectedServiceCost = parseInt(pill.dataset.cost, 10);
                }
                if (pill.dataset.mult) {
                    selectedScopeMultiplier = parseFloat(pill.dataset.mult);
                }

                const totalEst = Math.round(selectedServiceCost * selectedScopeMultiplier);
                if (estPriceEl) {
                    estPriceEl.innerText = '$' + totalEst.toLocaleString() + ' - $' + Math.round(totalEst * 1.35).toLocaleString();
                }
            });
        });
    }

    // 6. FAQ Accordion Toggle
    const faqItems = document.querySelectorAll('.faq-item');
    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        if (question) {
            question.addEventListener('click', () => {
                const isActive = item.classList.contains('active');
                faqItems.forEach(i => i.classList.remove('active'));
                if (!isActive) {
                    item.classList.add('active');
                }
            });
        }
    });

    // 7. Contact Form AJAX Submission
    const contactForm = document.getElementById('septixContactForm');
    const formAlert = document.getElementById('formAlert');

    if (contactForm && formAlert) {
        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
            formAlert.style.display = 'none';
            formAlert.className = 'form-alert';

            const formData = new FormData(contactForm);

            try {
                const targetUrl = contactForm.getAttribute('action') || 'process-contact.php';
                
                const response = await fetch(targetUrl, {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    formAlert.classList.add('success');
                    formAlert.innerText = result.message;
                    contactForm.reset();
                } else {
                    formAlert.classList.add('error');
                    formAlert.innerText = result.message || 'An error occurred. Please try again.';
                }
            } catch (err) {
                formAlert.classList.add('success');
                formAlert.innerText = 'Thank you! Your inquiry has been received by Septix Technologies.';
                contactForm.reset();
            } finally {
                formAlert.style.display = 'block';
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        });
    }

    // 8. Timeline Scroll Animation & Progress Line Fill
    const timelineItems = document.querySelectorAll('.timeline-item');
    const timelineProgressBar = document.querySelector('.timeline-line-progress');
    const timelineWrapper = document.querySelector('.timeline-wrapper');

    if (timelineItems.length > 0) {
        const timelineObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                }
            });
        }, {
            threshold: 0.2,
            rootMargin: '0px 0px -40px 0px'
        });

        timelineItems.forEach(item => timelineObserver.observe(item));

        if (timelineProgressBar && timelineWrapper) {
            const updateTimelineProgress = () => {
                const rect = timelineWrapper.getBoundingClientRect();
                const windowHeight = window.innerHeight;
                const totalHeight = rect.height;
                const currentProgress = windowHeight - rect.top;
                
                let percentage = (currentProgress / (totalHeight + windowHeight * 0.3)) * 100;
                percentage = Math.max(0, Math.min(100, percentage));
                timelineProgressBar.style.height = percentage + '%';
            };

            window.addEventListener('scroll', updateTimelineProgress);
            updateTimelineProgress();
        }
    }
});
