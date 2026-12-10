<?php
/**
 * Shared Director Admin Pre-Management Approval Card for individual requisition detail pages.
 * Expected variables: $daSourceTable (string), $daSourceId (int)
 */
if (!empty($daSourceTable) && !empty($daSourceId) && function_exists('isDirectorAdmin') && isDirectorAdmin()):
    $daConn = $GLOBALS['db'] ?? ($this->db ?? null);
    $daReqRow = null;
    if ($daConn instanceof mysqli) {
        $daTblEsc = $daConn->real_escape_string((string)$daSourceTable);
        $daSrcIdInt = (int)$daSourceId;
        $daRes = @$daConn->query("
            SELECT id, approve_role, status, director_admin_status, accounts_head_status, request_amount, approved_amount
            FROM approval_requests
            WHERE source_table = '{$daTblEsc}' AND source_id = {$daSrcIdInt}
            ORDER BY id DESC LIMIT 1
        ");
        if ($daRes) {
            $daReqRow = $daRes->fetch_assoc();
        }
    }
    if ($daReqRow):
        $daAppRole = strtolower((string)($daReqRow['approve_role'] ?? ''));
        $daStatus  = strtolower((string)($daReqRow['status'] ?? 'pending'));
        $daStageSt = strtolower((string)($daReqRow['director_admin_status'] ?? 'pending'));
        $daAhSt    = strtolower((string)($daReqRow['accounts_head_status'] ?? ''));
        $daCanAct  = in_array($daStatus, ['pending', 'partially_approved', ''], true)
            && $daStageSt !== 'approved'
            && (
                strpos($daAppRole, 'director_admin') !== false
                || ($daSourceTable === 'project_extra_assets' && $daAhSt === 'approved')
            );
        if ($daCanAct):
            $daAmt = (float)($daReqRow['approved_amount'] > 0 ? $daReqRow['approved_amount'] : ($daReqRow['request_amount'] ?? 0));
?>
<div class="card border-0 shadow-sm mb-3" style="border-left: 4px solid #0284c7 !important; background: #f0f9ff;">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div>
                <h6 class="fw-bold text-info mb-0" style="font-size: 14px;">
                    <i class="fa-solid fa-user-shield me-1"></i> Director Admin Approval (Pre-Management Stage)
                </h6>
                <small class="text-muted">Review and approve to forward this request to Super Admin / Management for final sign-off.</small>
            </div>
            <?php if ($daAmt > 0): ?>
                <span class="badge bg-info-subtle text-dark border border-info-subtle px-2.5 py-1.5">
                    Amount: ৳ <?= number_format($daAmt, 2) ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="row g-2 align-items-end">
            <div class="col-md-7">
                <input type="text" id="daInlineNote" class="form-control form-control-sm" placeholder="Director Admin remarks (optional for approval, required for rejection)...">
            </div>
            <div class="col-md-5 d-flex gap-2">
                <button type="button" class="btn btn-info text-dark btn-sm flex-grow-1 fw-bold shadow-sm" onclick="submitSharedDirectorAdminAction(<?= (int)$daReqRow['id'] ?>, 'approve')">
                    <i class="fa-solid fa-check me-1"></i> Approve &amp; Forward
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm fw-bold shadow-sm" onclick="submitSharedDirectorAdminAction(<?= (int)$daReqRow['id'] ?>, 'reject')">
                    <i class="fa-solid fa-xmark me-1"></i> Reject
                </button>
            </div>
        </div>
    </div>
</div>
<script>
if (typeof submitSharedDirectorAdminAction !== 'function') {
    window.submitSharedDirectorAdminAction = function(reqId, action) {
        const noteEl = document.getElementById('daInlineNote');
        const note = noteEl ? noteEl.value.trim() : '';
        if (action === 'reject' && !note) {
            alert('Please enter remarks before rejecting.');
            if (noteEl) noteEl.focus();
            return;
        }
        const base = (typeof window.base_url !== 'undefined' && window.base_url) ? window.base_url : '<?= $GLOBALS['base_url'] ?? '/TPHL-ERP' ?>';
        const url = action === 'reject'
            ? base + '/approval-requests/reject-director-admin'
            : base + '/approval-requests/approve-director-admin';
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                approval_request_id: reqId,
                note: note || (action === 'reject' ? 'Rejected by Director Admin' : 'Approved by Director Admin')
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data && data.success) {
                window.location.reload();
            } else {
                alert((data && data.message) || 'Failed to process Director Admin action.');
            }
        })
        .catch(() => alert('Network error while processing Director Admin action.'));
    };
}
</script>
<?php
        endif;
    endif;
endif;
?>
