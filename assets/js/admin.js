jQuery(document).ready(function ($) {
    // Initialize Datepickers
    if ($.fn.datepicker) {
        $('.wpcpd-datepicker').datepicker({
            dateFormat: 'yy-mm-dd'
        });
    }

    var statsChart = null;

    function loadStats(range, start, end) {
        var data = {
            action: 'wpcpd_get_stats',
            nonce: wpcpd_vars.nonce,
            range: range
        };

        if (range === 'custom') {
            data.start_date = start;
            data.end_date = end;
        }

        $('.wpcpd-stats-wrap').css('opacity', '0.6');

        $.post(wpcpd_vars.ajax_url, data, function (res) {
            $('.wpcpd-stats-wrap').css('opacity', '1');
            if (res.success) {
                renderSummary(res.data.summary);
                renderChart(res.data.chart);
                renderLists(res.data.top_subscribers, res.data.top_products);
            }
        });
    }

    function renderSummary(summary) {
        $('#wpcpd-stat-total').text(summary.total);
        $('#wpcpd-stat-pending').text(summary.pending);
        $('#wpcpd-stat-notified').text(summary.notified);
        $('#wpcpd-stat-returned').text(summary.returned);
    }

    function renderChart(data) {
        const ctx = document.getElementById('wpcpd-activity-chart');
        if (!ctx || typeof Chart === 'undefined') return;

        if (statsChart) statsChart.destroy();

        statsChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'New Subscribers',
                        data: data.subscribers,
                        borderColor: '#111827',
                        backgroundColor: 'rgba(17, 24, 39, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Notifications Sent',
                        data: data.notifications,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Returned Users',
                        data: data.returned,
                        borderColor: '#8b5cf6',
                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
    }

    function renderLists(subs, prods) {
        var $subsList = $('#wpcpd-top-subscribers-list');
        var $prodsList = $('#wpcpd-top-products-list');

        $subsList.empty();
        if (subs.length > 0) {
            subs.forEach(function (item, index) {
                var content = item.user_link ? `<a href="${item.user_link}"><strong>${item.identifier}</strong></a>` : `<strong>${item.identifier}</strong>`;
                $subsList.append(`
                    <li>
                        <span class="wpcpd-rank">${index + 1}</span>
                        <div class="wpcpd-list-content">${content}</div>
                        <div class="wpcpd-list-stats"><span class="stat-count">${item.count}</span></div>
                    </li>
                `);
            });
        } else {
            $subsList.append('<li class="no-data">No data found.</li>');
        }

        $prodsList.empty();
        if (prods.length > 0) {
            prods.forEach(function (item, index) {
                var content = item.link ? `<a href="${item.link}"><strong>${item.name}</strong></a>` : `<strong>${item.name}</strong>`;
                $prodsList.append(`
                    <li>
                        <span class="wpcpd-rank">${index + 1}</span>
                        <div class="wpcpd-list-content">${content}</div>
                        <div class="wpcpd-list-stats"><span class="stat-count">${item.count}</span></div>
                    </li>
                `);
            });
        } else {
            $prodsList.append('<li class="no-data">No data found.</li>');
        }
    }

    // Filter Button Click
    $('.wpcpd-filter-btn').on('click', function () {
        var range = $(this).data('range');
        $('.wpcpd-filter-btn').removeClass('active');
        $(this).addClass('active');

        if (range === 'custom') {
            $('.wpcpd-custom-range').fadeIn();
        } else {
            $('.wpcpd-custom-range').hide();
            loadStats(range);
        }
    });

    $('#wpcpd-apply-custom').on('click', function () {
        var start = $('#wpcpd-stats-start').val();
        var end = $('#wpcpd-stats-end').val();
        loadStats('custom', start, end);
    });

    // Initial Load
    if ($('.wpcpd-stats-wrap').length) {
        loadStats('7d');
    }

    // AJAX Unsubscribe in Admin Table
    $('.wpcpd-admin-unsubscribe').on('click', function (e) {
        e.preventDefault();
        const $btn = $(this);
        const id = $btn.data('id');
        const nonce = $btn.data('nonce');

        if (!confirm('Are you sure you want to unsubscribe this user?')) {
            return;
        }

        $btn.css('opacity', '0.5').css('pointer-events', 'none');

        $.ajax({
            url: wpcpd_vars.ajax_url,
            type: 'POST',
            data: {
                action: 'wpcpd_admin_unsubscribe',
                id: id,
                nonce: nonce
            },
            success: function (response) {
                if (response.success) {
                    const $cell = $btn.closest('td');
                    $cell.find('.wpcpd-status-badge')
                        .removeClass('status-pending status-notified status-returned')
                        .addClass('status-unsubscribed')
                        .text('Unsubscribed');
                    $btn.remove();
                    $cell.find('br').remove();
                } else {
                    alert(response.data.message || 'Failed to unsubscribe.');
                    $btn.css('opacity', '1').css('pointer-events', 'auto');
                }
            },
            error: function () {
                alert('An error occurred.');
                $btn.css('opacity', '1').css('pointer-events', 'auto');
            }
        });
    });
});
