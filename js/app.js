document_api_ready = false;

document.addEventListener('DOMContentLoaded', () => {
    // 1. Alert Auto-close
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (alert.parentNode) {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    });

    // 2. Bike Search and Filter
    const searchInput = document.getElementById('bike-search');
    const filterButtons = document.querySelectorAll('.filter-btn');
    const bikeCards = document.querySelectorAll('.bike-card');

    if (searchInput || filterButtons.length > 0) {
        let activeCategory = 'all';
        let searchQuery = '';

        const filterBikes = () => {
            bikeCards.forEach(card => {
                const category = card.getAttribute('data-category').toLowerCase();
                const name = card.querySelector('.bike-title').textContent.toLowerCase();
                const desc = card.querySelector('.bike-desc').textContent.toLowerCase();
                
                const matchesCategory = (activeCategory === 'all' || category === activeCategory);
                const matchesSearch = name.includes(searchQuery) || desc.includes(searchQuery);

                if (matchesCategory && matchesSearch) {
                    card.style.display = 'flex';
                    setTimeout(() => card.style.opacity = '1', 50);
                } else {
                    card.style.opacity = '0';
                    setTimeout(() => card.style.display = 'none', 300);
                }
            });
        };

        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                searchQuery = e.target.value.toLowerCase().trim();
                filterBikes();
            });
        }

        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                filterButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeCategory = btn.getAttribute('data-filter').toLowerCase();
                filterBikes();
            });
        });
    }

    // 3. Modals Toggle Functionality
    const openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    };

    const closeModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    };

    // Set up close triggers
    document.querySelectorAll('.modal-close, .modal-backdrop').forEach(closeTrigger => {
        closeTrigger.addEventListener('click', (e) => {
            const modal = closeTrigger.closest('.modal');
            if (modal) {
                closeModal(modal.id);
            }
        });
    });

    // 4. Rent Bike Trigger and Dynamic Price Calculation
    const rentButtons = document.querySelectorAll('.btn-rent-trigger');
    const rentModal = document.getElementById('rent-modal');
    
    if (rentModal && rentButtons.length > 0) {
        const bikeIdInput = document.getElementById('booking-bike-id');
        const bikePriceInput = document.getElementById('booking-bike-price');
        const bikeNameDisplay = document.getElementById('booking-bike-name');
        
        const startDateInput = document.getElementById('start-date');
        const endDateInput = document.getElementById('end-date');
        
        const pricePerDayVal = document.getElementById('calc-price-day');
        const totalDaysVal = document.getElementById('calc-total-days');
        const totalPriceVal = document.getElementById('calc-total-price');

        // Set today as minimum start date
        const today = new Date().toISOString().split('T')[0];
        if (startDateInput) {
            startDateInput.min = today;
            startDateInput.addEventListener('change', () => {
                endDateInput.min = startDateInput.value;
                calculateTotal();
            });
        }

        if (endDateInput) {
            endDateInput.addEventListener('change', calculateTotal);
        }

        function calculateTotal() {
            const startVal = startDateInput.value;
            const endVal = endDateInput.value;
            const priceVal = parseFloat(bikePriceInput.value) || 0;

            if (startVal && endVal && priceVal > 0) {
                const start = new Date(startVal);
                const end = new Date(endVal);
                
                // Calculate time difference
                const timeDiff = end.getTime() - start.getTime();
                let days = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;
                
                if (days < 1) days = 1; // Safeguard

                const total = days * priceVal;

                pricePerDayVal.textContent = `₱${priceVal.toFixed(2)}`;
                totalDaysVal.textContent = `${days} Day(s)`;
                totalPriceVal.textContent = `₱${total.toFixed(2)}`;
            } else {
                pricePerDayVal.textContent = `₱${priceVal.toFixed(2)}`;
                totalDaysVal.textContent = `0 Days`;
                totalPriceVal.textContent = `₱0.00`;
            }
        }

        rentButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const bikeId = btn.getAttribute('data-id');
                const bikeName = btn.getAttribute('data-name');
                const bikePrice = btn.getAttribute('data-price');
                const bikeStatus = btn.getAttribute('data-status');

                if (bikeStatus !== 'Available') {
                    alert('Sorry, this bike is currently not available for rental.');
                    return;
                }

                bikeIdInput.value = bikeId;
                bikePriceInput.value = bikePrice;
                bikeNameDisplay.textContent = bikeName;

                // Reset inputs
                startDateInput.value = '';
                endDateInput.value = '';
                endDateInput.min = today;

                calculateTotal();
                openModal('rent-modal');
            });
        });

        // Form Validation on Booking
        const bookingForm = rentModal.querySelector('form');
        if (bookingForm) {
            bookingForm.addEventListener('submit', (e) => {
                const startVal = startDateInput.value;
                const endVal = endDateInput.value;
                
                if (!startVal || !endVal) {
                    e.preventDefault();
                    alert('Please select both start and end rental dates.');
                    return;
                }

                if (new Date(endVal) < new Date(startVal)) {
                    e.preventDefault();
                    alert('End date cannot be earlier than start date.');
                    return;
                }
            });
        }
    }

    // 5. Admin Dashboard Actions
    // Populating Bike Form Modal for Editing
    const editBikeButtons = document.querySelectorAll('.btn-edit-bike');
    const bikeModal = document.getElementById('bike-modal');
    if (bikeModal && editBikeButtons.length > 0) {
        const bikeForm = bikeModal.querySelector('form');
        const modalAction = document.getElementById('bike-modal-action');
        const bikeIdInput = document.getElementById('bike-id');
        const bikeNameInput = document.getElementById('bike-name');
        const bikeCategoryInput = document.getElementById('bike-category');
        const bikePriceInput = document.getElementById('bike-price');
        const bikeDescInput = document.getElementById('bike-description');
        const bikeStatusGroup = document.getElementById('bike-status-group');
        const bikeStatusInput = document.getElementById('bike-status');

        // Add Bike trigger
        const addBikeBtn = document.getElementById('btn-add-bike-trigger');
        if (addBikeBtn) {
            addBikeBtn.addEventListener('click', () => {
                modalAction.textContent = 'Add New Bike';
                bikeForm.action = 'api/manage_bike.php?action=create';
                bikeIdInput.value = '';
                bikeNameInput.value = '';
                bikeCategoryInput.value = 'Mountain';
                bikePriceInput.value = '';
                bikeDescInput.value = '';
                if (bikeStatusGroup) bikeStatusGroup.style.display = 'none'; // Default to Available on creation
                openModal('bike-modal');
            });
        }

        // Edit Bike trigger
        editBikeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                modalAction.textContent = 'Edit Bike Details';
                bikeForm.action = 'api/manage_bike.php?action=update';
                
                const id = btn.getAttribute('data-id');
                const name = btn.getAttribute('data-name');
                const category = btn.getAttribute('data-category');
                const price = btn.getAttribute('data-price');
                const desc = btn.getAttribute('data-desc');
                const status = btn.getAttribute('data-status');

                bikeIdInput.value = id;
                bikeNameInput.value = name;
                bikeCategoryInput.value = category;
                bikePriceInput.value = price;
                bikeDescInput.value = desc;
                
                if (bikeStatusGroup) {
                    bikeStatusGroup.style.display = 'block';
                    bikeStatusInput.value = status;
                }

                openModal('bike-modal');
            });
        });
    }

    // Tab Navigation for Admin Dashboard
    const tabTriggers = document.querySelectorAll('.admin-menu-item[data-tab]');
    const tabContents = document.querySelectorAll('.admin-tab-content');

    if (tabTriggers.length > 0) {
        // Read hash or default to first
        const activeTabHash = window.location.hash ? window.location.hash.substring(1) : null;
        let defaultTab = activeTabHash || 'dashboard';

        const switchTab = (tabId) => {
            tabTriggers.forEach(trigger => {
                if (trigger.getAttribute('data-tab') === tabId) {
                    trigger.classList.add('active');
                } else {
                    trigger.classList.remove('active');
                }
            });

            tabContents.forEach(content => {
                if (content.id === `tab-${tabId}`) {
                    content.classList.add('active');
                } else {
                    content.classList.remove('active');
                }
            });
            window.location.hash = tabId;
        };

        tabTriggers.forEach(trigger => {
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                const tabId = trigger.getAttribute('data-tab');
                switchTab(tabId);
            });
        });

        // Set initial active tab
        switchTab(defaultTab);
    }

    // 6. Hero "Watch Video" — a short intro clip inside a modal
    (function () {
        const watchBtn = document.getElementById('watch-video-btn');
        const introModal = document.getElementById('intro-modal');
        if (!watchBtn || !introModal) { return; }

        const realVideo = document.getElementById('intro-video');
        const canvas = document.getElementById('intro-canvas');

        /* If a real clip is supplied (images/video/intro.mp4) PHP renders a
           <video>; otherwise this draws a 12-second motion intro from the
           same photos the home page uses. */
        const SHOTS = [
            { src: 'images/cyclists_bg.jpg',   title: 'Velocity Rides', note: 'Rent \u00b7 Ride \u00b7 Explore' },
            { src: 'images/mountain_bike.jpg', title: 'Mountain',       note: 'Built for the trail' },
            { src: 'images/road_bike.jpg',     title: 'Road',           note: 'Made for speed' },
            { src: 'images/electric_bike.jpg', title: 'Electric',       note: 'Go further, arrive fresh' },
            { src: 'images/hybrid_bike.jpg',   title: 'Hybrid',         note: 'Every day, every street' }
        ];
        const SHOT_MS = 2400;
        const FADE = 0.35;                       // part of a shot spent cross-fading
        const TOTAL = SHOTS.length * SHOT_MS;

        const toggleBtn = document.getElementById('intro-toggle');
        const fillBar   = document.getElementById('intro-fill');
        const timeLabel = document.getElementById('intro-time');

        const ctx = canvas ? canvas.getContext('2d') : null;
        const W = canvas ? canvas.width : 0;
        const H = canvas ? canvas.height : 0;

        let images  = [];
        let loaded  = false;
        let playing = false;
        let offset  = 0;                         // milliseconds already played
        let stamp   = 0;
        let frameId = null;
        let fresh   = false;                     // skip the fade-in on the very first frame

        const clock = (ms) => Math.floor(ms / 60000) + ':' + String(Math.floor(ms / 1000) % 60).padStart(2, '0');

        function loadShots(done) {
            let pending = SHOTS.length;

            images = SHOTS.map(shot => {
                const img = new Image();
                const settle = () => {
                    pending -= 1;
                    if (pending === 0) { done(); }
                };
                img.onload = settle;
                img.onerror = settle;
                img.src = shot.src;
                return img;
            });
        }

        /* One shot, zoomed slowly from 1.05x to 1.14x with a gentle pan. */
        function drawShot(index, elapsed, alpha) {
            const img = images[index];
            if (!img || !img.width) { return; }

            const p = Math.min(1, Math.max(0, elapsed / SHOT_MS));
            const scale = Math.max(W / img.width, H / img.height) * (1.05 + 0.09 * p);
            const dw = img.width * scale;
            const dh = img.height * scale;

            ctx.globalAlpha = alpha;
            ctx.drawImage(img, (W - dw) / 2 + (p - 0.5) * 26, (H - dh) / 2, dw, dh);
            ctx.globalAlpha = 1;
        }

        function drawCaption(shot, alpha) {
            const scrim = ctx.createLinearGradient(0, H * 0.55, 0, H);
            scrim.addColorStop(0, 'rgba(7, 15, 30, 0)');
            scrim.addColorStop(1, 'rgba(7, 15, 30, 0.8)');

            ctx.globalAlpha = alpha;
            ctx.fillStyle = scrim;
            ctx.fillRect(0, H * 0.55, W, H * 0.45);

            ctx.fillStyle = '#ffffff';
            ctx.font = '700 44px Poppins, "Segoe UI", system-ui, sans-serif';
            ctx.fillText(shot.title, 56, H - 96);

            ctx.fillStyle = 'rgba(226, 240, 255, 0.85)';
            ctx.font = '500 22px Poppins, "Segoe UI", system-ui, sans-serif';
            ctx.fillText(shot.note, 56, H - 56);
            ctx.globalAlpha = 1;
        }

        function draw(now) {
            if (!playing) { return; }

            if (!stamp) { stamp = now; }
            offset = (offset + (now - stamp)) % TOTAL;
            stamp = now;

            const index = Math.floor(offset / SHOT_MS);
            const elapsed = offset - index * SHOT_MS;
            const previous = (index + SHOTS.length - 1) % SHOTS.length;

            let fade = Math.min(1, elapsed / (SHOT_MS * FADE));
            if (fresh) {
                fade = 1;                        // start on the first shot, not mid-blend
                fresh = false;
            }

            ctx.clearRect(0, 0, W, H);
            if (fade < 1) { drawShot(previous, SHOT_MS, 1 - fade); }
            drawShot(index, elapsed, fade);
            drawCaption(SHOTS[index], fade);

            if (fillBar) { fillBar.style.width = (offset / TOTAL * 100).toFixed(2) + '%'; }
            if (timeLabel) { timeLabel.textContent = clock(offset) + ' / ' + clock(TOTAL); }

            frameId = requestAnimationFrame(draw);
        }

        function play() {
            if (!ctx) { return; }

            if (!loaded) {
                loadShots(() => {
                    loaded = true;
                    play();
                });
                return;
            }

            if (playing) { return; }
            playing = true;
            stamp = 0;
            if (toggleBtn) { toggleBtn.textContent = 'Pause'; }
            frameId = requestAnimationFrame(draw);
        }

        function pause() {
            playing = false;
            stamp = 0;
            if (frameId) {
                cancelAnimationFrame(frameId);
                frameId = null;
            }
            if (toggleBtn) { toggleBtn.textContent = 'Play'; }
        }

        watchBtn.addEventListener('click', (event) => {
            event.preventDefault();
            openModal('intro-modal');

            if (realVideo) {
                realVideo.currentTime = 0;
                const started = realVideo.play();
                if (started && started.catch) { started.catch(() => {}); }
                return;
            }

            offset = 0;
            fresh = true;
            play();
        });

        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                if (playing) { pause(); } else { play(); }
            });
        }

        // Closing the modal stops the clip, however it was closed.
        introModal.querySelectorAll('.modal-close, .modal-backdrop').forEach(closer => {
            closer.addEventListener('click', () => {
                pause();
                if (realVideo) { realVideo.pause(); }
            });
        });
    })();

    // 7. Photos — fleet cards and the hero photo open bigger in a lightbox
    (function () {
        const photoModal = document.getElementById('photo-modal');
        if (!photoModal) { return; }

        const fullPhoto = document.getElementById('photo-full');
        const modalTitle = document.getElementById('photo-modal-title');

        const openPhoto = (src, name) => {
            if (!src) { return; }

            fullPhoto.src = src;
            fullPhoto.alt = name || 'Photo';
            if (modalTitle) { modalTitle.textContent = name || 'Photo'; }

            openModal('photo-modal');
        };

        // Any element that carries data-photo (the fleet card images)
        document.querySelectorAll('[data-photo]').forEach(opener => {
            const activate = () => openPhoto(opener.getAttribute('data-photo'),
                                             opener.getAttribute('data-photo-title'));

            opener.addEventListener('click', activate);

            if (opener.tagName !== 'BUTTON') {
                opener.setAttribute('role', 'button');
                opener.setAttribute('tabindex', '0');
                opener.addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        activate();
                    }
                });
            }
        });

        // The hero photo: a click anywhere on it opens it, except on the copy
        // text, the links, the buttons and the alerts.
        const hero = document.querySelector('.hero');
        const heroPhoto = document.querySelector('.hero-photo[data-hero-photo]');

        if (hero && heroPhoto) {
            hero.addEventListener('click', event => {
                if (event.target.closest('a, button, input, select, textarea, label, .alert, .hero-copy')) {
                    return;
                }

                openPhoto(heroPhoto.getAttribute('data-hero-photo'),
                          heroPhoto.getAttribute('data-photo-title'));
            });
        }
    })();
});

// Global custom notification & confirm handlers

/**
 * Toast Notification System
 */
function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    let icon = '✨';
    if (type === 'danger') icon = '⚠️';
    else if (type === 'info') icon = 'ℹ️';
    
    toast.innerHTML = `
        <span class="toast-icon">${icon}</span>
        <span class="toast-message">${message}</span>
        <button class="toast-close">&times;</button>
    `;
    
    container.appendChild(toast);
    
    // Trigger animation
    setTimeout(() => toast.classList.add('show'), 10);
    
    const closeToast = () => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    };
    
    toast.querySelector('.toast-close').addEventListener('click', closeToast);
    
    // Auto-dismiss after 5 seconds
    setTimeout(closeToast, 5000);
}

/**
 * Custom Confirmation Modal Trigger
 */
function showConfirmModal(message, targetUrl, form) {
    const modal = document.getElementById('custom-confirm-modal');
    if (!modal) {
        // Fallback if modal HTML is not present
        if (confirm(message)) {
            if (form) {
                form.submit();
            } else {
                window.location.href = targetUrl;
            }
        }
        return;
    }

    const messageEl = modal.querySelector('.custom-confirm-message');
    if (messageEl) {
        messageEl.textContent = message;
    }

    const confirmBtn = document.getElementById('confirm-modal-yes');
    if (confirmBtn) {
        // Remove existing event listeners by cloning
        const newConfirmBtn = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);

        newConfirmBtn.addEventListener('click', () => {
            if (form) {
                // Protection 3: the form is submitted as it stands, so the
                // CSRF token travels with the action.
                form.submit();
            } else {
                window.location.href = targetUrl;
            }
        });
    }
    
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeConfirmModal() {
    const modal = document.getElementById('custom-confirm-modal');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Helper for deletion confirm check (called via inline onclick / onsubmit)
function confirmDelete(message, event) {
    if (!event) {
        return false; // No event: never let the action through unconfirmed
    }

    event.preventDefault();

    const source = event.currentTarget || event.target;

    // A link keeps its URL; a form (Protection 3) is submitted after confirmation.
    if (source.tagName === 'FORM') {
        showConfirmModal(message, null, source);
    } else {
        const anchor = source.closest('a') || source;
        showConfirmModal(message, anchor.getAttribute('href'));
    }

    return false; // Blocks immediate synchronous navigation
}

// Register global closures
window.showToast = showToast;
window.confirmDelete = confirmDelete;
window.closeConfirmModal = closeConfirmModal;

// Custom Confirmation event bindings during DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
    const confirmCancelBtn = document.getElementById('confirm-modal-no');
    const confirmCloseBtn = document.getElementById('confirm-modal-close');
    const confirmBackdrop = document.getElementById('confirm-modal-backdrop');

    if (confirmCancelBtn) confirmCancelBtn.addEventListener('click', closeConfirmModal);
    if (confirmCloseBtn) confirmCloseBtn.addEventListener('click', closeConfirmModal);
    if (confirmBackdrop) confirmBackdrop.addEventListener('click', closeConfirmModal);
});

/* Category card helper — moved here from index.php so that every line of
   JavaScript lives in js/ (handout §15). */
function filterCategory(cat) {
    const button = document.querySelector('[data-filter="' + cat + '"]');
    if (button) { button.click(); }
}

