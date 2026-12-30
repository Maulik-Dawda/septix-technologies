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

    // 7. Shared Contact & Popup Enquiry Form AJAX Submission
    function bindInquiryForm(formEl, alertEl, onSuccess) {
        if (!formEl || !alertEl) return;

        formEl.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = formEl.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
            alertEl.style.display = 'none';
            alertEl.className = 'form-alert';

            const formData = new FormData(formEl);

            try {
                const targetUrl = formEl.getAttribute('action') || '/process-contact';
                const response = await fetch(targetUrl, {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alertEl.classList.add('success');
                    alertEl.innerText = result.message;
                    formEl.reset();
                    if (typeof onSuccess === 'function') onSuccess(result);
                } else {
                    alertEl.classList.add('error');
                    alertEl.innerText = result.message || 'An error occurred. Please try again.';
                }
            } catch (err) {
                alertEl.classList.add('error');
                alertEl.innerText = 'Unable to submit right now. Please check your connection or try again.';
            } finally {
                alertEl.style.display = 'block';
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        });
    }

    bindInquiryForm(
        document.getElementById('septixContactForm'),
        document.getElementById('formAlert')
    );

    // 7b. 10-Second Quick Enquiry Popup Modal
    const enquiryModalOverlay = document.getElementById('enquiryModalOverlay');
    const enquiryModalClose = document.getElementById('enquiryModalClose');
    const popupForm = document.getElementById('septixPopupForm');
    const popupFormAlert = document.getElementById('popupFormAlert');
    const POPUP_STORAGE_KEY = 'septix_enquiry_popup_dismissed';

    function openEnquiryModal() {
        if (!enquiryModalOverlay) return;
        enquiryModalOverlay.removeAttribute('hidden');
        requestAnimationFrame(() => {
            enquiryModalOverlay.classList.add('open');
        });
        enquiryModalOverlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeEnquiryModal() {
        if (!enquiryModalOverlay) return;
        enquiryModalOverlay.classList.remove('open');
        enquiryModalOverlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        setTimeout(() => {
            if (!enquiryModalOverlay.classList.contains('open')) {
                enquiryModalOverlay.setAttribute('hidden', '');
            }
        }, 320);
        try {
            sessionStorage.setItem(POPUP_STORAGE_KEY, '1');
        } catch (e) {}
    }

    if (enquiryModalOverlay) {
        if (enquiryModalClose) {
            enquiryModalClose.addEventListener('click', closeEnquiryModal);
        }

        enquiryModalOverlay.addEventListener('click', (e) => {
            if (e.target === enquiryModalOverlay) {
                closeEnquiryModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && enquiryModalOverlay.classList.contains('open')) {
                closeEnquiryModal();
            }
        });

        bindInquiryForm(popupForm, popupFormAlert, () => {
            try {
                sessionStorage.setItem(POPUP_STORAGE_KEY, '1');
            } catch (e) {}
            setTimeout(closeEnquiryModal, 2500);
        });

        let alreadyDismissed = false;
        try {
            alreadyDismissed = sessionStorage.getItem(POPUP_STORAGE_KEY) === '1';
        } catch (e) {}

        if (!alreadyDismissed) {
            setTimeout(() => {
                if (!document.body.classList.contains('menu-open')) {
                    openEnquiryModal();
                }
            }, 10000);
        }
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
