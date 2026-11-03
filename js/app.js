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
function showConfirmModal(message, targetUrl) {
    const modal = document.getElementById('custom-confirm-modal');
    if (!modal) {
        // Fallback if modal HTML is not present
        if (confirm(message)) {
            window.location.href = targetUrl;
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
            window.location.href = targetUrl;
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

// Helper for deletion confirm check (called via inline onclick)
function confirmDelete(message, event) {
    if (event) {
        event.preventDefault();
        const anchor = event.currentTarget || event.target.closest('a');
        const targetUrl = anchor.getAttribute('href');
        showConfirmModal(message, targetUrl);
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

