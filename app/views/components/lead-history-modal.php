<!-- Shared Lead History Timeline Modal -->
<div class="modal fade" id="leadHistoryTimelineModal" tabindex="-1" aria-labelledby="leadHistoryTimelineModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="leadHistoryTimelineModalLabel">
                        <i class="bi bi-clock-history text-info me-2"></i>Lead Complete History
                    </h5>
                    <small class="text-muted" id="leadHistorySubtitle">Loading lead details...</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div id="leadHistorySummaryCard" class="p-3 rounded bg-light border mb-3 d-none"></div>
                <div id="leadHistoryBody">
                    <div class="text-center py-5 text-muted">
                        <div class="spinner-border spinner-border-sm text-info me-2" role="status"></div>
                        Loading timeline...
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.lh-timeline {
    position: relative;
    padding-left: 28px;
}
.lh-timeline::before {
    content: '';
    position: absolute;
    left: 11px;
    top: 6px;
    bottom: 6px;
    width: 2px;
    background: #e2e8f0;
}
.lh-item {
    position: relative;
    margin-bottom: 16px;
}
.lh-item:last-child {
    margin-bottom: 0;
}
.lh-dot {
    position: absolute;
    left: -28px;
    top: 2px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    color: #fff;
    box-shadow: 0 0 0 3px #fff;
}
</style>

<script>
(function () {
    if (window.__leadHistoryModalBound) return;
    window.__leadHistoryModalBound = true;

    function escHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.viewLeadHistoryBtn');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();

        // Close parent Bootstrap dropdown if open
        try {
            const dd = btn.closest('.dropdown');
            const toggle = dd ? dd.querySelector('[data-bs-toggle="dropdown"]') : null;
            if (toggle && typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                const ddInst = bootstrap.Dropdown.getInstance(toggle);
                if (ddInst) ddInst.hide();
            }
        } catch (err) {}

        const leadId = btn.getAttribute('data-lead-id');
        if (!leadId) return;

        const modalEl = document.getElementById('leadHistoryTimelineModal');
        const bodyEl = document.getElementById('leadHistoryBody');
        const subEl = document.getElementById('leadHistorySubtitle');
        const sumEl = document.getElementById('leadHistorySummaryCard');
        if (!modalEl || !bodyEl) return;

        if (subEl) subEl.textContent = 'Lead #' + leadId;
        if (sumEl) {
            sumEl.classList.add('d-none');
            sumEl.innerHTML = '';
        }
        bodyEl.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-info me-2" role="status"></div>Loading timeline...</div>';

        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else if (window.jQuery) {
            window.jQuery(modalEl).modal('show');
        }

        const baseUrl = (typeof window.base_url !== 'undefined' && window.base_url)
            ? window.base_url
            : '<?= $GLOBALS["base_url"] ?? "" ?>';

        fetch(baseUrl + '/lead-history-ajax/' + encodeURIComponent(leadId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.text(); })
        .then(function (txt) {
            let res = null;
            try { res = JSON.parse(txt); } catch (e) {}
            if (!res || !res.success || !res.data) {
                bodyEl.innerHTML = '<div class="alert alert-danger mb-0">' + escHtml((res && res.message) || 'Failed to load lead history.') + '</div>';
                return;
            }

            const lead = res.data.lead || {};
            const events = res.data.events || [];

            if (subEl) {
                const parts = [];
                if (lead.full_name) parts.push(lead.full_name);
                if (lead.phone) parts.push(lead.phone);
                if (lead.project_name) parts.push(lead.project_name);
                subEl.textContent = parts.join(' · ') || ('Lead #' + leadId);
            }

            if (sumEl) {
                const ownerText = lead.current_owner_name
                    ? escHtml(lead.current_owner_name) + (lead.current_team_name ? ' <span class="text-muted">(' + escHtml(lead.current_team_name) + ')</span>' : '')
                    : '<span class="text-danger">Unassigned</span>';
                const badges = [];
                if (lead.is_automated) badges.push('<span class="badge bg-info-subtle text-info border border-info-subtle">Auto</span>');
                if (lead.is_self_added) badges.push('<span class="badge bg-secondary-subtle text-dark border">Self Added</span>');

                sumEl.innerHTML =
                    '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">' +
                        '<div class="small"><strong>Current Owner:</strong> ' + ownerText + '</div>' +
                        '<div class="d-flex gap-1">' + badges.join(' ') + ' <span class="badge bg-primary-subtle text-primary border border-primary-subtle">' + events.length + ' Event(s)</span></div>' +
                    '</div>';
                sumEl.classList.remove('d-none');
            }

            if (events.length === 0) {
                bodyEl.innerHTML = '<div class="text-center text-muted py-4">No history events recorded yet.</div>';
                return;
            }

            const colorMap = {
                'primary': 'bg-primary',
                'success': 'bg-success',
                'info': 'bg-info',
                'warning': 'bg-warning text-dark',
                'danger': 'bg-danger',
                'secondary': 'bg-secondary'
            };

            let html = '<div class="lh-timeline">';
            events.forEach(function (ev, idx) {
                const bg = colorMap[ev.badge_color] || 'bg-secondary';
                const icon = escHtml(ev.icon || 'bi-circle-fill');
                const teamStr = ev.actor_team ? ' <span class="text-muted fw-normal">(' + escHtml(ev.actor_team) + ')</span>' : '';
                html +=
                    '<div class="lh-item">' +
                        '<div class="lh-dot ' + bg + '"><i class="bi ' + icon + '"></i></div>' +
                        '<div class="card border shadow-none mb-0">' +
                            '<div class="card-body py-2 px-3">' +
                                '<div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">' +
                                    '<span class="fw-semibold text-dark small">' + (idx + 1) + '. ' + escHtml(ev.title) + '</span>' +
                                    '<span class="text-muted" style="font-size:11px;"><i class="bi bi-clock me-1"></i>' + escHtml(ev.formatted_time) + '</span>' +
                                '</div>' +
                                '<div class="small mb-1">' +
                                    '<i class="bi bi-person-badge me-1 text-primary"></i><strong>' + escHtml(ev.actor_name) + '</strong>' + teamStr +
                                '</div>' +
                                (ev.contribution ? '<div class="text-muted" style="font-size:12px;">' + escHtml(ev.contribution) + '</div>' : '') +
                            '</div>' +
                        '</div>' +
                    '</div>';
            });
            html += '</div>';
            bodyEl.innerHTML = html;
        })
        .catch(function () {
            bodyEl.innerHTML = '<div class="alert alert-danger mb-0">Network error while loading lead history.</div>';
        });
    }, true);
})();
</script>
