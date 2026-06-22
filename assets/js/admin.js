// assets/js/admin.js

document.addEventListener('DOMContentLoaded', () => {
    // 1. Confirmation for destructive actions
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            const confirmed = confirm('Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.');
            if (!confirmed) {
                e.preventDefault();
            }
        });
    });

    // 2. Real-time Top Up Notifications for Admin Dashboard
    // Initialize timestamp to current time (Unix timestamp in seconds)
    let lastCheckedTime = Math.floor(Date.now() / 1000);
    
    // Create container for floating toast notifications
    const toastContainer = document.createElement('div');
    toastContainer.id = 'admin-toast-container';
    toastContainer.style.position = 'fixed';
    toastContainer.style.top = '20px';
    toastContainer.style.right = '20px';
    toastContainer.style.zIndex = '9999';
    toastContainer.style.display = 'flex';
    toastContainer.style.flexDirection = 'column';
    toastContainer.style.gap = '10px';
    document.body.appendChild(toastContainer);

    // Browser audio synthesizer (Web Audio API)
    function playNotificationSound() {
        try {
            const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            
            // Beep 1
            const osc1 = audioCtx.createOscillator();
            const gain1 = audioCtx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(587.33, audioCtx.currentTime); // D5
            gain1.gain.setValueAtTime(0.1, audioCtx.currentTime);
            gain1.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.15);
            osc1.connect(gain1);
            gain1.connect(audioCtx.destination);
            osc1.start();
            osc1.stop(audioCtx.currentTime + 0.15);

            // Beep 2 (Chime chord)
            setTimeout(() => {
                const osc2 = audioCtx.createOscillator();
                const gain2 = audioCtx.createGain();
                osc2.type = 'sine';
                osc2.frequency.setValueAtTime(783.99, audioCtx.currentTime); // G5
                gain2.gain.setValueAtTime(0.1, audioCtx.currentTime);
                gain2.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.25);
                osc2.connect(gain2);
                gain2.connect(audioCtx.destination);
                osc2.start();
                osc2.stop(audioCtx.currentTime + 0.25);
            }, 100);
            
        } catch (e) {
            console.warn("Audio Context blocked or not supported:", e);
        }
    }

    // Function to display neon toast notification
    function showToastNotification(order) {
        const toast = document.createElement('div');
        toast.className = 'glass';
        toast.style.width = '320px';
        toast.style.padding = '1rem 1.25rem';
        toast.style.background = 'rgba(30, 41, 59, 0.95)';
        toast.style.backdropFilter = 'blur(10px)';
        toast.style.border = '2px solid #00D4FF';
        toast.style.borderRadius = '12px';
        toast.style.color = '#F8FAFC';
        toast.style.boxShadow = '0 0 15px rgba(0, 212, 255, 0.3)';
        toast.style.cursor = 'pointer';
        toast.style.transition = 'all 0.3s ease';
        toast.style.transform = 'translateX(100px)';
        toast.style.opacity = '0';

        // Title and body content
        toast.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                <span style="font-weight:700; color:#FFB800; font-size:0.9rem; display:flex; align-items:center; gap:0.25rem;">
                    🔔 Transaksi Masuk Baru!
                </span>
                <span style="font-size:0.75rem; color:#94A3B8;">Baru saja</span>
            </div>
            <div style="font-size:0.85rem; line-height:1.4;">
                Ada top up <strong>${order.game_name}</strong> - <span style="color:#00D4FF; font-weight:600;">${order.product_name}</span>.<br>
                Jumlah: <span style="font-weight:700; color:#10B981;">Rp ${new Intl.NumberFormat('id-ID').format(order.amount)}</span>
            </div>
            <div style="font-size:0.7rem; color:#94A3B8; margin-top:0.4rem; text-decoration:underline; font-style:italic;">
                Klik untuk mengelola transaksi (${order.invoice_number})
            </div>
        `;

        // Redirect admin to manage page on click
        toast.addEventListener('click', () => {
            // Find base path dynamically
            const basePath = window.location.pathname.substring(0, window.location.pathname.indexOf('/admin/'));
            window.location.href = basePath + '/admin/transactions.php?search=' + encodeURIComponent(order.invoice_number);
        });

        toastContainer.appendChild(toast);

        // Slide-in animation
        setTimeout(() => {
            toast.style.transform = 'translateX(0)';
            toast.style.opacity = '1';
        }, 50);

        // Slide-out and remove after 6 seconds
        setTimeout(() => {
            toast.style.transform = 'translateX(150px)';
            toast.style.opacity = '0';
            setTimeout(() => {
                toast.remove();
            }, 300);
        }, 6000);
    }

    // Polling function
    function checkNewOrders() {
        // Find base path dynamically
        const currentPath = window.location.pathname;
        const basePath = currentPath.substring(0, currentPath.indexOf('/admin/'));
        
        fetch(`${basePath}/admin/get_new_orders.php?since=${lastCheckedTime}`)
            .then(response => {
                if (!response.ok) throw new Error('Network error');
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    // Update timestamp to match response timestamp to avoid missing orders
                    lastCheckedTime = data.timestamp;

                    // If there are new orders, alert the admin
                    if (data.orders && data.orders.length > 0) {
                        data.orders.forEach(order => {
                            showToastNotification(order);
                        });
                        playNotificationSound();
                    }
                }
            })
            .catch(error => {
                console.debug('Notification poll quiet error:', error);
            });
    }

    // Only start polling if the user is in the admin panel area
    if (window.location.pathname.includes('/admin/')) {
        // Initial poll delay to avoid immediately showing historic transactions on page load
        setTimeout(() => {
            // Check for new orders every 7 seconds
            setInterval(checkNewOrders, 7000);
        }, 2000);
    }
});
