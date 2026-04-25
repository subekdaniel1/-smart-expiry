/**
 * Smart Expiry Tracker - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
        });
    }

    // Auto-refresh dashboard stats every 60 seconds
    if (document.querySelector('.stats-grid')) {
        setInterval(loadDashboardStats, 60000);
        loadDashboardStats();
    }

    // Auto-refresh alert badge every 30 seconds on any authenticated page
    setInterval(updateAlertBadge, 30000);
    updateAlertBadge();

    // Confirm delete actions
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });

    // Close sidebar on outside click (mobile)
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('open')) {
            if (!sidebar.contains(e.target) && e.target !== menuToggle) {
                sidebar.classList.remove('open');
            }
        }
    });

    // Initialize expiry trend chart on reports page
    const trendCanvas = document.getElementById('expiryTrendChart');
    if (trendCanvas && typeof expiryTrendData !== 'undefined') {
        drawBarChart(
            'expiryTrendChart',
            expiryTrendData.labels,
            expiryTrendData.data,
            expiryTrendData.colors
        );
    }
});

// Load Dashboard Stats via AJAX
function loadDashboardStats() {
    fetch('api/get_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStatValue('total-products', data.stats.total_products);
                updateStatValue('active-products', data.stats.active_products);
                updateStatValue('expiring-soon', data.stats.expiring_soon);
                updateStatValue('expired-count', data.stats.expired);
                updateStatValue('inventory-value', '\u20A6' + parseFloat(data.stats.total_value).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                updateStatValue('total-waste', '\u20A6' + parseFloat(data.stats.total_waste).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            }
        })
        .catch(err => console.error('Stats load error:', err));
}

function updateStatValue(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
}

// Mark alert as read
function markAlertRead(alertId) {
    fetch('api/mark_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ alert_id: alertId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const alertEl = document.querySelector('[data-alert-id="' + alertId + '"]');
            if (alertEl) {
                alertEl.classList.remove('unread');
                alertEl.style.opacity = '0.6';
                const actions = alertEl.querySelector('.alert-actions');
                if (actions) actions.style.display = 'none';
            }
            updateAlertBadge();
        }
    })
    .catch(err => console.error('Mark read error:', err));
}

// Mark all alerts as read
function markAllRead() {
    fetch('api/mark_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ mark_all: 1 })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelectorAll('.alert-item.unread').forEach(el => {
                el.classList.remove('unread');
                el.style.opacity = '0.6';
            });
            document.querySelectorAll('.alert-actions').forEach(el => {
                el.style.display = 'none';
            });
            updateAlertBadge();
        }
    })
    .catch(err => console.error('Mark all read error:', err));
}

function updateAlertBadge() {
    fetch('api/get_alerts.php?count=1')
        .then(response => response.json())
        .then(data => {
            const badges = document.querySelectorAll('.badge-count');
            badges.forEach(badge => {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            });
        })
        .catch(err => console.error('Badge update error:', err));
}

function loadAlerts() {
    // This can be implemented to refresh the alerts list dynamically
    console.log('Alerts refreshed');
}

// Chart drawing helper (simple canvas charts)
function drawBarChart(canvasId, labels, data, colors) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const dpr = window.devicePixelRatio || 1;
    const rect = canvas.getBoundingClientRect();
    canvas.width = rect.width * dpr;
    canvas.height = rect.height * dpr;
    ctx.scale(dpr, dpr);
    
    const width = rect.width;
    const height = rect.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;
    const barWidth = Math.max(10, (chartWidth / labels.length) - 10);
    const maxValue = Math.max(...data, 1);
    
    ctx.clearRect(0, 0, width, height);
    
    data.forEach((value, index) => {
        const barHeight = (value / maxValue) * chartHeight;
        const x = padding + index * (barWidth + 10);
        const y = height - padding - barHeight;
        
        ctx.fillStyle = colors[index] || '#2563eb';
        ctx.fillRect(x, y, barWidth, barHeight);
        
        // Label
        ctx.fillStyle = '#64748b';
        ctx.font = '12px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(labels[index], x + barWidth / 2, height - padding + 20);
        
        // Value
        ctx.fillStyle = '#1e293b';
        ctx.fillText(value, x + barWidth / 2, y - 5);
    });
}

