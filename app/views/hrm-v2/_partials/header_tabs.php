<?php
/**
 * Shared HRM V2 Page Header, Navigation Pills & Universal Approval Trail Modal
 * Variables expected: $v2Title, $v2Subtitle, $v2Badge (optional), $v2Tabs (optional array of ['key','label','url','icon','active'])
 */
?>
<div class="app__slide-wrapper">
    <div class="card border-0 shadow-sm mb-3" style="border-left: 4px solid #0f6b43 !important;">
        <div class="card-body py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge" style="background:#0f6b43;color:#fff;">HRM V2</span>
                    <?php if (!empty($v2Badge)): ?>
                        <span class="badge bg-light text-dark border"><?= hrmV2E($v2Badge) ?></span>
                    <?php endif; ?>
                </div>
                <h4 class="mb-0 mt-1 fw-bold text-dark"><?= hrmV2E($v2Title ?? 'HRM V2 Module') ?></h4>
                <?php if (!empty($v2Subtitle)): ?>
                    <p class="text-muted small mb-0"><?= hrmV2E($v2Subtitle) ?></p>
                <?php endif; ?>
            </div>
            <?php if (!empty($v2ActionsHtml)): ?>
                <div class="d-flex flex-wrap gap-2">
                    <?= $v2ActionsHtml ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($v2Tabs) && is_array($v2Tabs)): ?>
            <div class="card-footer bg-white border-top py-2 px-3">
                <ul class="nav nav-pills flex-nowrap overflow-auto gap-1" style="scrollbar-width:none;">
                    <?php foreach ($v2Tabs as $v2TabItem): ?>
                        <li class="nav-item">
                            <a class="nav-link py-1 px-3 small text-nowrap <?= !empty($v2TabItem['active']) ? 'active text-white' : 'text-dark bg-light' ?>"
                               style="<?= !empty($v2TabItem['active']) ? 'background:#0f6b43;' : '' ?>"
                               href="<?= hrmV2E($v2TabItem['url']) ?>">
                                <?php if (!empty($v2TabItem['icon'])): ?>
                                    <i class="<?= hrmV2E($v2TabItem['icon']) ?> me-1"></i>
                                <?php endif; ?>
                                <?= hrmV2E($v2TabItem['label']) ?>
                                <?php if (isset($v2TabItem['count'])): ?>
                                    <span class="badge <?= !empty($v2TabItem['active']) ? 'bg-white text-dark' : 'bg-secondary' ?> ms-1"><?= (int) $v2TabItem['count'] ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Shared Approval Audit Trail Modal -->
<div class="modal fade" id="hrmV2TrailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2" style="background:#0f6b43;color:#fff;">
                <h6 class="modal-title mb-0"><i class="fa-solid fa-clock-rotate-left me-2"></i>Approval Audit Trail</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="hrmV2TrailModalBody"></div>
        </div>
    </div>
</div>
<script>
window.hrmV2ShowTrailModal = window.hrmV2ShowTrailModal || function(steps) {
    const body = document.getElementById('hrmV2TrailModalBody');
    if (!body) return;
    let html = '<div class="list-group list-group-flush">';
    (steps || []).forEach(function(s) {
        html += '<div class="list-group-item px-0">'
            + '<div class="d-flex justify-content-between">'
            + '<strong>' + (s.stage || 'Step') + '</strong>'
            + '<span class="badge bg-light text-dark border">' + (s.status || 'Acted') + '</span>'
            + '</div>'
            + '<div class="small text-dark mt-1"><i class="fa-solid fa-user-check me-1 text-success"></i>' + (s.actor || 'System') + '</div>'
            + '<div class="small text-muted">' + (s.acted_at || '') + '</div>'
            + (s.remarks ? '<div class="small text-secondary fst-italic mt-1">"' + s.remarks + '"</div>' : '')
            + '</div>';
    });
    html += '</div>';
    body.innerHTML = html;
    const modal = new bootstrap.Modal(document.getElementById('hrmV2TrailModal'));
    modal.show();
};

window.hrmV2FilterTable = window.hrmV2FilterTable || function(inputEl, tableId) {
    const q = (inputEl.value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    rows.forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
    });
};

window.hrmV2InitSearchSelects = window.hrmV2InitSearchSelects || function() {
    if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.select2 === 'undefined') {
        return;
    }
    const $ = window.jQuery;
    $('.app__slide-wrapper select').each(function() {
        const $el = $(this);
        if ($el.hasClass('select2-hidden-accessible') || $el.data('no-search')) {
            return;
        }
        const $modal = $el.closest('.modal');
        const opts = {
            width: '100%',
            minimumResultsForSearch: 0,
            placeholder: $el.find('option:first').text() || 'Search & select...'
        };
        if ($modal.length) {
            opts.dropdownParent = $modal;
        }
        $el.select2(opts);
    });
};

window.addEventListener('load', function() {
    window.hrmV2InitSearchSelects();
});
</script>
<style>
.app__slide-wrapper .select2-container--default .select2-selection--single {
    height: 33px !important;
    border: 1px solid #ced4da !important;
    border-radius: 6px !important;
    display: flex;
    align-items: center;
    background-color: #fff;
}
.app__slide-wrapper .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 31px !important;
    padding-left: 10px !important;
    padding-right: 26px !important;
    font-size: 13px !important;
    color: #212529 !important;
}
.app__slide-wrapper .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 31px !important;
    right: 4px !important;
}
.app__slide-wrapper .select2-container--default.select2-container--focus .select2-selection--single,
.app__slide-wrapper .select2-container--default.select2-container--open .select2-selection--single {
    border-color: #0f6b43 !important;
    box-shadow: 0 0 0 2px rgba(15, 107, 67, 0.15) !important;
}
.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: #0f6b43 !important;
    color: #ffffff !important;
}
.select2-search--dropdown .select2-search__field {
    border-radius: 5px !important;
    padding: 5px 8px !important;
    font-size: 13px !important;
}
.v2-icon-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 30px !important;
    height: 30px !important;
    min-width: 30px !important;
    padding: 0 !important;
    border-radius: 8px !important;
    font-size: 13px !important;
    text-decoration: none !important;
    transition: all 0.15s ease;
    border: 1px solid transparent;
}
.v2-icon-btn.v2-icon-map { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
.v2-icon-btn.v2-icon-map:hover { background: #2563eb; color: #fff; }
.v2-icon-btn.v2-icon-cam { background: #ecfdf5; color: #0f6b43; border-color: #bbf7d0; }
.v2-icon-btn.v2-icon-cam:hover { background: #0f6b43; color: #fff; }
.v2-icon-btn.v2-icon-mic { background: #f0f9ff; color: #0284c7; border-color: #bae6fd; }
.v2-icon-btn.v2-icon-mic:hover { background: #0284c7; color: #fff; }
</style>
