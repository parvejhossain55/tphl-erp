<?php
/**
 * View: My Work - Personal Workspace (Single Page, Zero Reload AJAX)
 */

$tab = $tab ?? 'all';
$search = $search ?? '';
$priorityFilter = $priorityFilter ?? '';
$statusFilter = $statusFilter ?? '';
$metricFilter = $metricFilter ?? '';

$overdueCount = $overdueCount ?? 0;
$dueTodayCount = $dueTodayCount ?? 0;
$next7DaysCount = $next7DaysCount ?? 0;
$waitingReviewCount = $waitingReviewCount ?? 0;
$openTasksCount = $openTasksCount ?? 0;
$completedTasksCount = $completedTasksCount ?? 0;
$tasks = $tasks ?? [];
$reviewTasks = $reviewTasks ?? [];
$reviewTasksCount = $reviewTasksCount ?? count($reviewTasks);
$blockedTask = $blockedTask ?? null;

// Date range for "Next 7 days" card
$next7Start = date('j F', strtotime('+1 day'));
$next7End = date('j F', strtotime('+7 days'));
$todayDateFormatted = date('j F');
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
.my-work-workspace {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    color: #142D26;
    background-color: #F8FAF9;
    min-height: calc(100vh - 80px);
    padding: 24px 28px 40px;
}

/* Page Header */
.mw-header-tag {
    font-weight: 700;
    font-size: 10.5px;
    line-height: 13px;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    color: #65776F;
    margin-bottom: 4px;
}

.mw-header-title {
    font-weight: 700;
    font-size: 29px;
    line-height: 35px;
    color: #142D26;
    margin-bottom: 4px;
}

.mw-header-subtitle {
    font-weight: 400;
    font-size: 13.5px;
    line-height: 16px;
    color: #65776F;
    margin-bottom: 0;
}

.mw-btn-create {
    background-color: #087F5B;
    color: #FFFFFF !important;
    font-weight: 700;
    font-size: 12.5px;
    line-height: 15px;
    padding: 10px 18px;
    border-radius: 6px;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: background-color 0.2s ease;
    text-decoration: none;
    cursor: pointer;
}

.mw-btn-create:hover {
    background-color: #066649;
    color: #FFFFFF !important;
}

/* Scope Tabs */
.mw-tabs-wrap {
    border-bottom: 1px solid #E2EAE5;
    margin-top: 24px;
    margin-bottom: 20px;
    display: flex;
    gap: 28px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    white-space: nowrap;
}

.mw-tabs-wrap::-webkit-scrollbar {
    display: none;
}

.mw-tab-item {
    font-weight: 700;
    font-size: 13px;
    line-height: 16px;
    color: #65776F;
    padding-bottom: 12px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    position: relative;
    cursor: pointer;
    flex-shrink: 0;
    white-space: nowrap;
    transition: color 0.15s ease;
}

.mw-tab-badge {
    font-size: 11px;
    font-weight: 700;
    line-height: 1;
    padding: 3px 7px;
    border-radius: 999px;
    background-color: #EDF2EF;
    color: #4D625A;
    transition: background-color 0.15s ease, color 0.15s ease;
}

.mw-tab-item.active .mw-tab-badge {
    background-color: #E3F6EE;
    color: #087F5B;
}

.mw-tab-item:hover {
    color: #142D26;
}

.mw-tab-item.active {
    color: #087F5B;
}

.mw-tab-item.active::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 0;
    right: 0;
    height: 2px;
    background-color: #087F5B;
}

/* Task detail drawer (right side) */
.mw-td-backdrop { position: fixed; inset: 0; background: rgba(20,45,38,.35); z-index: 9996; opacity: 0; visibility: hidden; transition: opacity .25s ease, visibility .25s ease; }
.mw-td-backdrop.show { opacity: 1; visibility: visible; }
.mw-td { position: fixed; top: 0; right: 0; bottom: 0; left: 51.25%; background: #fff; z-index: 9997; border-left: 1px solid #E2EAE5; box-shadow: -12px 0 40px rgba(0,0,0,.12); display: flex; flex-direction: column; transform: translateX(100%); transition: transform .32s cubic-bezier(.16,1,.3,1); font-family: 'Inter', sans-serif; }
.mw-td.show { transform: translateX(0); }
@media (max-width: 1100px) { .mw-td { left: 35%; } }
@media (max-width: 768px) { .mw-td { left: 0; } }
.mw-td-body { flex: 1; overflow-y: auto; padding: 14px 1.75% 16px 1.75%; }
.mw-td-top { display: flex; justify-content: space-between; align-items: center; font-size: 12px; line-height: 15px; color: #65776F; }
.mw-td-top-right { display: inline-flex; align-items: center; gap: 8px; }
.mw-td-remind-btn { background: #F0FAF6; border: 1px solid #BBE3D0; color: #087F5B; border-radius: 6px; padding: 5px 11px; font-family: 'Inter', sans-serif; font-size: 12px; font-weight: 600; line-height: 14px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s ease; }
.mw-td-remind-btn:hover:not(:disabled) { background: #087F5B; border-color: #087F5B; color: #FFFFFF; }
.mw-td-remind-btn:disabled { opacity: 0.65; cursor: not-allowed; }
.mw-td-close { background: none; border: 0; color: #65776F; font-size: 16px; cursor: pointer; padding: 4px; }
.mw-td-title { font-size: 24px; line-height: 29px; font-weight: 700; color: #142D26; margin: 14px 0 12px; }
.mw-td-pills { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
.mw-td-pill { font-size: 11.5px; line-height: 14px; font-weight: 700; padding: 5px 10px; border-radius: 6px; background: #EDF2EF; color: #65776F; }
.mw-td-pill.status { background: #EEF3FC; color: #4364A5; }
.mw-td-pill.overdue { background: #FFF5E2; color: #9A6216; }
.mw-td-tabs { display: flex; gap: 22px; align-items: center; border-bottom: 1px solid #E2EAE5; margin-bottom: 16px; }
.mw-td-tabs .mw-td-remind-btn { margin-left: auto; margin-bottom: 6px; }
.mw-td-tab { background: none; border: 0; padding: 0 0 9px; font-size: 13px; line-height: 16px; font-weight: 700; color: #65776F; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.mw-td-tab.active { color: #087F5B; border-bottom-color: #087F5B; }
.mw-td-blocked { background: #FFF5E2; color: #9A6216; border-radius: 8px; padding: 14px 16px; margin-bottom: 20px; }
.mw-td-blocked strong { display: block; font-size: 14px; line-height: 17px; }
.mw-td-blocked span { font-size: 12px; line-height: 15px; }
.mw-td-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 24px; margin-bottom: 18px; }
.mw-td-label { font-size: 11.5px; line-height: 14px; color: #65776F; margin-bottom: 6px; }
.mw-td-val { font-size: 13px; line-height: 16px; font-weight: 700; color: #142D26; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.mw-td-val.plain { font-weight: 400; }
.mw-td-val.late { color: #9A6216; }
.mw-td-avatar { width: 24px; height: 24px; border-radius: 50%; background: #E9F5EF; color: #087F5B; font-size: 10.5px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
.mw-td-sec { border-top: 1px solid #E2EAE5; padding-top: 16px; margin-top: 4px; margin-bottom: 20px; }
.mw-td-sec h4 { font-family: 'Inter', sans-serif; font-size: 16px; line-height: 19px; font-weight: 700; color: #142D26; margin: 0 0 14px 0; }
.mw-td-sec-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
.mw-td-sec-head h4 { margin: 0; }
.mw-cl-counter-badge { font-family: 'Inter', sans-serif; font-style: normal; font-weight: 700; font-size: 12px; line-height: 15px; text-align: right; color: #087F5B; }
.mw-cl-progress-bar { width: 100%; height: 5px; background: #EDF2EF; border-radius: 99px; overflow: hidden; margin-bottom: 16px; }
.mw-cl-progress-fill { height: 100%; background: #087F5B; border-radius: 99px; transition: width 0.25s ease; }
.mw-cl-item { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; cursor: pointer; user-select: none; outline: none !important; }
.mw-cl-item:focus, .mw-cl-item:focus-visible, .mw-cl-item:active { outline: none !important; box-shadow: none !important; }
.mw-cl-box { width: 16px; height: 16px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; transition: all 0.15s ease; outline: none !important; }
.mw-cl-box:focus, .mw-cl-box:focus-visible, .mw-cl-box:active { outline: none !important; box-shadow: none !important; }
.mw-cl-box.checked { background: #087F5B; border: 1px solid #087F5B; color: #FFFFFF; }
.mw-cl-box.unchecked { background: #FFFFFF; border: 1.5px solid #CCD7D0; }
.mw-cl-item-text { font-family: 'Inter', sans-serif; font-style: normal; font-size: 13.5px; line-height: 16px; font-weight: 400; transition: color 0.15s ease; border: none !important; outline: none !important; box-shadow: none !important; display: inline-block; }
.mw-cl-item-text:focus, .mw-cl-item-text:focus-visible, .mw-cl-item-text:active { outline: none !important; border: none !important; box-shadow: none !important; }
.mw-cl-item-text.checked { color: #65776F; border: none !important; outline: none !important; }
.mw-cl-item-text.unchecked { color: #142D26; border: none !important; outline: none !important; }
.mw-td-text { font-size: 13px; line-height: 16px; color: #65776F; }
.mw-td-text ul, .mw-td-text ol { padding-left: 18px; margin: 0; }
.mw-td-empty { font-size: 12.5px; color: #8A9992; }
.mw-td-file { display: flex; justify-content: space-between; align-items: center; background: #F5F7F6; border-radius: 6px; padding: 12px 14px; font-size: 12.5px; color: #142D26; text-decoration: none; }
.mw-td-file-left { display: flex; align-items: center; gap: 10px; font-family: 'Inter', sans-serif; font-size: 12.5px; line-height: 15px; color: #142D26; }
.mw-td-file-icon { color: #65776F; font-size: 15px; }
.mw-td-file-size { font-family: 'Inter', sans-serif; font-size: 11px; line-height: 13px; text-align: right; color: #65776F; }
.mw-activity-item { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 14px; }
.mw-act-avatar { width: 24px; height: 24px; border-radius: 50%; background: #E9F5EF; color: #087F5B; font-family: 'Inter', sans-serif; font-weight: 700; font-size: 10.5px; line-height: 13px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.mw-act-head { font-family: 'Inter', sans-serif; font-weight: 700; font-size: 11.5px; line-height: 14px; color: #142D26; margin-bottom: 3px; }
.mw-act-time { font-weight: 400; color: #65776F; }
.mw-act-comment { font-family: 'Inter', sans-serif; font-weight: 400; font-size: 12.5px; line-height: 16px; color: #65776F; word-break: break-word; }
.mw-act-mention { color: #087F5B; font-weight: 600; background: #E9F5EF; padding: 1px 5px; border-radius: 4px; display: inline-block; }
.mw-act-attach-chip { display: inline-flex; align-items: center; gap: 8px; background: #F5F7F6; border: 1px solid #E2EAE5; border-radius: 6px; padding: 6px 12px; margin-top: 6px; text-decoration: none; color: #142D26; font-size: 12px; font-weight: 500; transition: background .15s ease; }
.mw-act-attach-chip:hover { background: #EDF2EF; color: #087F5B; }
.mw-act-attach-chip i { color: #65776F; font-size: 13px; }
.mw-act-system { font-family: 'Inter', sans-serif; font-style: normal; font-weight: 400; font-size: 11.5px; line-height: 14px; color: #65776F; margin-bottom: 12px; }
.mw-figma-comment-box { position: relative; background: #FFFFFF; border: 1px solid #E2EAE5; border-radius: 8px; padding: 10px 42px 10px 14px; margin-top: 14px; }
.mw-figma-comment-input { width: 100%; border: none; outline: none; background: transparent; font-family: 'Inter', sans-serif; font-weight: 400; font-size: 12.5px; line-height: 15px; color: #142D26; resize: none; padding: 0; }
.mw-figma-comment-input::placeholder { color: #8A9992; }
.mw-figma-comment-actions { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: flex; align-items: center; }
.mw-figma-icon-btn { border: none; background: transparent; color: #65776F; cursor: pointer; padding: 6px; display: flex; align-items: center; justify-content: center; font-size: 14px; border-radius: 4px; transition: color .15s ease, background .15s ease; }
.mw-figma-icon-btn:hover { color: #087F5B; background: #F5F7F6; }
.mw-comment-file-preview { display: none; align-items: center; justify-content: space-between; background: #F5F7F6; border: 1px solid #E2EAE5; border-radius: 6px; padding: 6px 10px; margin-top: 8px; font-size: 12px; color: #142D26; }
.mw-comment-file-preview.show { display: flex; }
.mw-comment-file-preview .file-remove { color: #E03131; cursor: pointer; padding: 2px 6px; font-size: 13px; }
/* Mentions dropdown popup */
.mw-mention-popup { position: absolute; bottom: 100%; left: 0; right: 0; margin-bottom: 6px; background: #FFFFFF; border: 1px solid #E2EAE5; border-radius: 8px; box-shadow: 0 10px 28px rgba(20,45,38,.12); max-height: 260px; overflow-y: auto; z-index: 1000; display: none; }
.mw-mention-popup.show { display: block; }
.mw-mention-item { display: flex; align-items: center; gap: 10px; padding: 8px 12px; cursor: pointer; transition: background .12s ease; }
.mw-mention-item:hover, .mw-mention-item.selected { background: #E9F5EF; }
.mw-mention-avatar { width: 22px; height: 22px; border-radius: 50%; object-fit: cover; flex-shrink: 0; background: #E9F5EF; color: #087F5B; font-size: 9.5px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
.mw-mention-name { font-size: 12.5px; font-weight: 600; color: #142D26; }
.mw-mention-role { font-size: 11px; color: #65776F; margin-left: auto; }
.mw-td-comment { border: 1px solid #E2EAE5; border-radius: 8px; padding: 12px 14px; font-size: 12.5px; color: #8A9992; margin-top: 14px; }
.mw-td-foot { border-top: 1px solid #E2EAE5; padding: 14px 20px; }
.mw-td-foot-actions { display: flex; gap: 10px; align-items: center; justify-content: flex-start; }
.mw-td-btn { background: #FFFFFF; border: 1px solid #E2EAE5; border-radius: 8px; padding: 9px 16px; font-family: 'Inter', sans-serif; font-size: 12.5px; line-height: 15px; font-weight: 700; color: #142D26; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
.mw-td-btn.primary { margin-left: 0; background: #EDF2EF; border-color: #EDF2EF; color: #8A9992; }
.mw-td-btn.green { background: #087F5B; border-color: #087F5B; color: #FFFFFF; }
.mw-td-btn.green:hover { background: #076b4d; }
.mw-td-btn:disabled,
.mw-td-btn[disabled] { background: #F5F7F6 !important; border-color: #E2EAE5 !important; color: #A3B3AA !important; cursor: not-allowed !important; opacity: 0.75; box-shadow: none !important; }
.mw-td-note { font-family: 'Inter', sans-serif; font-size: 11.5px; line-height: 15px; color: #65776F; margin-top: 8px; }
/* Reviewer specific styling */
.mw-rev-banner { background: #F4EFFA; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px; }
.mw-rev-banner-title { font-family: 'Inter', sans-serif; font-size: 15px; font-weight: 700; line-height: 18px; color: #7757AB; margin-bottom: 4px; }
.mw-rev-banner-sub { font-family: 'Inter', sans-serif; font-size: 12px; line-height: 15px; color: #65776F; }
.mw-td-pill.in-review { background: #F4EFFA; color: #7757AB; }
.mw-rev-summary-title { font-family: 'Inter', sans-serif; font-weight: 700; font-size: 17px; line-height: 21px; color: #142D26; margin: 0 0 8px 0; }
.mw-rev-summary-text { font-family: 'Inter', sans-serif; font-weight: 400; font-size: 13px; line-height: 19px; color: #65776F; }
.mw-rev-note-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.mw-rev-note-label { font-family: 'Inter', sans-serif; font-weight: 700; font-size: 12.5px; line-height: 15px; color: #142D26; }
.mw-rev-note-req { font-family: 'Inter', sans-serif; font-weight: 400; font-size: 11px; line-height: 13px; color: #65776F; text-align: right; }
.mw-rev-textarea { width: 100%; background: #FFFFFF; border: 1px solid #E2EAE5; border-radius: 8px; padding: 12px 14px; font-family: 'Inter', sans-serif; font-size: 13px; line-height: 18px; color: #142D26; resize: vertical; min-height: 72px; outline: none; }
.mw-rev-textarea::placeholder { color: #8A9992; }
.mw-rev-textarea:focus { border-color: #087F5B; }
/* Delete Confirmation Modal */
.mw-confirm-backdrop { position: fixed; inset: 0; background: rgba(20,45,38,.45); z-index: 10040; opacity: 0; visibility: hidden; transition: opacity .2s ease, visibility .2s ease; backdrop-filter: blur(2px); }
.mw-confirm-backdrop.show { opacity: 1; visibility: visible; }
.mw-confirm-modal { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%) scale(.95); background: #ffffff; border: 1px solid #E2EAE5; border-radius: 12px; box-shadow: 0 20px 48px rgba(20,45,38,.2); z-index: 10045; width: 92%; max-width: 440px; padding: 24px; opacity: 0; visibility: hidden; transition: transform .22s cubic-bezier(.16,1,.3,1), opacity .22s ease, visibility .22s ease; font-family: 'Inter', sans-serif; }
.mw-confirm-modal.show { opacity: 1; visibility: visible; transform: translate(-50%, -50%) scale(1); }
.mw-confirm-icon { width: 44px; height: 44px; border-radius: 50%; background: #FFE3E3; color: #E03131; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; margin-bottom: 14px; }
.mw-confirm-title { font-size: 17px; font-weight: 700; color: #142D26; margin: 0 0 8px 0; }
.mw-confirm-desc { font-size: 13px; line-height: 19px; color: #65776F; margin: 0 0 20px 0; }
.mw-confirm-actions { display: flex; justify-content: flex-end; gap: 10px; }
.mw-confirm-btn { border-radius: 8px; padding: 8px 16px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1px solid transparent; transition: all .15s ease; font-family: 'Inter', sans-serif; }
.mw-confirm-btn.cancel { background: #FFFFFF; border-color: #E2EAE5; color: #142D26; }
.mw-confirm-btn.cancel:hover { background: #F5F7F6; }
.mw-confirm-btn.danger { background: #E03131; color: #FFFFFF; }
.mw-confirm-btn.danger:hover { background: #C92A2A; }
.mw-confirm-btn:disabled { opacity: 0.6; cursor: not-allowed; }
/* Owner Feedback & Satisfaction Rating Box */
.mw-feedback-card { background: #F8FAF9; border: 1px solid #D8E3DD; border-radius: 10px; padding: 16px 18px; margin-top: 18px; margin-bottom: 20px; }
.mw-feedback-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.mw-feedback-title { font-family: 'Inter', sans-serif; font-size: 14px; font-weight: 700; color: #142D26; display: flex; align-items: center; gap: 6px; margin: 0; }
.mw-rating-stars-wrap { display: inline-flex; align-items: center; gap: 4px; }
.mw-star-btn { background: none; border: none; font-size: 20px; color: #D1DDD6; cursor: pointer; padding: 2px 3px; line-height: 1; transition: color .15s ease, transform .1s ease; }
.mw-star-btn.active, .mw-star-btn.hovered { color: #F59F00; }
.mw-star-btn:hover { transform: scale(1.15); }
.mw-feedback-textarea { width: 100%; background: #FFFFFF; border: 1px solid #CCD7D0; border-radius: 8px; padding: 10px 12px; font-family: 'Inter', sans-serif; font-size: 12.5px; line-height: 16px; color: #142D26; resize: vertical; min-height: 64px; outline: none; margin-top: 10px; margin-bottom: 10px; }
.mw-feedback-textarea:focus { border-color: #087F5B; box-shadow: 0 0 0 2px rgba(8,127,91,.1); }
.mw-feedback-readonly { background: #FFFFFF; border: 1px solid #E2EAE5; border-radius: 8px; padding: 12px 14px; margin-top: 18px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
.mw-feedback-readonly-stars { display: flex; align-items: center; gap: 3px; color: #F59F00; font-size: 15px; }
.mw-feedback-readonly-badge { background: #FFF9DB; color: #9A6216; border: 1px solid #FFE066; font-size: 11.5px; font-weight: 700; padding: 3px 8px; border-radius: 6px; }
/* Toast notification */
.mw-toast-wrap { position: fixed; top: 20px; right: 24px; z-index: 10050; display: flex; flex-direction: column; gap: 10px; pointer-events: none; }
.mw-toast { pointer-events: auto; min-width: 280px; max-width: 420px; padding: 12px 16px; border-radius: 8px; background: #fff; border: 1px solid #E2EAE5; border-left: 4px solid #087F5B; box-shadow: 0 10px 28px rgba(20,45,38,.14); display: flex; align-items: center; gap: 10px; font-family: 'Inter', sans-serif; font-size: 13px; font-weight: 500; color: #142D26; animation: mwToastIn .22s ease; }
.mw-toast.error { border-left-color: #C92A2A; }
.mw-toast .mw-toast-icon { font-size: 16px; color: #087F5B; flex-shrink: 0; }
.mw-toast.error .mw-toast-icon { color: #C92A2A; }
.mw-toast .mw-toast-close { margin-left: auto; background: none; border: 0; color: #65776F; cursor: pointer; padding: 2px 4px; font-size: 13px; }
@keyframes mwToastIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
/* Multi-select dropdown */
.mw-multi { position: relative; }
.mw-multi-btn { text-align: left; width: 100%; cursor: pointer; }
.mw-multi-panel { display: none; position: absolute; z-index: 50; left: 0; right: 0; top: 100%; margin-top: 4px; background: #fff; border: 1px solid #E2EAE5; border-radius: 8px; box-shadow: 0 6px 16px rgba(0,0,0,.08); max-height: 240px; overflow-y: auto; padding: 8px; }
.mw-multi.open .mw-multi-panel { display: block; }
.mw-multi-search { margin-bottom: 6px; position: sticky; top: 0; z-index: 1; background: #fff; }
.mw-multi-item { display: flex; align-items: center; gap: 8px; padding: 5px 6px; border-radius: 6px; cursor: pointer; font-size: 13px; margin: 0; }
.mw-multi-item:hover { background: #F4FAF7; }
/* Summary Metric Cards */
.mw-stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}

@media (max-width: 991px) {
    .mw-stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
}

.mw-stats-row.mw-stats-all {
    grid-template-columns: repeat(6, 1fr);
}

@media (max-width: 1199px) {
    .mw-stats-row.mw-stats-all {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 575px) {
    .mw-stats-row.mw-stats-all {
        grid-template-columns: repeat(2, 1fr);
    }
}

.mw-stats-row.mw-stats-all .mw-stat-card:not([data-metric]) {
    cursor: default;
}

@media (max-width: 575px) {
    .mw-stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
}

.mw-stat-card {
    background: #FFFFFF;
    border: 1px solid #E2EAE5;
    border-radius: 8px;
    padding: 16px 20px;
    display: flex;
    flex-direction: column;
    text-decoration: none;
    color: inherit;
    cursor: pointer;
    transition: box-shadow 0.2s ease, transform 0.2s ease, border-color 0.2s ease;
    user-select: none;
}

.mw-stat-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    transform: translateY(-2px);
    color: inherit;
    border-color: #CCD7D0;
}

.mw-stat-card.active-metric {
    border-color: #087F5B;
    background-color: #F4FAF7;
    box-shadow: 0 0 0 1px #087F5B;
}

.mw-stat-label {
    font-weight: 400;
    font-size: 12.5px;
    line-height: 15px;
    color: #65776F;
    margin-bottom: 8px;
}

.mw-stat-count {
    font-weight: 700;
    font-size: 30px;
    line-height: 36px;
    margin-bottom: 8px;
}

.mw-stat-count.overdue {
    color: #9A6216;
}

.mw-stat-count.today {
    color: #142D26;
}

.mw-stat-count.next7 {
    color: #4364A5;
}

.mw-stat-count.review {
    color: #7757AB;
}

.mw-stat-desc {
    font-weight: 400;
    font-size: 11.5px;
    line-height: 14px;
    color: #65776F;
    margin-bottom: 0;
}

/* Main Grid Layout */
.mw-grid-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 20px;
    align-items: start;
}

@media (max-width: 1199px) {
    .mw-grid-layout {
        grid-template-columns: 1fr;
    }
}

/* Left: Tasks Worklist Card */
.mw-card {
    background: #FFFFFF;
    border: 1px solid #E2EAE5;
    border-radius: 8px;
    overflow: hidden;
}

.mw-tasks-header {
    padding: 18px 20px 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.mw-tasks-title-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.mw-tasks-title {
    font-weight: 700;
    font-size: 17px;
    line-height: 21px;
    color: #142D26;
    margin: 0;
}

.mw-badge-open {
    background: #E9F5EF;
    color: #087F5B;
    font-weight: 700;
    font-size: 11.5px;
    line-height: 14px;
    padding: 3px 8px;
    border-radius: 4px;
    display: inline-block;
}

.mw-header-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 10px;
    border-radius: 7px;
    border: 1px solid transparent;
    background: transparent;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease;
}

.mw-header-tab:hover {
    background: #F4FAF7;
}

.mw-header-tab.active {
    background: #F4FAF7;
    border-color: #C3E6CD;
}

.mw-tasks-completed-text {
    font-weight: 400;
    font-size: 12px;
    line-height: 15px;
    color: #65776F;
    text-align: right;
}

/* Toolbar */
.mw-toolbar {
    padding: 0 20px 16px;
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}

.mw-search-box {
    position: relative;
    width: 270px;
    flex: 0 0 270px;
}

.mw-search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #65776F;
    font-size: 13px;
    pointer-events: none;
}

.mw-search-input {
    width: 100% !important;
    height: 38px !important;
    background: #F5F7F6 !important;
    border: 1px solid transparent !important;
    border-radius: 6px !important;
    padding: 8px 14px 8px 38px !important;
    font-family: 'Inter', sans-serif !important;
    font-weight: 400 !important;
    font-size: 12px !important;
    line-height: 16px !important;
    color: #142D26 !important;
    outline: none !important;
    box-shadow: none !important;
    transition: all 0.2s ease !important;
}

.mw-search-input::placeholder {
    color: #65776F !important;
}

.mw-search-input:focus {
    background: #FFFFFF !important;
    border-color: #087F5B !important;
    box-shadow: 0 0 0 2px rgba(8, 127, 91, 0.12) !important;
}

/* Custom Pill Buttons - 100% immune to theme's .dropdown button rule */
.mw-pill-btn {
    width: auto !important;
    height: 38px !important;
    background: #FFFFFF !important;
    border: 1px solid #E2EAE5 !important;
    border-radius: 6px !important;
    padding: 8px 16px !important;
    font-family: 'Inter', sans-serif !important;
    font-weight: 700 !important;
    font-size: 12.5px !important;
    line-height: 15px !important;
    color: #142D26 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    cursor: pointer !important;
    white-space: nowrap !important;
    text-decoration: none !important;
    box-shadow: none !important;
    outline: none !important;
    transition: all 0.15s ease !important;
}

.mw-pill-btn:hover {
    background: #F5F7F6 !important;
    border-color: #CCD7D0 !important;
    color: #142D26 !important;
}

.mw-pill-btn i {
    color: #142D26 !important;
    font-size: 12.5px !important;
}

.mw-pill-btn.active {
    border-color: #087F5B !important;
    background-color: #E9F5EF !important;
    color: #087F5B !important;
}

.mw-pill-btn.active i {
    color: #087F5B !important;
}

/* Custom Dropdown Menu for Pill Buttons */
.mw-popup-menu {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    min-width: 190px;
    background: #FFFFFF;
    border: 1px solid #E2EAE5;
    border-radius: 8px;
    padding: 6px 0;
    z-index: 1050;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    display: none;
}

.mw-popup-menu.show {
    display: block;
}

.mw-popup-header {
    font-weight: 700;
    font-size: 10px;
    line-height: 12px;
    color: #65776F;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 8px 16px 4px;
}

.mw-popup-item {
    display: block;
    padding: 8px 16px;
    font-size: 12.5px;
    line-height: 16px;
    font-weight: 500;
    color: #142D26;
    text-decoration: none;
    transition: background-color 0.15s ease;
    cursor: pointer;
}

.mw-popup-item:hover {
    background-color: #F5F7F6;
    color: #087F5B;
}

.mw-popup-divider {
    height: 1px;
    background-color: #E2EAE5;
    margin: 6px 0;
}

.mw-period-menu {
    min-width: 260px;
    padding: 12px 14px;
    right: 0;
    left: auto;
}

.mw-period-field {
    margin-bottom: 10px;
}

.mw-period-field label {
    display: block;
    font-size: 10.5px;
    font-weight: 700;
    color: #65776F;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 4px;
}

.mw-period-field input[type="date"] {
    width: 100%;
    height: 32px;
    padding: 4px 8px;
    font-size: 12.5px;
    color: #142D26;
    background: #F5F7F6;
    border: 1px solid #E2EAE5;
    border-radius: 6px;
    outline: none;
}

.mw-period-field input[type="date"]:focus {
    border-color: #087F5B;
    background: #FFFFFF;
}

.mw-period-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #E2EAE5;
}

.mw-period-btn-clear {
    background: #F5F7F6;
    color: #5C6B66;
    border: 1px solid #E2EAE5;
    border-radius: 6px;
    padding: 5px 10px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.mw-period-btn-clear:hover {
    background: #EAEFED;
    color: #142D26;
}

.mw-period-btn-apply {
    background: #087F5B;
    color: #FFFFFF;
    border: 1px solid #087F5B;
    border-radius: 6px;
    padding: 5px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.mw-period-btn-apply:hover {
    background: #066649;
}

.mw-dots-icon {
    color: #65776F;
    font-size: 16px;
    letter-spacing: 2px;
    cursor: pointer;
    user-select: none;
    margin-left: 4px;
    line-height: 1;
}

/* Tasks Table */
.mw-table-wrap {
    width: 100%;
    overflow-x: auto;
    position: relative;
}

.mw-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

.mw-table thead th {
    background: #F5F7F6;
    border-top: 1px solid #E2EAE5;
    border-bottom: 1px solid #E2EAE5;
    font-weight: 700;
    font-size: 10px;
    line-height: 12px;
    color: #65776F;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    padding: 10px 16px;
    text-align: left;
}

.mw-table tbody {
    transition: opacity 0.2s ease;
}

.mw-table tbody tr {
    border-bottom: 1px solid #E2EAE5;
    transition: background-color 0.15s ease;
}

.mw-table tbody tr:hover {
    background-color: #FAFCFA;
}

.mw-table tbody tr.row-selected {
    background-color: #E9F5EF;
    border-left: 3px solid #087F5B;
}

.mw-table td {
    padding: 14px 16px;
    vertical-align: middle;
}

.mw-task-check {
    width: 16px;
    height: 16px;
    accent-color: #087F5B;
    cursor: pointer;
    border: 1px solid #E2EAE5;
    border-radius: 3px;
    margin-right: 12px;
}

.mw-task-name {
    font-weight: 700;
    font-size: 12.5px;
    line-height: 15px;
    color: #142D26;
    margin-bottom: 3px;
    text-decoration: none;
    display: inline-block;
}

.mw-task-name:hover {
    color: #087F5B;
}

.mw-task-sub {
    font-weight: 400;
    font-size: 10.5px;
    line-height: 13px;
    color: #65776F;
}

.mw-badge-blocked {
    background: #FFF5E2;
    color: #9A6216;
    font-weight: 700;
    font-size: 9px;
    line-height: 11px;
    padding: 2px 6px;
    border-radius: 3px;
    display: inline-block;
    margin-left: 8px;
    vertical-align: middle;
}

.mw-priority-text {
    font-weight: 400;
    font-size: 11.5px;
    line-height: 14px;
    color: #65776F;
    text-transform: capitalize;
}

.mw-priority-text.urgent {
    color: #9A6216;
    font-weight: 600;
}

/* Status Pills */
.mw-status-pill {
    display: inline-block;
    font-weight: 700;
    font-size: 10.5px;
    line-height: 13px;
    padding: 3px 8px;
    border-radius: 4px;
    text-transform: capitalize;
}

.mw-status-pill.in-review {
    background: #F4EFFA;
    color: #7757AB;
}

.mw-status-pill.in-progress {
    background: #EEF3FC;
    color: #4364A5;
}

.mw-status-pill.todo {
    background: #EDF2EF;
    color: #65776F;
}

.mw-status-pill.completed {
    background: #E9F5EF;
    color: #087F5B;
}

.mw-status-pill.expired {
    background: #FCE8E6;
    color: #C5221F;
}

/* Due Date */
.mw-due-date {
    font-weight: 700;
    font-size: 12px;
    line-height: 15px;
    color: #142D26;
}

.mw-due-date.overdue {
    color: #9A6216;
}

.mw-due-sub {
    font-weight: 400;
    font-size: 10px;
    line-height: 12px;
    color: #65776F;
    margin-top: 2px;
}

.mw-due-sub.overdue {
    color: #9A6216;
}

.mw-assignee {
    font-weight: 400;
    font-size: 11px;
    line-height: 13px;
    color: #142D26;
}

/* Row Actions */
.mw-actions-group {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
}

.mw-action-btn {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    border: 1px solid #E2EAE5;
    background: #FFFFFF;
    color: #65776F;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
    padding: 0;
}

.mw-action-btn:hover {
    background: #F5F7F6;
    color: #142D26;
    border-color: #CBD5E1;
}

.mw-action-btn.view:hover {
    color: #087F5B;
    background: #E9F5EF;
    border-color: #BBE3D0;
}

.mw-action-btn.edit:hover {
    color: #2563EB;
    background: #EFF6FF;
    border-color: #BFDBFE;
}

.mw-action-btn.delete:hover {
    color: #DC2626;
    background: #FEF2F2;
    border-color: #FECACA;
}

/* Table Footer */
.mw-tasks-footer {
    padding: 14px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.mw-footer-info {
    font-weight: 400;
    font-size: 11px;
    line-height: 13px;
    color: #65776F;
}

.mw-btn-viewall {
    background: #FFFFFF;
    border: 1px solid #E2EAE5;
    border-radius: 6px;
    font-weight: 700;
    font-size: 12.5px;
    line-height: 15px;
    color: #142D26;
    padding: 6px 14px;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
}

.mw-btn-viewall:hover {
    background: #F5F7F6;
    color: #142D26;
}

/* Right Focus Panel */
.mw-focus-card {
    background: #FFFFFF;
    border: 1px solid #E2EAE5;
    border-radius: 8px;
    padding: 18px 20px;
    margin-bottom: 20px;
}

.mw-focus-title {
    font-weight: 700;
    font-size: 17px;
    line-height: 21px;
    color: #142D26;
    margin-bottom: 4px;
}

.mw-focus-subtitle {
    font-weight: 400;
    font-size: 12px;
    line-height: 15px;
    color: #65776F;
    margin-bottom: 16px;
}

.mw-review-item {
    margin-bottom: 16px;
}

.mw-review-item:last-child {
    margin-bottom: 0;
}

.mw-review-item-title {
    font-weight: 700;
    font-size: 13px;
    line-height: 16px;
    color: #142D26;
    margin-bottom: 3px;
}

.mw-review-item-meta {
    font-weight: 400;
    font-size: 11.5px;
    line-height: 14px;
    color: #65776F;
}

.mw-btn-review {
    width: 100%;
    background: #087F5B;
    color: #FFFFFF !important;
    font-weight: 700;
    font-size: 12.5px;
    line-height: 15px;
    padding: 8px 12px;
    border-radius: 6px;
    border: none;
    margin-top: 10px;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    display: block;
    transition: background-color 0.2s ease;
}

.mw-btn-review:hover {
    background: #066649;
    color: #FFFFFF !important;
}

.mw-review-divider {
    border-top: 1px solid #E2EAE5;
    margin: 14px 0;
}

.mw-review-link-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    text-decoration: none;
    color: inherit;
}

.mw-review-link-row:hover .mw-review-item-title {
    color: #087F5B;
}

.mw-arrow-icon {
    color: #087F5B;
    font-size: 13px;
}

/* Blocked Panel */
.mw-badge-waiting {
    background: #FFF5E2;
    color: #9A6216;
    font-weight: 700;
    font-size: 11.5px;
    line-height: 14px;
    padding: 4px 8px;
    border-radius: 4px;
    display: inline-block;
    margin-bottom: 12px;
}

.mw-blocked-desc {
    font-weight: 400;
    font-size: 13px;
    line-height: 18px;
    color: #65776F;
    margin-bottom: 14px;
}

.mw-blocked-action {
    font-weight: 700;
    font-size: 12px;
    line-height: 15px;
    color: #142D26;
    margin-bottom: 14px;
}

.mw-btn-opentask {
    width: 100%;
    background: #FFFFFF;
    border: 1px solid #E2EAE5;
    border-radius: 6px;
    font-weight: 700;
    font-size: 12.5px;
    line-height: 15px;
    color: #142D26;
    padding: 8px 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
    transition: all 0.15s ease;
}

.mw-btn-opentask:hover {
    background: #F5F7F6;
    color: #142D26;
}

.mw-empty-state {
    padding: 40px 20px;
    text-align: center;
    color: #65776F;
}

.mw-empty-state i {
    font-size: 32px;
    color: #CCD7D0;
    margin-bottom: 12px;
}

.mw-bottom-footnote {
    font-weight: 400;
    font-size: 11px;
    line-height: 14px;
    color: #65776F;
    margin-top: 24px;
}

/* =========================================================================
   Slide Drawer (Figma Right Slide Modal)
   Vector: left: 54.38%; right: 0%; top: 0%; bottom: 0%; background: #FFFFFF;
   ========================================================================= */
.mw-drawer-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(20, 45, 38, 0.45);
    backdrop-filter: blur(2px);
    z-index: 9998;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.28s ease, visibility 0.28s ease;
}

.mw-drawer-backdrop.show {
    opacity: 1;
    visibility: visible;
}

.mw-drawer {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 54.38%;
    background: #FFFFFF;
    z-index: 9999;
    box-shadow: -12px 0 40px rgba(0, 0, 0, 0.16);
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform 0.32s cubic-bezier(0.16, 1, 0.3, 1);
    border-left: 1px solid #E2EAE5;
}

.mw-drawer.show {
    transform: translateX(0);
}

@media (max-width: 1100px) {
    .mw-drawer {
        left: 35%;
    }
}

@media (max-width: 768px) {
    .mw-drawer {
        left: 0;
        width: 100%;
    }
}

.mw-drawer-header {
    padding: 22px 28px 16px;
    border-bottom: 1px solid #E2EAE5;
    position: relative;
    flex-shrink: 0;
}

.mw-drawer-title-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
}

.mw-drawer-title {
    font-weight: 700;
    font-size: 20px;
    line-height: 24px;
    color: #142D26;
    margin: 0;
}

.mw-drawer-close {
    background: transparent;
    border: none;
    font-size: 18px;
    color: #65776F;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 4px;
    line-height: 1;
    transition: all 0.15s ease;
}

.mw-drawer-close:hover {
    color: #142D26;
    background: #F5F7F6;
}

.mw-drawer-subtitle {
    font-weight: 400;
    font-size: 12px;
    line-height: 15px;
    color: #65776F;
    margin: 0;
}

.mw-drawer-meta-bar {
    padding: 10px 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #F0F4F2;
    background: #FAFCFA;
    flex-shrink: 0;
}

.mw-status-badge-todo {
    background: #F5F7F6;
    border: 1px solid #E2EAE5;
    border-radius: 4px;
    font-weight: 600;
    font-size: 11px;
    line-height: 13px;
    color: #142D26;
    padding: 4px 10px;
    display: inline-block;
}

.mw-required-note {
    font-weight: 400;
    font-size: 11px;
    line-height: 13px;
    color: #65776F;
}

.mw-drawer-body {
    padding: 24px 28px;
    overflow-y: auto;
    flex-grow: 1;
}

.mw-form-group {
    margin-bottom: 18px;
}

.mw-form-label {
    display: block;
    font-weight: 600;
    font-size: 12px;
    line-height: 15px;
    color: #142D26;
    margin-bottom: 6px;
}

.mw-form-label span.req {
    color: #DC2626;
}

.mw-form-input,
.mw-form-select,
.mw-form-textarea {
    width: 100%;
    background: #FFFFFF;
    border: 1px solid #D1DDD6;
    border-radius: 6px;
    padding: 9px 12px;
    font-size: 13px;
    line-height: 18px;
    color: #142D26;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    box-sizing: border-box;
}

.mw-form-input:focus,
.mw-form-select:focus,
.mw-form-textarea:focus {
    border-color: #087F5B;
    box-shadow: 0 0 0 3px rgba(8, 127, 91, 0.12);
}

.mw-form-row {
    display: flex;
    gap: 16px;
}

.mw-form-col {
    flex: 1;
    min-width: 0;
}

.mw-checkbox-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 14px 0 16px;
    cursor: pointer;
    user-select: none;
}

.mw-checkbox-wrap input[type="checkbox"] {
    width: 16px;
    height: 16px;
    accent-color: #087F5B;
    cursor: pointer;
}

.mw-checkbox-wrap span {
    font-weight: 500;
    font-size: 12.5px;
    color: #142D26;
}

/* Callout Notice Box */
.mw-callout-box {
    background: #EBF7EE;
    border: 1px solid #C3E6CD;
    border-radius: 8px;
    padding: 12px 16px;
    display: flex;
    gap: 12px;
    align-items: flex-start;
    margin-top: 18px;
    margin-bottom: 12px;
}

.mw-callout-icon {
    color: #087F5B;
    font-size: 16px;
    margin-top: 1px;
}

.mw-callout-title {
    font-weight: 600;
    font-size: 12.5px;
    line-height: 16px;
    color: #087F5B;
    margin-bottom: 2px;
}

.mw-callout-sub {
    font-weight: 400;
    font-size: 11.5px;
    line-height: 15px;
    color: #4A6B5D;
}

/* Accordion */
.mw-accordion-toggle {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    background: #FAFCFA;
    border: 1px solid #E2EAE5;
    border-radius: 6px;
    cursor: pointer;
    margin-top: 14px;
    transition: background 0.15s ease;
}

.mw-accordion-toggle:hover {
    background: #F5F7F6;
}

.mw-accordion-toggle strong {
    font-size: 12.5px;
    color: #142D26;
}

/* Drawer Footer */
.mw-drawer-footer {
    padding: 16px 28px 18px;
    border-top: 1px solid #E2EAE5;
    background: #FFFFFF;
    flex-shrink: 0;
}

.mw-drawer-footer-actions {
    display: flex;
    justify-content: flex-start;
    align-items: center;
    gap: 12px;
}

.mw-drawer-btn {
    padding: 9px 18px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 13px;
    line-height: 16px;
    cursor: pointer;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.mw-drawer-btn.secondary {
    background: #FFFFFF;
    border: 1px solid #D1DDD6;
    color: #142D26;
}

.mw-drawer-btn.secondary:hover {
    background: #F5F7F6;
    border-color: #B5C6BC;
}

.mw-drawer-btn.primary {
    background: #087F5B;
    border: 1px solid #087F5B;
    color: #FFFFFF;
}

.mw-drawer-btn.primary:hover {
    background: #066649;
    border-color: #066649;
}

.mw-drawer-foot-note {
    font-weight: 400;
    font-size: 11px;
    line-height: 14px;
    color: #65776F;
    margin-top: 10px;
}

/* =========================================================================
   Full Responsive Rules (Tablet & Mobile)
   ========================================================================= */
.mw-tasks-header {
    flex-wrap: wrap;
    gap: 10px;
}

/* Tablet (768px - 1199px) */
@media (min-width: 768px) and (max-width: 1199px) {
    .my-work-workspace {
        padding: 18px 20px 32px;
    }
    .mw-grid-layout > div:last-child {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        align-items: start;
    }
    .mw-grid-layout > div:last-child .mw-focus-card {
        margin-bottom: 0;
    }
    .mw-search-box {
        width: 220px;
        flex: 1 1 220px;
    }
}

/* Mobile (<= 767px) - Aligned with Figma Mobile Design (01 · My Work) */
.mw-bottom-nav {
    display: none;
}

@media (max-width: 767px) {
    .my-work-workspace {
        background-color: #F5F8F6;
        padding: 16px 16px 84px;
    }

    /* Mobile Bottom Navigation (Figma spec) */
    .mw-bottom-nav {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        height: 63px;
        padding: 9px 18px;
        gap: 8px;
        background: #FFFFFF;
        border-top: 1px solid #DCE7E0;
        box-shadow: 0 -4px 16px rgba(20, 46, 37, 0.05);
        display: flex;
        flex-direction: row;
        align-items: center;
        z-index: 990;
        font-family: 'Inter', sans-serif;
    }
    .mw-bn-item {
        flex: 1 1 0;
        height: 45px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        background: transparent;
        border: none;
        padding: 0;
        cursor: pointer;
        text-decoration: none;
        outline: none;
    }
    .mw-bn-pill {
        width: 58px;
        height: 28px;
        border-radius: 14px;
        background: #FFFFFF;
        color: #52675E;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        transition: background-color 0.16s ease, color 0.16s ease;
    }
    .mw-bn-label {
        font-size: 11px;
        line-height: 13px;
        font-weight: 500;
        color: #52675E;
        transition: color 0.16s ease;
    }
    .mw-bn-item.active .mw-bn-pill {
        background: #E8F5ED;
        color: #087955;
    }
    .mw-bn-item.active .mw-bn-label {
        font-weight: 700;
        color: #13563F;
    }

    /* Heading row: Greeting on left, + Create task button on right */
    .my-work-workspace > .d-flex {
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        gap: 10px !important;
    }
    .my-work-workspace > .d-flex > div:first-child {
        min-width: 0;
        flex: 1 1 auto;
    }
    .mw-header-tag {
        display: none;
    }
    .mw-header-title {
        font-size: 26px;
        line-height: 32px;
        color: #142E25;
        margin-bottom: 2px;
    }
    .mw-header-subtitle {
        font-size: 12.5px;
        line-height: 16px;
        color: #52675E;
    }
    .my-work-workspace > .d-flex > div:last-child {
        width: auto;
        flex-shrink: 0;
        margin-top: 0;
    }
    .my-work-workspace > .d-flex .mw-btn-create {
        width: auto;
        height: 44px;
        padding: 0 14px;
        background-color: #087955;
        border-radius: 10px;
        font-weight: 600;
        font-size: 13.5px;
        white-space: nowrap;
        justify-content: center;
    }

    /* Scope tabs -> horizontal pill selector */
    .mw-tabs-wrap {
        border-bottom: none;
        margin-top: 14px;
        margin-bottom: 12px;
        gap: 8px;
        padding: 2px 0;
    }
    .mw-tab-item {
        font-size: 12.5px;
        font-weight: 600;
        padding: 8px 12px;
        border-radius: 9px;
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        color: #52675E;
    }
    .mw-tab-item.active {
        background: #E8F5ED;
        border-color: #E8F5ED;
        color: #13563F;
    }
    .mw-tab-item.active::after {
        display: none;
    }
    .mw-tab-item.active .mw-tab-badge {
        background-color: #FFFFFF;
        color: #13563F;
    }

    /* Task Summary Card -> single white card with 3x2 soft-mint metric tiles */
    #mwStatsAll.mw-stats-row.mw-stats-all {
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 14px;
        padding: 14px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 7px;
        margin-bottom: 14px;
    }
    #mwStatsAll .mw-stat-card {
        background: #E8F5ED;
        border: 1px solid transparent;
        border-radius: 10px;
        padding: 9px 10px;
        gap: 3px;
        box-shadow: none;
    }
    #mwStatsAll .mw-stat-card.active-metric {
        border-color: #087955;
        background: #D9F0E3;
        box-shadow: 0 0 0 1px #087955;
    }
    #mwStatsAll .mw-stat-count {
        order: 0;
        font-size: 21px;
        line-height: 25px;
        font-weight: 700;
        color: #13563F;
        margin-bottom: 0;
    }
    #mwStatsAll .mw-stat-count.overdue {
        color: #A33A2F;
    }
    #mwStatsAll .mw-stat-label {
        order: 1;
        font-size: 10px;
        line-height: 13px;
        font-weight: 500;
        color: #52675E;
        margin-bottom: 0;
    }

    /* Previous task sheet stats */
    #mwPreviousTaskSheetSection .mw-stats-row {
        gap: 8px;
        margin-bottom: 12px;
    }
    #mwPreviousTaskSheetSection .mw-stat-card {
        padding: 12px;
        border-radius: 12px;
        border-color: #DCE7E0;
    }
    #mwPreviousTaskSheetSection .mw-stat-count {
        font-size: 21px;
        line-height: 25px;
    }

    /* Seamless mobile surface for worklist */
    #mwMainGrid > .mw-card {
        background: transparent;
        border: none;
        border-radius: 0;
        overflow: visible;
    }

    /* Actionable / Completed -> Figma 50/50 segmented tab container */
    #mwMainGrid .mw-tasks-header {
        padding: 0;
        margin-bottom: 12px;
    }
    #mwMainGrid .mw-tasks-title-group {
        width: 100%;
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 12px;
        padding: 4px;
        gap: 4px !important;
        flex-wrap: nowrap !important;
    }
    #mwMainGrid .mw-header-tab {
        flex: 1 1 0;
        height: 42px;
        justify-content: center;
        border-radius: 8px;
        border: none;
        padding: 0 8px;
        background: #FFFFFF;
        gap: 6px;
    }
    #mwMainGrid .mw-header-tab.active {
        background: #E8F5ED;
        border: none;
    }
    #mwMainGrid .mw-header-tab .mw-tasks-title {
        font-size: 13px;
        line-height: 16px;
        font-weight: 500;
        color: #52675E !important;
    }
    #mwMainGrid .mw-header-tab.active .mw-tasks-title {
        font-weight: 700;
        color: #087955 !important;
    }
    #mwMainGrid .mw-header-tab .mw-badge-open {
        font-size: 11px;
        padding: 2px 6px;
        border-radius: 6px;
    }

    /* Search & Filter bar */
    #mwMainGrid .mw-toolbar {
        padding: 0 0 12px;
        gap: 8px;
    }
    .mw-search-box {
        width: 100%;
        flex: 1 1 100%;
    }
    .mw-search-input {
        height: 44px !important;
        background: #FFFFFF !important;
        border: 1px solid #DCE7E0 !important;
        border-radius: 10px !important;
        font-size: 13.5px !important;
    }
    .mw-pill-btn {
        height: 40px !important;
        padding: 0 12px !important;
        background: #FFFFFF !important;
        border: 1px solid #DCE7E0 !important;
        border-radius: 10px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        color: #13563F !important;
        gap: 6px !important;
    }
    .mw-pill-btn.active {
        background: #E8F5ED !important;
        border-color: #087955 !important;
        color: #087955 !important;
    }
    .mw-popup-menu {
        max-width: calc(100vw - 32px);
    }
    .mw-period-menu {
        left: 0;
        right: auto;
        min-width: min(260px, calc(100vw - 32px));
    }
    .mw-tasks-footer {
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 12px;
        padding: 12px 14px;
        margin-top: 4px;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* Main Tasks Table -> Figma Floating Task Cards (works for both SSR & AJAX rows) */
    #mwMainGrid .mw-table-wrap {
        overflow-x: visible;
    }
    #mwMainGrid .mw-table thead {
        display: none;
    }
    #mwMainGrid .mw-table,
    #mwMainGrid .mw-table tbody {
        display: block;
        width: 100%;
    }
    #mwMainGrid .mw-table tbody tr {
        display: grid;
        grid-template-columns: 24px minmax(0, 1fr) auto;
        gap: 8px 8px;
        padding: 13px;
        margin-bottom: 10px;
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 14px;
        align-items: start;
    }
    #mwMainGrid .mw-table tbody tr.row-selected {
        background: #F4FAF7;
        border-color: #087955;
        border-left-width: 1px;
    }
    #mwMainGrid .mw-table tbody tr:has(td[colspan]) {
        display: block;
        padding: 0;
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 14px;
    }
    #mwMainGrid .mw-table tbody tr td {
        display: block;
        padding: 0;
        width: auto !important;
        text-align: left !important;
        border: none;
    }
    #mwMainGrid .mw-table tbody tr td[colspan] {
        width: 100% !important;
    }
    /* Row 1: Checkbox + Title & Context */
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(1) {
        grid-column: 1;
        grid-row: 1;
        padding-top: 2px;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(2) {
        grid-column: 2 / 4;
        grid-row: 1;
        min-width: 0;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) .mw-task-name {
        font-size: 15px;
        line-height: 19px;
        font-weight: 600;
        color: #142E25;
        word-break: break-word;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) .mw-task-sub {
        font-size: 11px;
        line-height: 14px;
        font-weight: 500;
        color: #52675E;
        margin-top: 2px;
    }
    /* Row 2: Status pill (left) + Priority (right) */
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(4) {
        grid-column: 1 / 3;
        grid-row: 2;
        align-self: center;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) .mw-status-pill {
        padding: 5px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(3) {
        grid-column: 3;
        grid-row: 2;
        justify-self: end;
        align-self: center;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) .mw-priority-text {
        font-size: 11px;
        font-weight: 500;
        color: #52675E;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) .mw-priority-text.urgent {
        color: #855000;
        font-weight: 600;
    }
    /* Row 3 (with top divider): Deadline (left) + Next Action & Actions (right) */
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(5) {
        grid-column: 1 / 3;
        grid-row: 3;
        border-top: 1px solid #DCE7E0;
        padding-top: 8px;
        margin-top: 2px;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) .mw-due-date {
        font-size: 12px;
        font-weight: 600;
        color: #142E25;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) .mw-due-date.overdue,
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) .mw-due-sub.overdue {
        color: #A33A2F;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(6) {
        grid-column: 3;
        grid-row: 3;
        border-top: 1px solid #DCE7E0;
        padding-top: 8px;
        margin-top: 2px;
        justify-self: end;
        align-self: center;
        text-align: right !important;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(6) .mw-assignee {
        font-size: 11px;
        font-weight: 500;
        color: #52675E;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(6) .mw-assignee::before {
        content: 'Next: ';
        color: #65776F;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(7) {
        grid-column: 1 / 4;
        grid-row: 4;
        justify-self: end;
    }
    #mwMainGrid .mw-table tbody tr:not(:has(td[colspan])) td:nth-child(7):has(.mw-actions-group:empty) {
        display: none;
    }
    .mw-action-btn {
        width: 34px;
        height: 34px;
        font-size: 13px;
        border-radius: 8px;
    }

    /* Previous Task Sheet filters on mobile */
    #mwPreviousTaskSheetSection .mw-tasks-header > .d-flex {
        width: 100%;
    }
    #mwPreviousTaskSheetSection #tsYear,
    #mwPreviousTaskSheetSection #tsMonth,
    #mwPreviousTaskSheetSection #tsDateFrom,
    #mwPreviousTaskSheetSection #tsDateTo {
        width: calc(50% - 4px) !important;
        flex: 1 1 calc(50% - 4px);
    }

    /* Right Focus Panel -> Figma rounded cards */
    .mw-focus-card {
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 14px;
        padding: 14px;
        margin-bottom: 12px;
    }
    .mw-focus-title {
        font-size: 17px;
        line-height: 21px;
        color: #142E25;
    }
    .mw-focus-subtitle {
        font-size: 13px;
        color: #52675E;
    }

    /* Create/Edit Drawer (aligned with Figma 07 · Create Self Task mobile polish, keeping existing design first) */
    .mw-drawer {
        background: #F5F8F6;
    }
    .mw-drawer-header {
        background: #FFFFFF;
        padding: 16px 16px 12px;
        border-bottom: 1px solid #DCE7E0;
    }
    .mw-drawer-title {
        font-size: 22px;
        line-height: 28px;
        color: #142E25;
    }
    .mw-drawer-subtitle {
        font-size: 12.5px;
        color: #52675E;
    }
    .mw-drawer-meta-bar {
        background: #F5F8F6;
        padding: 10px 16px;
        border-bottom: 1px solid #DCE7E0;
        flex-wrap: wrap;
        gap: 6px;
    }
    .mw-status-badge-todo {
        background: #ECF1EE;
        border: none;
        border-radius: 6px;
        color: #52675E;
        padding: 5px 8px;
        font-weight: 600;
    }
    .mw-drawer-body {
        padding: 16px;
    }
    .mw-form-label {
        font-size: 13px;
        line-height: 16px;
        color: #142E25;
    }
    .mw-form-input,
    .mw-form-select {
        min-height: 44px;
        padding: 10px 12px;
        border-color: #DCE7E0;
        border-radius: 9px;
        font-size: 14px;
        color: #142E25;
    }
    .mw-form-textarea {
        padding: 10px 12px;
        border-color: #DCE7E0;
        border-radius: 9px;
        font-size: 14px;
    }
    .mw-form-row {
        flex-direction: row;
        gap: 9px;
    }
    .mw-checkbox-wrap {
        min-height: 40px;
        gap: 9px;
    }
    .mw-checkbox-wrap input[type="checkbox"] {
        width: 20px;
        height: 20px;
        border-radius: 4px;
    }
    .mw-checkbox-wrap span {
        font-size: 13.5px;
        color: #142E25;
    }
    .mw-callout-box {
        background: #E8F5ED;
        border: none;
        border-radius: 10px;
        padding: 12px 14px;
    }
    .mw-accordion-toggle {
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 10px;
        padding: 12px 14px;
    }
    .mw-drawer-footer {
        background: #FFFFFF;
        border-top: 1px solid #DCE7E0;
        padding: 12px 16px 14px;
    }
    .mw-drawer-footer-actions {
        flex-wrap: nowrap;
        gap: 10px;
    }
    .mw-drawer-btn {
        height: 46px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
    }
    .mw-drawer-btn.secondary {
        flex: 0 0 112px;
        border-color: #DCE7E0;
        color: #13563F;
    }
    .mw-drawer-btn.primary {
        flex: 1 1 auto;
        background: #087955;
        border-color: #087955;
    }
    @media (max-width: 380px) {
        .mw-form-row {
            flex-direction: column;
            gap: 12px;
        }
        .mw-drawer-footer-actions {
            flex-wrap: wrap;
        }
        .mw-drawer-btn.secondary {
            flex: 1 1 auto;
        }
    }

    /* Task Detail Drawer (aligned with Figma 03 · Task details mobile polish, keeping existing design first) */
    .mw-td {
        background: #F5F8F6;
    }
    .mw-td-body {
        padding: 14px 16px 20px;
    }
    .mw-td-top {
        font-size: 12px;
        font-weight: 600;
        color: #52675E;
        min-height: 36px;
    }
    .mw-td-title {
        font-size: 22px;
        line-height: 27px;
        color: #142E25;
        margin: 10px 0 10px;
        word-break: break-word;
    }
    .mw-td-pills {
        gap: 6px;
        margin-bottom: 14px;
    }
    .mw-td-pill {
        padding: 5px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }
    .mw-td-pill.overdue {
        background: #FCECE7;
        color: #A33A2F;
    }
    .mw-td-tabs {
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 12px;
        padding: 4px;
        gap: 4px;
        margin-bottom: 14px;
        flex-wrap: wrap;
    }
    .mw-td-tab {
        flex: 1 1 0;
        min-width: 78px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 8px;
        border-radius: 8px;
        border-bottom: none;
        margin-bottom: 0;
        font-size: 13px;
        font-weight: 500;
        color: #52675E;
    }
    .mw-td-tab.active {
        background: #E8F5ED;
        color: #087955;
        font-weight: 700;
    }
    .mw-td-tabs .mw-td-remind-btn {
        margin-bottom: 0;
        height: 36px;
        border-radius: 8px;
    }
    .mw-td-grid {
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 14px;
        padding: 14px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 12px;
    }
    .mw-td-label {
        font-size: 11.5px;
        font-weight: 500;
        color: #52675E;
        margin-bottom: 4px;
    }
    .mw-td-val {
        font-size: 13.5px;
        line-height: 17px;
        font-weight: 600;
        color: #142E25;
        word-break: break-word;
    }
    .mw-td-val.late {
        color: #A33A2F;
    }
    .mw-td-sec {
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 14px;
        padding: 14px;
        margin-top: 0;
        margin-bottom: 12px;
    }
    .mw-td-sec h4 {
        font-size: 16px;
        line-height: 20px;
        color: #142E25;
        margin-bottom: 10px;
    }
    .mw-act-avatar {
        width: 32px;
        height: 32px;
        font-size: 11.5px;
        background: #E8F5ED;
        color: #13563F;
    }
    .mw-activity-item {
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px solid #EDF2EF;
    }
    .mw-activity-item:last-child {
        padding-bottom: 0;
        margin-bottom: 0;
        border-bottom: none;
    }
    .mw-td-foot {
        background: #FFFFFF;
        border-top: 1px solid #DCE7E0;
        padding: 12px 16px;
    }
    .mw-td-foot-actions {
        flex-wrap: wrap;
        gap: 8px;
    }
    .mw-td-btn {
        flex: 1 1 auto;
        min-height: 44px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 600;
    }
    .mw-td-close,
    .mw-drawer-close {
        min-width: 36px;
        min-height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    @media (max-width: 380px) {
        .mw-td-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Modals & Toasts */
    .mw-confirm-modal {
        padding: 18px;
    }
    .mw-confirm-actions {
        flex-wrap: wrap;
    }
    .mw-toast-wrap {
        top: 12px;
        left: 12px;
        right: 12px;
    }
    .mw-toast {
        min-width: 0;
        max-width: none;
        width: 100%;
    }
}
/* Create Task Type Modal (Self vs Others) - immune to mobile .btn/.d-flex overrides */
#mwTaskTypeModal .modal-dialog {
    max-width: 420px;
    margin: 16px auto;
    padding: 0 12px;
}
#mwTaskTypeModal .modal-content {
    border-radius: 16px;
    border: 1px solid #E2EAE5;
    box-shadow: 0 20px 50px rgba(20, 45, 38, 0.18);
    overflow: hidden;
}
#mwTaskTypeModal .modal-header {
    display: flex !important;
    flex-direction: row !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    padding: 20px 22px 12px !important;
    border-bottom: 1px solid #F0F4F2 !important;
}
#mwTaskTypeModal .modal-body {
    padding: 16px 22px 22px !important;
}
.mw-type-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.mw-type-option {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    gap: 14px !important;
    width: 100% !important;
    padding: 14px 16px !important;
    border: 1.5px solid #E2EAE5 !important;
    border-radius: 12px !important;
    background: #FFFFFF !important;
    text-align: left !important;
    cursor: pointer;
    transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
}
.mw-type-option:hover,
.mw-type-option:focus {
    border-color: #087F5B !important;
    background: #F4FAF7 !important;
    box-shadow: 0 4px 14px rgba(8, 127, 91, 0.10) !important;
    transform: translateY(-1px);
    outline: none;
}
.mw-type-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    flex-shrink: 0;
    font-size: 17px;
}
.mw-type-icon.self {
    background: #E9F5EF;
    color: #087F5B;
}
.mw-type-icon.others {
    background: #EBF2FE;
    color: #1864AB;
}
.mw-type-text {
    flex: 1 1 auto;
    min-width: 0;
}
.mw-type-title {
    font-weight: 700;
    font-size: 14.5px;
    line-height: 19px;
    color: #142D26;
    margin-bottom: 2px;
}
.mw-type-desc {
    font-weight: 400;
    font-size: 12px;
    line-height: 16px;
    color: #65776F;
}
.mw-type-arrow {
    color: #94A39B;
    font-size: 13px;
    flex-shrink: 0;
    transition: transform 0.16s ease, color 0.16s ease;
}
.mw-type-option:hover .mw-type-arrow {
    color: #087F5B;
    transform: translateX(3px);
}
</style>

<div class="my-work-workspace">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <div class="mw-header-tag">PERSONAL WORKSPACE</div>
            <h1 class="mw-header-title">My Work</h1>
            <p class="mw-header-subtitle">Your next actions, deadlines and review requests in one place.</p>
        </div>
        <div>
            <button type="button" class="mw-btn-create" id="btnOpenCreateTask">
                <i class="fa-solid fa-plus"></i>
                <span>Create task</span>
            </button>
        </div>
    </div>

    <!-- Scope Tabs (Single-page Ajax switching) -->
    <?php
    $tc = $tabCounts ?? [];
    $renderTabBadge = function (string $key) use ($tc): string {
        $c = (int)($tc[$key] ?? 0);
        return '<span class="mw-tab-badge" data-tab-count="' . $key . '"' . ($c > 0 ? '' : ' style="display:none;"') . '>' . ($c > 0 ? $c : '') . '</span>';
    };
    ?>
    <div class="mw-tabs-wrap">
        <a class="mw-tab-item <?= $tab === 'all' ? 'active' : '' ?>" 
           data-tab="all" href="javascript:void(0);">All <?= $renderTabBadge('all') ?></a>
        <a class="mw-tab-item <?= $tab === 'assigned_to_me' ? 'active' : '' ?>" 
           data-tab="assigned_to_me" href="javascript:void(0);">Assigned to me <?= $renderTabBadge('assigned_to_me') ?></a>
        <a class="mw-tab-item <?= $tab === 'assigned_by_me' ? 'active' : '' ?>" 
           data-tab="assigned_by_me" href="javascript:void(0);">Assigned by me <?= $renderTabBadge('assigned_by_me') ?></a>
        <a class="mw-tab-item <?= $tab === 'following' ? 'active' : '' ?>" 
           data-tab="following" href="javascript:void(0);">Following <?= $renderTabBadge('following') ?></a>
        <a class="mw-tab-item <?= $tab === 'reviewer' ? 'active' : '' ?>" 
           data-tab="reviewer" href="javascript:void(0);">Reviewer <?= $renderTabBadge('reviewer') ?></a>
        <a class="mw-tab-item <?= $tab === 'realestate_project' ? 'active' : '' ?>" 
           data-tab="realestate_project" href="javascript:void(0);">Realestate Project <?= $renderTabBadge('realestate_project') ?></a>
        <a class="mw-tab-item <?= $tab === 'self_initiated' ? 'active' : '' ?>" 
           data-tab="self_initiated" href="javascript:void(0);">Self-Initiated Task <?= $renderTabBadge('self_initiated') ?></a>
        <a class="mw-tab-item <?= $tab === 'recurring' ? 'active' : '' ?>" 
           data-tab="recurring" href="javascript:void(0);">Recurring Task <?= $renderTabBadge('recurring') ?></a>
        <a class="mw-tab-item <?= $tab === 'previous_task_sheet' ? 'active' : '' ?>" 
           data-tab="previous_task_sheet" href="javascript:void(0);">Previous Task Sheet <?= $renderTabBadge('previous_task_sheet') ?></a>
    </div>

    <!-- Summary cards (all tabs, scoped to the active tab) -->
    <?php $as = $allStats ?? []; ?>
    <div class="mw-stats-row mw-stats-all" id="mwStatsAll" style="<?= $tab === 'previous_task_sheet' ? 'display:none;' : '' ?>">
        <div class="mw-stat-card <?= $metricFilter === 'all_total' ? 'active-metric' : '' ?>" data-metric="all_total"><span class="mw-stat-label">TOTAL TASKS</span><span class="mw-stat-count" id="allTotal"><?= (int)($as['total'] ?? 0) ?></span></div>
        <div class="mw-stat-card <?= $metricFilter === 'all_in_progress' ? 'active-metric' : '' ?>" data-metric="all_in_progress"><span class="mw-stat-label">IN PROGRESS</span><span class="mw-stat-count next7" id="allInProgress"><?= (int)($as['in_progress'] ?? 0) ?></span></div>
        <div class="mw-stat-card <?= $metricFilter === 'all_completed' ? 'active-metric' : '' ?>" data-metric="all_completed"><span class="mw-stat-label">COMPLETED</span><span class="mw-stat-count review" id="allCompleted"><?= (int)($as['completed'] ?? 0) ?></span></div>
        <div class="mw-stat-card <?= $metricFilter === 'all_deadline_today' ? 'active-metric' : '' ?>" data-metric="all_deadline_today"><span class="mw-stat-label">DEADLINE TODAY</span><span class="mw-stat-count today" id="allDeadlineToday"><?= (int)($as['deadline_today'] ?? 0) ?></span></div>
        <div class="mw-stat-card <?= $metricFilter === 'all_deadline_missed' ? 'active-metric' : '' ?>" data-metric="all_deadline_missed"><span class="mw-stat-label">DEADLINE MISSED</span><span class="mw-stat-count overdue" id="allDeadlineMissed"><?= (int)($as['deadline_missed'] ?? 0) ?></span></div>
        <div class="mw-stat-card"><span class="mw-stat-label">COMPLETION RATE</span><span class="mw-stat-count" id="allCompletionRate"><?= (int)($as['completion_rate'] ?? 0) ?>%</span></div>
    </div>



    <!-- Previous Task Sheet (Read-only History View) -->
    <?php $pts = $previousTaskSheetData ?? null; ?>
    <div id="mwPreviousTaskSheetSection" style="<?= $tab === 'previous_task_sheet' ? '' : 'display:none;' ?>">
        <div class="mw-stats-row" style="margin-bottom: 16px;">
            <div class="mw-stat-card"><span class="mw-stat-label">TOTAL RECORDS</span><span class="mw-stat-count" id="tsStatTotal"><?= (int) ($pts['summary']['total'] ?? 0) ?></span></div>
            <div class="mw-stat-card"><span class="mw-stat-label">DONE</span><span class="mw-stat-count review" id="tsStatDone"><?= (int) ($pts['summary']['done'] ?? 0) ?></span></div>
            <div class="mw-stat-card"><span class="mw-stat-label">PENDING</span><span class="mw-stat-count today" id="tsStatPending"><?= (int) ($pts['summary']['pending'] ?? 0) ?></span></div>
            <div class="mw-stat-card"><span class="mw-stat-label">TOTAL HOURS</span><span class="mw-stat-count next7" id="tsStatHours"><?= htmlspecialchars((string) ($pts['summary']['total_hours'] ?? '0.00')) ?>h</span></div>
        </div>

        <div class="mw-card">
            <div class="mw-tasks-header" style="flex-wrap: wrap; gap: 12px;">
                <div>
                    <h3 class="mw-tasks-title" style="margin: 0;">Previous Task Sheet <span class="text-muted fw-normal" style="font-size: 12.5px;" id="tsPeriodLabel">— <?= htmlspecialchars((string) ($pts['period_label'] ?? 'All Time')) ?></span></h3>
                    <div class="text-muted" style="font-size: 11.5px; margin-top: 2px;">Read-only historical records from Employee Task Sheet</div>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <select id="tsYear" class="form-select form-select-sm" style="width: 105px;">
                        <option value="all">All Years</option>
                        <?php for ($y = (int) date('Y'); $y >= 2022; $y--): ?>
                            <option value="<?= $y ?>"><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <select id="tsMonth" class="form-select form-select-sm" style="width: 125px;">
                        <option value="all">All Months</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= sprintf('%02d', $m) ?>"><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                        <?php endfor; ?>
                    </select>
                    <input type="date" id="tsDateFrom" class="form-control form-control-sm" style="width: 135px;" title="From Date">
                    <input type="date" id="tsDateTo" class="form-control form-control-sm" style="width: 135px;" title="To Date">
                    <button type="button" class="mw-pill-btn active" id="btnTsApply">Filter</button>
                    <button type="button" class="mw-pill-btn" id="btnTsAll">All Time</button>
                    <a href="<?= $base_url ?>/task-sheets-export?<?= htmlspecialchars((string) ($pts['export_query'] ?? 'all=1')) ?>" id="btnTsExport" class="mw-pill-btn" style="text-decoration:none;">
                        <i class="fa-solid fa-file-excel text-success"></i> Export Excel
                    </a>
                    <button type="button" class="mw-btn-create" id="btnTsAddNote" style="padding: 6px 12px; font-size: 12px;" data-bs-toggle="modal" data-bs-target="#modalPrevSheetAddNote">
                        <i class="fa-solid fa-plus"></i> Add Note
                    </button>
                </div>
            </div>

            <div class="mw-table-wrap">
                <table class="mw-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="width: 120px;">DATE</th>
                            <th style="min-width: 280px;">TASK DESCRIPTION</th>
                            <th style="width: 90px;">HOURS</th>
                            <th style="width: 110px;">STATUS</th>
                            <th style="min-width: 180px;">REMARKS</th>
                        </tr>
                    </thead>
                    <tbody id="mwPrevSheetTbody">
                        <?= $pts['rows_html'] ?? '' ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal: Add Note to Previous Task Sheet -->
    <div class="modal fade" id="modalPrevSheetAddNote" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px; border: 1px solid #E2EAE5;">
                <div class="modal-header" style="border-bottom: 1px solid #E2EAE5;">
                    <h5 class="modal-title fw-bold" style="font-size: 16px; color: #142D26;">
                        <i class="fa-solid fa-note-sticky me-2 text-success"></i>Add Previous Task Sheet Note
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formPrevSheetAddNote">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Date <span class="text-danger">*</span></label>
                                <input type="date" name="work_date" id="tsNoteDate" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Hours</label>
                                <input type="number" name="hours_spent" id="tsNoteHours" class="form-control form-control-sm" step="0.25" min="0" value="1" placeholder="0.00">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status</label>
                                <select name="status" id="tsNoteStatus" class="form-select form-select-sm">
                                    <option value="Done" selected>Done</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Pending">Pending</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Task Description <span class="text-danger">*</span></label>
                                <textarea name="task_description" id="tsNoteDesc" class="form-control form-control-sm" rows="3" placeholder="Describe the task..." required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Remarks</label>
                                <input type="text" name="remarks" id="tsNoteRemarks" class="form-control form-control-sm" placeholder="Optional remarks...">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #E2EAE5;">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="btnTsSaveNote" class="mw-btn-create" style="padding: 6px 14px; font-size: 12.5px;">
                            <i class="fa-solid fa-check"></i> Save Note
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Main Grid Layout -->
    <div class="mw-grid-layout" id="mwMainGrid" style="<?= $tab === 'previous_task_sheet' ? 'display:none;' : '' ?>">
        <!-- Left: Task Worklist -->
        <div class="mw-card">
            <!-- Header -->
            <div class="mw-tasks-header">
                <div class="mw-tasks-title-group" style="display:flex; align-items:center; flex-wrap:wrap; gap:10px;">
                    <button type="button" class="mw-header-tab <?= $statusFilter === 'open' ? 'active' : '' ?>" id="tabMyActionable" data-header-status="open">
                        <h3 class="mw-tasks-title">My Actionable</h3>
                        <span class="mw-badge-open" id="badgeOpenCount"><?= $openTasksCount ?> open</span>
                    </button>
                    <button type="button" class="mw-header-tab <?= $statusFilter === 'completed' ? 'active' : '' ?>" id="tabMyCompleted" data-header-status="completed">
                        <h3 class="mw-tasks-title" style="color:#2D453E;">Completed</h3>
                        <span class="mw-badge-open" id="badgeCompletedCount" style="background:#EDF2FF; color:#364FC7; font-weight:700;">
                            <?= $completedTasksCount ?> completed
                        </span>
                    </button>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="mw-toolbar">
                <div class="mw-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="mwSearchInput" class="mw-search-input" 
                           placeholder="Search title or task ID" 
                           value="<?= htmlspecialchars($search) ?>" autocomplete="off">
                </div>

                <!-- Deadline Pill Button -->
                <div class="position-relative d-inline-block">
                    <button type="button" class="mw-pill-btn" id="btnDueDate">
                        <i class="fa-regular fa-calendar"></i>
                        <span>Deadline</span>
                    </button>
                    <div class="mw-popup-menu" id="menuDueDate">
                        <div class="mw-popup-header">FILTER BY DATE</div>
                        <a class="mw-popup-item" href="javascript:void(0);" data-metric="">All Dates</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-metric="due_today">Due Today</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-metric="next7">Next 7 Days</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-metric="overdue">Overdue</a>
                    </div>
                </div>

                <!-- Filters Pill Button -->
                <div class="position-relative d-inline-block">
                    <button type="button" class="mw-pill-btn" id="btnFilters">
                        <i class="fa-solid fa-sliders"></i>
                        <span id="filterBtnText">Filters</span>
                    </button>
                    <div class="mw-popup-menu" id="menuFilters">
                        <div class="mw-popup-header">PRIORITY</div>
                        <a class="mw-popup-item" href="javascript:void(0);" data-priority="">All Priorities</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-priority="urgent">Urgent</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-priority="high">High</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-priority="medium">Medium</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-priority="low">Low</a>

                        <div class="mw-popup-divider"></div>

                        <div class="mw-popup-header">STATUS</div>
                        <a class="mw-popup-item" href="javascript:void(0);" data-status="all">All Statuses</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-status="open">Open only</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-status="pending">To do</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-status="in_progress">In progress</a>
                        <a class="mw-popup-item" href="javascript:void(0);" data-status="completed">Completed</a>
                    </div>
                </div>

                <!-- List view Pill Button (Hidden) -->
                <span class="mw-pill-btn d-none" style="display: none !important; cursor: default;" title="List view">
                    <i class="fa-solid fa-bars-staggered"></i>
                    <span>List view</span>
                </span>

                <!-- Period Pill Button (Date Range Filter) -->
                <div class="position-relative d-inline-block">
                    <button type="button" class="mw-pill-btn<?= (!empty($periodFrom) || !empty($periodTo)) ? ' active' : '' ?>" id="btnPeriod" title="Filter by created date range">
                        <i class="fa-regular fa-calendar-days"></i>
                        <span id="periodBtnText">Period</span>
                    </button>
                    <div class="mw-popup-menu mw-period-menu" id="menuPeriod">
                        <div class="mw-popup-header" style="padding: 0 0 8px 0;">CREATED DATE RANGE</div>
                        <div class="mw-period-field">
                            <label for="periodFromInput">From Date</label>
                            <input type="date" id="periodFromInput" value="<?= htmlspecialchars((string) ($periodFrom ?? '')) ?>">
                        </div>
                        <div class="mw-period-field" style="margin-bottom: 0;">
                            <label for="periodToInput">To Date</label>
                            <input type="date" id="periodToInput" value="<?= htmlspecialchars((string) ($periodTo ?? '')) ?>">
                        </div>
                        <div class="mw-period-actions">
                            <button type="button" class="mw-period-btn-clear" id="btnClearPeriod">Clear</button>
                            <button type="button" class="mw-period-btn-apply" id="btnApplyPeriod">Apply</button>
                        </div>
                    </div>
                </div>
                <!-- Export Sheet Pill Button -->
                <button type="button" class="mw-pill-btn" id="btnExportSheet" title="Export tasks to Excel">
                    <i class="fa-regular fa-file-excel" style="color: #087F5B;"></i>
                    <span id="exportSheetBtnText">Export Sheet</span>
                </button>
            </div>

            <!-- Table -->
            <div class="mw-table-wrap">
                <table class="mw-table">
                    <thead>
                        <tr>
                            <th style="width: 42px; text-align: center;">
                                <input type="checkbox" class="mw-task-check" id="mwSelectAllTasks" style="margin-right: 0;" title="Select all tasks">
                            </th>
                            <th style="min-width: 280px;">TASK / PROJECT</th>
                            <th style="width: 110px;">PRIORITY</th>
                            <th style="width: 120px;">STATUS</th>
                            <th style="width: 150px;">DEADLINE</th>
                            <th style="width: 150px;">NEXT ACTION BY</th>
                            <th style="width: 110px; text-align: right;">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="mwTasksTbody">
                        <?php if (empty($tasks)): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="mw-empty-state">
                                        <i class="fa-regular fa-clipboard d-block"></i>
                                        <div>No tasks found for this view.</div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tasks as $index => $t): ?>
                                <?php
                                $taskId = (int) $t['id'];
                                $isCompleted = ($t['status'] === 'completed');
                                $isBlocked = (!empty($t['remarks']) && stripos($t['remarks'], 'block') !== false) || stripos($t['title'], 'block') !== false;
                                
                                $isOverdue = false;
                                $duePrimary = 'No deadline';
                                $dueSub = '';
                                
                                if (!empty($t['deadline'])) {
                                    $deadlineTime = strtotime($t['deadline']);
                                    $deadlineDate = date('Y-m-d', $deadlineTime);
                                    $todayDate = date('Y-m-d');
                                    $hasExplicitTime = (date('H:i:s', $deadlineTime) !== '00:00:00');
                                    $effectiveDeadlineTs = $hasExplicitTime ? $deadlineTime : strtotime($deadlineDate . ' 23:59:59');

                                    if (!$isCompleted && $effectiveDeadlineTs < time()) {
                                        $isOverdue = true;
                                        $duePrimary = date('j M', $deadlineTime);
                                        if ($deadlineDate === $todayDate) {
                                            $dueSub = 'Overdue · ' . date('g:i A', $deadlineTime);
                                        } else {
                                            $diffDays = (int) round((strtotime($todayDate) - strtotime($deadlineDate)) / 86400);
                                            $overdueLabel = ($diffDays <= 1) ? '1 day overdue' : "{$diffDays} days overdue";
                                            $dueSub = $hasExplicitTime ? (date('g:i A', $deadlineTime) . ' · ' . $overdueLabel) : $overdueLabel;
                                        }
                                    } elseif ($deadlineDate === $todayDate) {
                                        $duePrimary = date('j M', $deadlineTime);
                                        $dueSub = $hasExplicitTime ? ('Today · ' . date('g:i A', $deadlineTime)) : 'Today';
                                    } else {
                                        $duePrimary = date('j M', $deadlineTime);
                                        $dueSub = $hasExplicitTime ? date('D · g:i A', $deadlineTime) : date('D', $deadlineTime);
                                    }
                                }

                                $statusClass = 'todo';
                                $statusLabel = 'To do';
                                if ($t['status'] === 'in_progress') {
                                    $statusClass = 'in-progress';
                                    $statusLabel = 'In progress';
                                } elseif ($t['status'] === 'completed') {
                                    $statusClass = 'completed';
                                    $statusLabel = 'Completed';
                                } elseif ($t['status'] === 'expired') {
                                    $statusClass = 'expired';
                                    $statusLabel = 'Expired';
                                }
                                $rowApprStatus = (string)($t['approval_status'] ?? 'none');
                                if (!$isCompleted && $rowApprStatus === 'pending_approval') {
                                    $statusClass = 'in-review';
                                    $statusLabel = 'Pending approval';
                                } elseif (!$isCompleted && $rowApprStatus === 'in_review') {
                                    $statusClass = 'in-review';
                                    $statusLabel = 'In review';
                                }

                                if ($tab === 'assigned_by_me') {
                                    $nextActionName = !empty($t['assignee_name']) ? htmlspecialchars($t['assignee_name']) : 'Assignee';
                                    $nextActionRole = !empty($t['assignee_designation']) ? ' · ' . htmlspecialchars($t['assignee_designation']) : '';
                                } else {
                                    if ((int)$t['assigned_by'] === (int)$userId) {
                                        $nextActionName = 'You';
                                        $nextActionRole = '';
                                    } else {
                                        $nextActionName = !empty($t['assigned_by_name']) ? htmlspecialchars($t['assigned_by_name']) : 'You';
                                        $nextActionRole = !empty($t['assigned_by_designation']) ? ' · ' . htmlspecialchars($t['assigned_by_designation']) : '';
                                    }
                                }

                                $isHighlighted = ($index === 1 && $isBlocked) || ($index === 0 && $isOverdue);
                                ?>
                                <tr class="<?= $isHighlighted ? 'row-selected' : '' ?>" data-task-id="<?= $taskId ?>">
                                    <td style="width: 42px; text-align: center;" onclick="event.stopPropagation();">
                                        <input type="checkbox" class="mw-task-check mw-row-select" value="<?= $taskId ?>" style="margin-right: 0;" aria-label="Select task T-<?= $taskId ?>">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-start">
                                            <div>
                                                <a href="javascript:void(0);" onclick="openTaskDetail(<?= $taskId ?>); return false;" class="mw-task-name">
                                                    <?= htmlspecialchars($t['title']) ?>
                                                </a>
                                                <?php if ($isBlocked): ?>
                                                    <span class="mw-badge-blocked">Blocked</span>
                                                <?php endif; ?>
                                                <?php if (!empty($t['remarks']) && stripos($t['remarks'], 'Reviewer Note') !== false): ?>
                                                    <span class="mw-badge-waiting" style="background:#FFF4E5; color:#B76E00; border:1px solid #FFE0B2; padding:2px 7px; border-radius:10px; font-size:11px; font-weight:600; margin-left:6px;"><i class="fa-solid fa-reply me-1"></i>Review Feedback</span>
                                                <?php endif; ?>
                                                <div class="mw-task-sub">
                                                    T-<?= $taskId ?> · <?= htmlspecialchars($t['project_name'] ?? 'General') ?> · <?= date('F', strtotime($t['created_at'])) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="mw-priority-text <?= $t['priority'] === 'urgent' ? 'urgent' : '' ?>">
                                            <?= htmlspecialchars(ucfirst($t['priority'] ?? 'Normal')) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="mw-status-pill <?= $statusClass ?>">
                                            <?= $statusLabel ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="mw-due-date <?= $isOverdue ? 'overdue' : '' ?>">
                                            <?= $duePrimary ?>
                                        </div>
                                        <?php if (!empty($dueSub)): ?>
                                            <div class="mw-due-sub <?= $isOverdue ? 'overdue' : '' ?>">
                                                <?= $dueSub ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="mw-assignee">
                                            <?= $nextActionName ?><?= $nextActionRole ?>
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <div class="mw-actions-group">
                                            <?php if ((int)$t['assigned_by'] === (int)$userId): ?>
                                                <?php if (($t['status'] ?? '') !== 'completed'): ?>
                                                    <button type="button" class="mw-action-btn edit" onclick="openEditTaskDrawer(<?= $taskId ?>, event)" title="Edit task">
                                                        <i class="fa-solid fa-pen"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="mw-action-btn delete" onclick="deleteMyWorkTask(<?= $taskId ?>, this)" title="Delete task">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer -->
            <div class="mw-tasks-footer">
                <div class="mw-footer-info" id="mwFooterInfo">
                    Showing <?= count($tasks) ?> of <?= $openTasksCount ?> open tasks · Sorted by deadline
                </div>
                <a href="javascript:void(0);" class="mw-btn-viewall" id="btnMyWorkViewAll">
                    View all
                </a>
            </div>
        </div>

        <!-- Right: Focus Panel -->
        <div>
            <!-- Card 1: Needs your review -->
            <div class="mw-focus-card" id="mwCardNeedsReview">
                <h4 class="mw-focus-title">Needs your review</h4>
                <div class="mw-focus-subtitle">
                    <?= $reviewTasksCount ?> completed task<?= $reviewTasksCount === 1 ? '' : 's' ?> waiting for your review
                </div>

                <?php if (!empty($reviewTasks)): ?>
                    <?php foreach ($reviewTasks as $idx => $rt): ?>
                        <div class="mw-review-item">
                            <div class="mw-review-item-title"><?= htmlspecialchars($rt['title']) ?></div>
                            <div class="mw-review-item-meta">
                                <?= htmlspecialchars($rt['employee_name'] ?? 'Team Member') ?> · Completed <?= date('j M, g:i A', strtotime($rt['updated_at'] ?? $rt['created_at'])) ?>
                            </div>
                            <?php if ($idx === 0): ?>
                                <button type="button" class="mw-btn-review" onclick="openTaskDetail(<?= (int)$rt['id'] ?>)">
                                    Review submission
                                </button>
                            <?php else: ?>
                                <div class="mw-review-divider"></div>
                                <a href="javascript:void(0);" onclick="openTaskDetail(<?= (int)$rt['id'] ?>)" class="mw-review-link-row">
                                    <span class="mw-review-item-title" style="font-size: 12.5px;">View details</span>
                                    <i class="fa-solid fa-arrow-right mw-arrow-icon"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-muted small py-2">
                        <i class="fa-regular fa-circle-check text-success me-1"></i> No completed tasks pending your review.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Card 2: Task Attention (Priority or response needed) -->
            <div class="mw-focus-card" id="mwCardTaskAttention">
                <h4 class="mw-focus-title">Task Attention</h4>
                <div class="mw-focus-subtitle">Priority or response needed</div>

                <?php if ($blockedTask): ?>
                    <?php 
                        $isRevSub = !empty($blockedTask['is_review_submission']);
                        $badgeText = $isRevSub ? 'Review Feedback' : (!empty($blockedTask['remarks']) ? 'Action Needed' : 'High Priority');
                        $nextActionPerson = !empty($blockedTask['reviewer_name']) 
                            ? $blockedTask['reviewer_name'] 
                            : ($blockedTask['assigned_by_name'] ?? 'Reviewer');
                        $nextActionDate = !empty($blockedTask['last_review_time']) 
                            ? date('j M', strtotime($blockedTask['last_review_time']))
                            : (!empty($blockedTask['deadline']) ? date('j M', strtotime($blockedTask['deadline'])) : 'Soon');
                        
                        // Extract reviewer note if available
                        $displayNote = '';
                        if (!empty($blockedTask['last_review_activity']) && preg_match('/note:\s*["\']?(.*?)["\']?$/is', $blockedTask['last_review_activity'], $mNote)) {
                            $displayNote = trim($mNote[1], " \"'\t\n\r");
                        } elseif (!empty($blockedTask['remarks'])) {
                            if (preg_match('/Reviewer Note \([^)]+\):\s*(.*?)(?=\n|$)/is', $blockedTask['remarks'], $mNote)) {
                                $displayNote = trim($mNote[1]);
                            } else {
                                $displayNote = $blockedTask['remarks'];
                            }
                        }
                    ?>
                    <span class="mw-badge-waiting">
                        <?= htmlspecialchars($badgeText) ?>
                    </span>

                    <p class="mw-blocked-desc" style="cursor: pointer;" onclick="openTaskDetail(<?= (int)$blockedTask['id'] ?>); return false;" title="Click to view task details">
                        <?= htmlspecialchars($blockedTask['title']) ?>
                        <?php if (!empty($displayNote)): ?>
                            <br><small class="text-muted"><i class="fa-regular fa-comment-dots me-1"></i><?= htmlspecialchars(mb_strimwidth($displayNote, 0, 80, '...')) ?></small>
                        <?php endif; ?>
                    </p>

                    <div class="mw-blocked-action">
                        Next action: <?= htmlspecialchars($nextActionPerson) ?> · <?= htmlspecialchars($nextActionDate) ?>
                    </div>

                    <a href="javascript:void(0);" onclick="openTaskDetail(<?= (int)$blockedTask['id'] ?>); return false;" class="mw-btn-opentask" id="btnAttentionOpenTask" title="Open task details">
                        <i class="fa-solid fa-arrow-right"></i>
                        <span>Open task</span>
                    </a>
                <?php else: ?>
                    <div class="text-muted small py-2">
                        <i class="fa-regular fa-circle-check text-success me-1"></i> All active tasks are progressing on track!
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footnote -->
    <div class="mw-bottom-footnote">
        Open <?= $openTasksCount ?> = Active items. Overdue is a deadline flag within open tasks.
    </div>
</div>

<!-- Slide Modal / Drawer Backdrop (Figma Vector: left: 54.38%; right: 0%; top: 0%; bottom: 0%;) -->
<div class="mw-drawer-backdrop" id="mwDrawerBackdrop"></div>

<!-- Slide Modal / Drawer -->
<div class="mw-drawer" id="mwCreateTaskDrawer">
    <!-- Header -->
    <div class="mw-drawer-header">
        <div class="mw-drawer-title-row">
            <h3 class="mw-drawer-title" id="mwDrawerTitle">Create task</h3>
            <button type="button" class="mw-drawer-close" id="btnCloseCreateTask" title="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <p class="mw-drawer-subtitle" id="mwDrawerSubtitle">Define the output, owner and deadline.</p>
    </div>

    <!-- Status & Required Meta Bar -->
    <div class="mw-drawer-meta-bar">
        <span class="mw-status-badge-todo" id="mwDrawerStatusBadge">Status: To do</span>
        <span class="mw-required-note">Required fields marked <span class="text-danger">*</span></span>
    </div>

    <!-- Form & Body -->
    <form id="mwCreateTaskForm" enctype="multipart/form-data" class="d-flex flex-column flex-grow-1 overflow-hidden" style="margin: 0;">
        <input type="hidden" name="edit_task_id" id="drawerEditTaskId" value="">
        <div class="mw-drawer-body">
            <!-- Task Title -->
            <div class="mw-form-group">
                <label class="mw-form-label">Task title <span class="req">*</span></label>
                <input type="text" name="title" id="drawerTaskTitle" class="mw-form-input" 
                       placeholder="Client ledger: verify opening balances" required>
            </div>

            <?php
            // Searchable dropdown (checkbox list) styled like .mw-form-select. $single = pick one (click again to clear).
            $mwMulti = function (string $name, string $placeholder, bool $single = false, ?int $selectedId = null, string $id = '') use ($usersList) { ?>
                <div class="mw-multi" <?= $id !== '' ? 'id="' . htmlspecialchars($id) . '"' : '' ?> data-single="<?= $single ? '1' : '0' ?>" data-clearable="<?= ($single && $selectedId === null) ? '1' : '0' ?>" data-placeholder="<?= htmlspecialchars($placeholder) ?>">
                    <button type="button" class="mw-form-select mw-multi-btn"><span class="mw-multi-text"><?= htmlspecialchars($placeholder) ?></span></button>
                    <div class="mw-multi-panel">
                        <input type="text" class="mw-form-input mw-multi-search" placeholder="Search...">
                        <?php foreach (($usersList ?? []) as $u): if (trim((string)$u['full_name']) === '') continue; 
                            $rawCode = !empty($u['employee_code']) ? trim((string)$u['employee_code']) : '';
                            $empCode = preg_replace('/^EMP-?/i', '', $rawCode);
                            $displayName = trim((string)$u['full_name']) . ($empCode !== '' ? " ({$empCode})" : '');
                        ?>
                            <label class="mw-multi-item">
                                <input type="<?= $single ? 'radio' : 'checkbox' ?>" name="<?= htmlspecialchars($name) ?>" value="<?= (int)$u['id'] ?>" data-name="<?= htmlspecialchars($displayName) ?>" <?= ($selectedId !== null && (int)$u['id'] === $selectedId) ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($displayName) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php }; ?>
            <!-- Row 1: Owner & Due Date -->
            <div class="mw-form-row mw-form-group">
                <div class="mw-form-col" id="colTaskOwner">
                    <label class="mw-form-label">Owner</label>
                    <?php
                    $ownerName = $_SESSION['user']['full_name'] ?? ($_SESSION['user']['name'] ?? '');
                    $ownerEmpCode = !empty($_SESSION['user']['employee_id']) ? $_SESSION['user']['employee_id'] : '';
                    foreach (($usersList ?? []) as $u) {
                        if ((int)$u['id'] === (int)$userId) {
                            $ownerName = $u['full_name'];
                            if (!empty($u['employee_code'])) {
                                $ownerEmpCode = $u['employee_code'];
                            }
                            break;
                        }
                    }
                    $ownerEmpCode = preg_replace('/^EMP-?/i', '', trim((string)$ownerEmpCode));
                    $ownerDisplay = trim($ownerName) . ($ownerEmpCode !== '' ? " ({$ownerEmpCode})" : '');
                    ?>
                    <div id="taskOwnerSelect">
                        <input type="text" class="mw-form-input" value="<?= htmlspecialchars($ownerDisplay) ?>" readonly style="background:#F5F7F6;cursor:not-allowed;">
                    </div>
                </div>
                <div class="mw-form-col">
                    <label class="mw-form-label">Priority</label>
                    <select name="priority" class="mw-form-select">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="mw-form-col" id="colWorkingHour">
                    <label class="mw-form-label">Working Time <span style="font-weight:400; color:#65776F;">(hr : min)</span></label>
                    <input type="hidden" name="working_hour" id="drawerWorkingHour" value="">
                    <div style="display:flex; align-items:center; gap:6px;">
                        <div style="display:flex; align-items:center; gap:4px; flex:1; min-width:0;">
                            <input type="number" id="drawerWorkingHourHr" class="mw-form-input" min="0" max="24" step="1" placeholder="0" oninput="syncWorkingHourFromHm()" style="min-width:0; text-align:center;">
                            <span style="font-size:12px; color:#65776F; font-weight:600;">hr</span>
                        </div>
                        <div style="display:flex; align-items:center; gap:4px; flex:1; min-width:0;">
                            <input type="number" id="drawerWorkingHourMin" class="mw-form-input" min="0" max="59" step="1" placeholder="0" oninput="syncWorkingHourFromHm()" style="min-width:0; text-align:center;">
                            <span style="font-size:12px; color:#65776F; font-weight:600;">min</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Start Date & Deadline -->
            <div class="mw-form-row mw-form-group">
                <div class="mw-form-col">
                    <label class="mw-form-label">Start Date</label>
                    <input type="date" name="start_date" class="mw-form-input">
                </div>
                <div class="mw-form-col">
                    <label class="mw-form-label">Deadline <span class="req" id="drawerDeadlineReq">*</span></label>
                    <div style="display:flex; gap:8px;">
                        <input type="date" name="deadline" id="drawerDeadline" class="mw-form-input" style="flex:1; min-width:0;" required>
                        <input type="time" name="deadline_time" id="drawerDeadlineTime" class="mw-form-input" value="18:00" style="width:125px; flex:0 0 125px;" title="Deadline time (default 06:00 PM)" required>
                    </div>
                </div>
            </div>

            <!-- Row 3: Real estate project -->
            <div class="mw-form-row mw-form-group">
                <div class="mw-form-col">
                    <label class="mw-form-label">Real estate project</label>
                    <select name="project_id" class="mw-form-select">
                        <option value="">Not linked</option>
                        <?php foreach (($realEstateProjectsList ?? []) as $rp): ?>
                            <option value="<?= (int)$rp['id'] ?>"><?= htmlspecialchars($rp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mw-form-col">
                    <label class="mw-form-label">&nbsp;</label>
                    <label class="mw-checkbox-wrap" style="margin-top:8px;">
                        <input type="checkbox" name="is_recurring" value="1" id="chkIsRecurring">
                        <span>Is Recurring</span>
                    </label>
                </div>
            </div>

            <div class="mw-form-group" id="rowRecurrenceEnd" style="display:none;">
                <label class="mw-form-label">Repeat</label>
                <select name="recurrence_type" id="taskRecurrenceType" class="mw-form-select">
                    <option value="">Select...</option>
                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="monthly">Monthly</option>
                    <option value="custom">Custom</option>
                </select>
                <div id="customRecurringDatesWrap" style="display:none; margin-top:12px; padding:14px; background:#FAFCFA; border:1px solid #E2EAE5; border-radius:8px;">
                    <style>
                        .mw-day-pill input:checked + span {
                            background: #087F5B !important;
                            border-color: #087F5B !important;
                            color: #FFFFFF !important;
                        }
                    </style>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="mw-form-label mb-0" style="color:#142D26;">Select Days <span class="req">*</span></span>
                        <button type="button" id="btnClearCustomDates" style="border:0; background:none; color:#C92A2A; font-size:12px; font-weight:600; cursor:pointer; padding:0;">Clear</button>
                    </div>
                    <div id="customRecurringDaysGroup" style="display:flex; flex-wrap:wrap; gap:8px;">
                        <?php foreach (['sun' => 'Sun', 'mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat'] as $dayKey => $dayLabel): ?>
                            <label class="mw-day-pill" style="margin:0; cursor:pointer;">
                                <input type="checkbox" name="recurrence_custom_dates[]" value="<?= $dayKey ?>" class="mw-custom-day-chk" style="display:none;">
                                <span style="display:inline-flex; align-items:center; justify-content:center; min-width:44px; padding:6px 10px; border-radius:6px; border:1px solid #D1DDD6; background:#FFFFFF; color:#142D26; font-size:12.5px; font-weight:600; transition:all .15s ease; user-select:none;"><?= $dayLabel ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>


            <!-- Expected output (textarea) -->
            <div class="mw-form-group">
                <label class="mw-form-label">Expected output</label>
                <textarea name="expected_output" id="drawerExpectedOutput" class="mw-form-textarea" rows="2" 
                          placeholder="Describe the expected deliverable, results, or outcome..."></textarea>
            </div>

            <!-- Acceptance Checklist (multiple allowed, optional) -->
            <div class="mw-form-group">
                <label class="mw-form-label">Acceptance checklist</label>
                <div id="expectedOutputList">
                    <div class="d-flex align-items-start gap-2 mb-2 mw-expected-row">
                        <textarea name="description[]" id="drawerDescription" class="mw-form-textarea" rows="1" 
                                  placeholder="e.g. Verify report totals, send summary to team..."></textarea>
                        <button type="button" class="mw-btn-create" id="btnAddExpectedOutput" title="Add another checklist item" style="white-space:nowrap;">
                            <i class="fa-solid fa-plus"></i> Add
                        </button>
                    </div>
                </div>
            </div>

            <!-- Assigned to -->
            <div class="mw-form-group" id="colAssignedTo">
                <label class="mw-form-label">Assigned to</label>
                <?php $mwMulti('assigned_to_id', 'Select Assigned to...', true, (int)$userId, 'taskAssignedToSelect'); ?>
            </div>

            <!-- Row 4: Approver & Reviewer -->
            <div id="sectionReviewFields" class="mw-form-row mw-form-group">
                <div class="mw-form-col">
                    <label class="mw-form-label">Approver <?= empty($isCurrentUserDeptHead) ? '<span class="req">*</span>' : '<span style="font-weight:400;color:#65776F;">(Optional for Dept Head)</span>' ?></label>
                    <?php
                    $defaultApproverId = $userDeptHeadMap[(int)$userId] ?? null;
                    $mwMulti('approver_id', 'Select Approver (Dept Head)...', true, $defaultApproverId, 'taskApproverSelect');
                    ?>
                </div>
                <div class="mw-form-col">
                    <label class="mw-form-label">Reviewer / SQA</label>
                    <?php $mwMulti('reviewer_id', 'Select Reviewer / SQA...', true, null, 'taskReviewerSelect'); ?>
                </div>
            </div>

            <!-- Row 5: Collaborators & CC -->
            <div class="mw-form-row mw-form-group" id="rowCollabCc">
                <div class="mw-form-col">
                    <label class="mw-form-label">Collaborators</label>
                    <?php $mwMulti('collaborator_ids[]', 'Select Collaborators...'); ?>
                </div>
                <div class="mw-form-col" id="colTaskCc">
                    <label class="mw-form-label">CC</label>
                    <?php $mwMulti('cc_ids[]', 'Select CC...'); ?>
                </div>
            </div>

            <!-- Attachment -->
            <div class="mw-form-group">
                <label class="mw-form-label">Attachment</label>
                <input type="file" name="attachment" id="drawerAttachment" class="mw-form-input">
            </div>

            <!-- Direct Mark as Completed (Self Create Mode only) -->
            <div class="mw-form-group" id="wrapSelfCompleted" style="display:none;">
                <label class="mw-checkbox-wrap" style="margin: 4px 0;">
                    <input type="checkbox" name="mark_completed" value="1" id="chkSelfCompleted">
                    <span>Mark as Completed immediately</span>
                </label>
            </div>

            <!-- Callout Notice Box -->
            <div class="mw-callout-box" id="mwTaskNoticeBox">
                <div class="mw-callout-icon">
                    <i class="fa-regular fa-bell"></i>
                </div>
                <div class="mw-callout-content">
                    <div class="mw-callout-title" id="noticeOwnerText">Owner will receive the assignment.</div>
                    <div class="mw-callout-sub" id="noticeReviewerText">Reviewer will be notified when the task is submitted for review.</div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="mw-drawer-footer">
            <div class="mw-drawer-footer-actions">
                <div class="d-flex gap-2">
                    <button type="button" class="mw-drawer-btn secondary" id="btnCancelDrawer">Cancel</button>
                </div>
                <button type="submit" class="mw-drawer-btn primary" id="btnSubmitDrawer">
                    <i class="fa-solid fa-plus me-1"></i> Create & assign
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Task Type Selection Modal (Self vs Others) -->
<div class="modal fade" id="mwTaskTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-1" style="color:#142D26; font-size:17px;">Create Task</h5>
                    <p class="mb-0 text-muted" style="font-size:12.5px;">Choose who this task is for</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="margin-top: 2px;"></button>
            </div>
            <div class="modal-body">
                <div class="mw-type-list">
                    <button type="button" id="btnChooseSelfTask" class="mw-type-option">
                        <span class="mw-type-icon self">
                            <i class="fa-solid fa-user-check"></i>
                        </span>
                        <span class="mw-type-text">
                            <span class="mw-type-title d-block">Self</span>
                            <span class="mw-type-desc d-block">Create a personal task for yourself</span>
                        </span>
                        <i class="fa-solid fa-chevron-right mw-type-arrow"></i>
                    </button>

                    <button type="button" id="btnChooseOthersTask" class="mw-type-option">
                        <span class="mw-type-icon others">
                            <i class="fa-solid fa-users"></i>
                        </span>
                        <span class="mw-type-text">
                            <span class="mw-type-title d-block">Others</span>
                            <span class="mw-type-desc d-block">Assign a task to a team member</span>
                        </span>
                        <i class="fa-solid fa-chevron-right mw-type-arrow"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Task detail drawer (UI preview; filled via AJAX on row click) -->
<div class="mw-td-backdrop" id="mwTdBackdrop"></div>
<div class="mw-td" id="mwTd" aria-hidden="true">
    <div class="mw-td-body" id="mwTdBody"></div>
    <div class="mw-td-foot">
        <!-- Reviewer note input box (shown when Reviewer clicks "Request changes") -->
        <div id="mwReviewNoteWrap" style="display:none; margin-bottom: 12px; background: #F8FAF9; border: 1px solid #E2EAE5; border-radius: 8px; padding: 12px;">
            <label class="mw-form-label" style="font-weight: 600; color: #9A6216; margin-bottom: 6px;">
                <i class="fa-solid fa-pen-to-square me-1"></i> Reviewer Improvement Note
            </label>
            <textarea id="mwReviewNoteText" class="mw-form-textarea" rows="2" placeholder="Write what needs to be improved or revised before completion..."></textarea>
            <div class="d-flex justify-content-end gap-2 mt-2">
                <button type="button" class="mw-td-btn" id="btnCancelReviewNote" style="padding: 6px 12px;">Cancel</button>
                <button type="button" class="mw-td-btn" id="btnSubmitReviewNote" style="padding: 6px 14px; background: #9A6216; color: #fff; border-color: #9A6216;">
                    <i class="fa-solid fa-paper-plane me-1"></i> Send Note
                </button>
            </div>
        </div>

        <div class="mw-td-foot-actions">
            <!-- Action complete / approve buttons first on left side -->
            <button type="button" class="mw-td-btn primary" id="btnDrawerCompleteTask" disabled>
                <i class="fa-solid fa-check me-1"></i> Complete Task
            </button>
            <button type="button" class="mw-td-btn" id="btnReviewerApprove" style="display:none; background: #087F5B; color: #fff; border-color: #087F5B; font-weight: 700;">
                <i class="fa-solid fa-circle-check me-1"></i> Approve & Done
            </button>
            <button type="button" class="mw-td-btn" id="btnReviewerRequestChanges" style="display:none; border-color: #9A6216; color: #9A6216; font-weight: 700;">
                <i class="fa-solid fa-rotate-left me-1"></i> Request Changes
            </button>
            <button type="button" class="mw-td-btn" disabled>Request extension</button>
        </div>
        <div class="mw-td-note" id="mwTdNote"></div>
    </div>
</div>

<!-- Modern Delete Confirmation Modal -->
<div class="mw-confirm-backdrop" id="mwDeleteModalBackdrop"></div>
<div class="mw-confirm-modal" id="mwDeleteModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="mw-confirm-icon">
        <i class="fa-solid fa-trash-can"></i>
    </div>
    <h3 class="mw-confirm-title">Delete Task?</h3>
    <p class="mw-confirm-desc">Are you sure you want to delete this task? All related comments, activities, and attachments will be permanently removed.</p>
    <div class="mw-confirm-actions">
        <button type="button" class="mw-confirm-btn cancel" id="btnCancelDeleteTask">Cancel</button>
        <button type="button" class="mw-confirm-btn danger" id="btnConfirmDeleteTask">
            <i class="fa-solid fa-trash-can me-1"></i> Delete Task
        </button>
    </div>
</div>

<!-- Request Extension Modal -->
<div class="mw-confirm-backdrop" id="mwExtensionModalBackdrop"></div>
<div class="mw-confirm-modal" id="mwExtensionModal" role="dialog" aria-modal="true" aria-hidden="true" style="max-width: 440px;">
    <div class="mw-confirm-icon" style="background: #E9F5EF; color: #087F5B;">
        <i class="fa-regular fa-calendar-plus"></i>
    </div>
    <h3 class="mw-confirm-title" style="margin-bottom: 4px;">Request Deadline Extension</h3>
    <p class="mw-confirm-desc" style="margin-bottom: 12px;">Propose a new deadline and explain why additional time is required.</p>
    
    <div style="background: #F5F7F6; border: 1px solid #E2EAE5; border-radius: 6px; padding: 8px 12px; margin-bottom: 14px; text-align: left; font-size: 12.5px;">
        <span style="color: #65776F;">Current Deadline:</span>
        <strong id="mwExtCurrentDeadline" style="color: #142D26; margin-left: 6px;">—</strong>
    </div>

    <div style="text-align: left; margin-bottom: 14px;">
        <label class="mw-form-label">Proposed New Deadline <span class="req">*</span></label>
        <div style="display:flex; gap:8px;">
            <input type="date" id="mwExtNewDeadline" class="mw-form-input" style="flex:1; min-width:0;" required>
            <input type="time" id="mwExtNewDeadlineTime" class="mw-form-input" value="18:00" style="width:130px; flex:0 0 130px;" title="Proposed deadline time (default 06:00 PM)" required>
        </div>
    </div>

    <div style="text-align: left; margin-bottom: 16px;">
        <label class="mw-form-label">Reason for Extension <span class="req">*</span></label>
        <textarea id="mwExtReason" class="mw-form-textarea" rows="3" placeholder="Explain why extension is needed (e.g. waiting for dependencies, extra revisions required)..." required></textarea>
    </div>

    <div class="mw-confirm-actions">
        <button type="button" class="mw-confirm-btn cancel" id="btnCancelExtension">Cancel</button>
        <button type="button" class="mw-confirm-btn" id="btnSubmitExtension" style="background: #087F5B; color: #FFFFFF;">
            <i class="fa-solid fa-paper-plane me-1"></i> Submit Request
        </button>
    </div>
</div>

<!-- Submit for Approval (Optional Approval Note) Modal -->
<div class="mw-confirm-backdrop" id="mwApprovalNoteModalBackdrop"></div>
<div class="mw-confirm-modal" id="mwApprovalNoteModal" role="dialog" aria-modal="true" aria-hidden="true" style="max-width: 440px;">
    <div class="mw-confirm-icon" style="background: #E9F5EF; color: #087F5B;">
        <i class="fa-solid fa-paper-plane"></i>
    </div>
    <h3 class="mw-confirm-title" style="margin-bottom: 4px;">Submit for Approval</h3>
    <p class="mw-confirm-desc" style="margin-bottom: 14px;">Forward this task to the Approver for final approval. You may add an optional approval note below.</p>
    <div style="text-align: left; margin-bottom: 16px;">
        <label class="mw-form-label">Approval Note <span style="font-weight: 400; color: #65776F;">(Optional)</span></label>
        <textarea id="mwApprovalNoteInput" class="mw-form-textarea" rows="3" placeholder="Write an optional approval note..."></textarea>
    </div>
    <div class="mw-confirm-actions">
        <button type="button" class="mw-confirm-btn cancel" id="btnCancelApprovalNoteModal">Cancel</button>
        <button type="button" class="mw-confirm-btn" id="btnSubmitApprovalNoteModal" style="background: #087F5B; color: #FFFFFF;">
            <i class="fa-solid fa-paper-plane me-1"></i> Submit
        </button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = '<?= $base_url ?>';
    
    // State
    let currentTab = '<?= $tab ?>';
    let currentMetric = '<?= $metricFilter ?>';
    let currentPriority = '<?= $priorityFilter ?>';
    let currentStatus = '<?= $statusFilter ?>';
    let currentPeriodFrom = '<?= htmlspecialchars((string) ($periodFrom ?? ''), ENT_QUOTES) ?>';
    let currentPeriodTo = '<?= htmlspecialchars((string) ($periodTo ?? ''), ENT_QUOTES) ?>';
    let currentViewAll = false;
    let searchTimer = null;

    const tbody = document.getElementById('mwTasksTbody');
    const footerInfo = document.getElementById('mwFooterInfo');
    const badgeOpen = document.getElementById('badgeOpenCount');
    const badgeCompleted = document.getElementById('badgeCompletedCount');
    const textCompleted = document.getElementById('textCompletedCount');

    function syncHeaderStatusTabs(activeStatus) {
        const stVal = typeof activeStatus !== 'undefined' ? activeStatus : currentStatus;
        document.querySelectorAll('.mw-header-tab[data-header-status]').forEach(btn => {
            const st = btn.getAttribute('data-header-status');
            btn.classList.toggle('active', !currentMetric && st === stVal);
        });
    }
    const statOverdue = document.getElementById('statOverdue');
    const statDueToday = document.getElementById('statDueToday');
    const statNext7 = document.getElementById('statNext7');
    const statReview = document.getElementById('statReview');
    const searchInput = document.getElementById('mwSearchInput');

    // Central function to fetch and update workspace without page reload
    function fetchWorkspaceData() {
        if (!tbody) return;

        // Visual feedback (smooth fade)
        tbody.style.opacity = '0.4';

        const params = new URLSearchParams();
        params.set('ajax', '1');
        params.set('tab', currentTab);
        if (currentMetric) params.set('metric', currentMetric);
        if (currentPriority) params.set('priority', currentPriority);
        if (currentStatus) params.set('status', currentStatus);
        if (currentPeriodFrom) params.set('period_from', currentPeriodFrom);
        if (currentPeriodTo) params.set('period_to', currentPeriodTo);
        if (currentViewAll) params.set('view_all', '1');
        if (searchInput && searchInput.value.trim() !== '') {
            params.set('search', searchInput.value.trim());
        }

        const fetchUrl = window.location.pathname + '?' + params.toString();

        fetch(fetchUrl, {
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                tbody.innerHTML = data.table_html;
                if (typeof syncTaskSelectionUi === 'function') syncTaskSelectionUi();
                if (footerInfo && data.footer_info) {
                    footerInfo.innerText = data.footer_info;
                }
                const cardNeedsReview = document.getElementById('mwCardNeedsReview');
                if (cardNeedsReview && data.review_card_html) {
                    cardNeedsReview.innerHTML = data.review_card_html;
                }
                const cardTaskAttention = document.getElementById('mwCardTaskAttention');
                if (cardTaskAttention && data.attention_card_html) {
                    cardTaskAttention.innerHTML = data.attention_card_html;
                }
                if (data.all_stats) {
                    const s = data.all_stats;
                    const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.innerText = v; };
                    setTxt('allTotal', s.total);
                    setTxt('allInProgress', s.in_progress);
                    setTxt('allCompleted', s.completed);
                    setTxt('allDeadlineToday', s.deadline_today);
                    setTxt('allDeadlineMissed', s.deadline_missed);
                    setTxt('allCompletionRate', s.completion_rate + '%');
                }
                if (data.tab_counts) {
                    Object.keys(data.tab_counts).forEach(k => {
                        const badgeEl = document.querySelector(`.mw-tab-badge[data-tab-count="${k}"]`);
                        if (badgeEl) {
                            const cnt = parseInt(data.tab_counts[k], 10) || 0;
                            badgeEl.innerText = cnt > 0 ? cnt : '';
                            badgeEl.style.display = cnt > 0 ? '' : 'none';
                        }
                    });
                }
                if (data.counts) {
                    if (badgeOpen) badgeOpen.innerText = `${data.counts.open} open`;
                    if (badgeCompleted) badgeCompleted.innerText = `${data.counts.completed} completed`;
                    if (textCompleted) textCompleted.innerText = `${(data.counts.open || 0) + (data.counts.completed || 0)} total`;
                    if (statOverdue) statOverdue.innerText = data.counts.overdue;
                    if (statDueToday) statDueToday.innerText = data.counts.due_today;
                    if (statNext7) statNext7.innerText = data.counts.next7;
                    if (statReview) statReview.innerText = data.counts.waiting_review;
                }

                if (typeof data.active_status !== 'undefined' && !currentMetric && currentStatus === '') {
                    currentStatus = data.active_status;
                }
                syncHeaderStatusTabs(data.active_status);

                // Update Browser URL state silently without page reload
                params.delete('ajax');
                const newUrl = `${baseUrl}/my-work-dashboard?${params.toString()}`;
                window.history.pushState(null, '', newUrl);
            }
        })
        .catch(err => {
            console.error('Workspace fetch error:', err);
        })
        .finally(() => {
            tbody.style.opacity = '1';
        });
    }

    const prevSheetSection = document.getElementById('mwPreviousTaskSheetSection');
    const mwStatsAllEl = document.getElementById('mwStatsAll');
    const mwMainGridEl = document.getElementById('mwMainGrid');
    const prevSheetTbody = document.getElementById('mwPrevSheetTbody');

    function togglePreviousTaskSheetMode(isPrev) {
        if (prevSheetSection) prevSheetSection.style.display = isPrev ? '' : 'none';
        if (mwStatsAllEl) mwStatsAllEl.style.display = isPrev ? 'none' : '';
        if (mwMainGridEl) mwMainGridEl.style.display = isPrev ? 'none' : '';
    }

    function fetchPreviousTaskSheet(forceAll = false) {
        if (!prevSheetTbody) return;
        prevSheetTbody.style.opacity = '0.4';

        const tsYearEl = document.getElementById('tsYear');
        const tsMonthEl = document.getElementById('tsMonth');
        const tsFromEl = document.getElementById('tsDateFrom');
        const tsToEl = document.getElementById('tsDateTo');

        const params = new URLSearchParams();
        params.set('ajax', '1');
        params.set('tab', 'previous_task_sheet');

        if (forceAll) {
            if (tsYearEl) tsYearEl.value = 'all';
            if (tsMonthEl) tsMonthEl.value = 'all';
            if (tsFromEl) tsFromEl.value = '';
            if (tsToEl) tsToEl.value = '';
            params.set('ts_all', '1');
        } else {
            const df = tsFromEl ? tsFromEl.value.trim() : '';
            const dt = tsToEl ? tsToEl.value.trim() : '';
            const yr = tsYearEl ? tsYearEl.value : 'all';
            const mo = tsMonthEl ? tsMonthEl.value : 'all';
            if (df || dt) {
                if (df) params.set('ts_date_from', df);
                if (dt) params.set('ts_date_to', dt);
            } else if (yr === 'all' && mo === 'all') {
                params.set('ts_all', '1');
            } else {
                params.set('ts_year', yr);
                params.set('ts_month', mo);
            }
        }

        fetch(window.location.pathname + '?' + params.toString(), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                prevSheetTbody.innerHTML = data.rows_html || '';
                const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.innerText = v; };
                if (data.summary) {
                    setTxt('tsStatTotal', data.summary.total ?? 0);
                    setTxt('tsStatDone', data.summary.done ?? 0);
                    setTxt('tsStatPending', data.summary.pending ?? 0);
                    setTxt('tsStatHours', (data.summary.total_hours ?? '0.00') + 'h');
                }
                setTxt('tsPeriodLabel', '— ' + (data.period_label || 'All Time'));
                const exportBtn = document.getElementById('btnTsExport');
                if (exportBtn && typeof data.export_query !== 'undefined') {
                    exportBtn.href = `${baseUrl}/task-sheets-export?${data.export_query}`;
                }
                params.delete('ajax');
                window.history.pushState(null, '', `${baseUrl}/my-work-dashboard?${params.toString()}`);
            }
        })
        .catch(err => console.error('Previous task sheet fetch error:', err))
        .finally(() => {
            prevSheetTbody.style.opacity = '1';
        });
    }

    const btnTsApply = document.getElementById('btnTsApply');
    const btnTsAll = document.getElementById('btnTsAll');
    if (btnTsApply) btnTsApply.addEventListener('click', () => fetchPreviousTaskSheet(false));
    if (btnTsAll) btnTsAll.addEventListener('click', () => fetchPreviousTaskSheet(true));

    const formTsAddNote = document.getElementById('formPrevSheetAddNote');
    if (formTsAddNote) {
        formTsAddNote.addEventListener('submit', function(e) {
            e.preventDefault();
            const saveBtn = document.getElementById('btnTsSaveNote');
            const origHtml = saveBtn ? saveBtn.innerHTML : '';
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            }
            const fd = new FormData(formTsAddNote);
            fetch(`${baseUrl}/my-work/previous-task-sheet/add-note`, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    const modalEl = document.getElementById('modalPrevSheetAddNote');
                    if (modalEl && window.bootstrap) {
                        const inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) inst.hide();
                    }
                    formTsAddNote.reset();
                    const dateInput = document.getElementById('tsNoteDate');
                    if (dateInput) dateInput.value = new Date().toISOString().slice(0, 10);
                    if (typeof showToast === 'function') showToast(res.message || 'Note added.', 'success');
                    fetchPreviousTaskSheet(false);
                } else {
                    if (typeof showToast === 'function') showToast(res.message || 'Failed to save note.', 'error');
                }
            })
            .catch(() => {
                if (typeof showToast === 'function') showToast('Network error while saving note.', 'error');
            })
            .finally(() => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = origHtml;
                }
            });
        });
    }

    // 1. Tab Click Event (Assigned to me, Assigned by me, Following)
    document.querySelectorAll('.mw-tab-item').forEach(tabEl => {
        tabEl.addEventListener('click', function (e) {
            e.preventDefault();
            const tabName = this.getAttribute('data-tab');
            if (tabName === currentTab) return;

            document.querySelectorAll('.mw-tab-item').forEach(el => el.classList.remove('active'));
            this.classList.add('active');

            currentTab = tabName;
            currentMetric = '';
            currentStatus = '';
            currentPriority = '';
            currentViewAll = false;
            const btnVa = document.getElementById('btnMyWorkViewAll');
            if (btnVa) btnVa.innerText = 'View all';
            const filterBtnText = document.getElementById('filterBtnText');
            if (filterBtnText) filterBtnText.innerText = 'Filters';
            document.querySelectorAll('.mw-stat-card').forEach(el => el.classList.remove('active-metric'));

            if (tabName === 'previous_task_sheet') {
                togglePreviousTaskSheetMode(true);
                fetchPreviousTaskSheet(false);
            } else {
                togglePreviousTaskSheetMode(false);
                fetchWorkspaceData();
            }
        });
    });

    // 1b. Header Status Tabs (My Actionable / Completed)
    document.querySelectorAll('.mw-header-tab[data-header-status]').forEach(tabBtn => {
        tabBtn.addEventListener('click', function () {
            const targetStatus = this.getAttribute('data-header-status');
            if (currentStatus === targetStatus && currentMetric === '') return;

            currentStatus = targetStatus;
            currentMetric = '';
            document.querySelectorAll('.mw-stat-card').forEach(el => el.classList.remove('active-metric'));
            const btnDueDateEl = document.getElementById('btnDueDate');
            if (btnDueDateEl) btnDueDateEl.classList.remove('active');

            syncHeaderStatusTabs(targetStatus);
            fetchWorkspaceData();
        });
    });

    // 2. Metric Cards Click Event (Overdue, Due today, Next 7 days, Review)
    document.querySelectorAll('#mwStatsMetric .mw-stat-card, #mwStatsAll .mw-stat-card[data-metric]').forEach(cardEl => {
        cardEl.addEventListener('click', function (e) {
            e.preventDefault();
            const metric = this.getAttribute('data-metric');

            // Clear conflicting dropdown filters so card filter operates cleanly
            currentStatus = '';
            currentPriority = '';
            const priorityText = document.getElementById('priorityText');
            if (priorityText) priorityText.innerText = 'Priority';
            const statusText = document.getElementById('statusText');
            if (statusText) statusText.innerText = 'Status';

            // Toggle filter: If clicking already active metric, reset it
            if (currentMetric === metric) {
                currentMetric = '';
                this.classList.remove('active-metric');
            } else {
                document.querySelectorAll('.mw-stat-card').forEach(el => el.classList.remove('active-metric'));
                this.classList.add('active-metric');
                currentMetric = metric;
            }

            fetchWorkspaceData();
        });
    });

    // 3. Search Box with Debounce (Live Instant Search)
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                fetchWorkspaceData();
            }, 300);
        });
    }

    // Popup Menus Toggle Logic (Image 2 Figma Style)
    const btnDueDate = document.getElementById('btnDueDate');
    const menuDueDate = document.getElementById('menuDueDate');
    const btnFilters = document.getElementById('btnFilters');
    const menuFilters = document.getElementById('menuFilters');
    const btnPeriod = document.getElementById('btnPeriod');
    const menuPeriod = document.getElementById('menuPeriod');
    const periodBtnText = document.getElementById('periodBtnText');
    const periodFromInput = document.getElementById('periodFromInput');
    const periodToInput = document.getElementById('periodToInput');
    const btnApplyPeriod = document.getElementById('btnApplyPeriod');
    const btnClearPeriod = document.getElementById('btnClearPeriod');

    function formatShortDate(iso) {
        if (!iso) return '';
        const parts = iso.split('-');
        if (parts.length !== 3) return iso;
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const m = parseInt(parts[1], 10) - 1;
        return parts[2] + ' ' + (months[m] || parts[1]);
    }

    function updatePeriodButtonUi() {
        if (!btnPeriod || !periodBtnText) return;
        if (currentPeriodFrom && currentPeriodTo) {
            btnPeriod.classList.add('active');
            periodBtnText.textContent = formatShortDate(currentPeriodFrom) + ' - ' + formatShortDate(currentPeriodTo);
        } else if (currentPeriodFrom) {
            btnPeriod.classList.add('active');
            periodBtnText.textContent = 'From ' + formatShortDate(currentPeriodFrom);
        } else if (currentPeriodTo) {
            btnPeriod.classList.add('active');
            periodBtnText.textContent = 'Until ' + formatShortDate(currentPeriodTo);
        } else {
            btnPeriod.classList.remove('active');
            periodBtnText.textContent = 'Period';
        }
    }
    updatePeriodButtonUi();

    if (btnDueDate && menuDueDate) {
        btnDueDate.addEventListener('click', function (e) {
            e.stopPropagation();
            if (menuFilters) menuFilters.classList.remove('show');
            if (menuPeriod) menuPeriod.classList.remove('show');
            menuDueDate.classList.toggle('show');
        });
    }

    if (btnFilters && menuFilters) {
        btnFilters.addEventListener('click', function (e) {
            e.stopPropagation();
            if (menuDueDate) menuDueDate.classList.remove('show');
            if (menuPeriod) menuPeriod.classList.remove('show');
            menuFilters.classList.toggle('show');
        });
    }

    if (btnPeriod && menuPeriod) {
        btnPeriod.addEventListener('click', function (e) {
            e.stopPropagation();
            if (menuDueDate) menuDueDate.classList.remove('show');
            if (menuFilters) menuFilters.classList.remove('show');
            menuPeriod.classList.toggle('show');
        });

        menuPeriod.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }

    if (btnApplyPeriod) {
        btnApplyPeriod.addEventListener('click', function () {
            let fromVal = periodFromInput ? periodFromInput.value.trim() : '';
            let toVal = periodToInput ? periodToInput.value.trim() : '';
            if (fromVal && toVal && fromVal > toVal) {
                [fromVal, toVal] = [toVal, fromVal];
                if (periodFromInput) periodFromInput.value = fromVal;
                if (periodToInput) periodToInput.value = toVal;
            }
            currentPeriodFrom = fromVal;
            currentPeriodTo = toVal;
            updatePeriodButtonUi();
            if (menuPeriod) menuPeriod.classList.remove('show');
            fetchWorkspaceData();
        });
    }

    if (btnClearPeriod) {
        btnClearPeriod.addEventListener('click', function () {
            currentPeriodFrom = '';
            currentPeriodTo = '';
            if (periodFromInput) periodFromInput.value = '';
            if (periodToInput) periodToInput.value = '';
            updatePeriodButtonUi();
            if (menuPeriod) menuPeriod.classList.remove('show');
            fetchWorkspaceData();
        });
    }

    // Close popups on click outside (capture phase so stopPropagation elsewhere can't block it) or Escape
    function closeFilterPopups() {
        if (menuDueDate) menuDueDate.classList.remove('show');
        if (menuFilters) menuFilters.classList.remove('show');
        if (menuPeriod) menuPeriod.classList.remove('show');
    }

    document.addEventListener('click', function (e) {
        if (menuDueDate && !menuDueDate.contains(e.target) && (!btnDueDate || !btnDueDate.contains(e.target))) {
            menuDueDate.classList.remove('show');
        }
        if (menuFilters && !menuFilters.contains(e.target) && (!btnFilters || !btnFilters.contains(e.target))) {
            menuFilters.classList.remove('show');
        }
        if (menuPeriod && !menuPeriod.contains(e.target) && (!btnPeriod || !btnPeriod.contains(e.target))) {
            menuPeriod.classList.remove('show');
        }
    }, true);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeFilterPopups();
    });

    // Table Row Selection Checkboxes (Select / Unselect & Select All)
    const selectAllTasksChk = document.getElementById('mwSelectAllTasks');
    const exportSheetBtnText = document.getElementById('exportSheetBtnText');
    const btnExportSheet = document.getElementById('btnExportSheet');

    function syncTaskSelectionUi() {
        const rowCheckboxes = Array.from(document.querySelectorAll('#mwTasksTbody .mw-row-select'));
        const checkedCount = rowCheckboxes.filter(cb => cb.checked).length;

        if (selectAllTasksChk) {
            selectAllTasksChk.checked = rowCheckboxes.length > 0 && checkedCount === rowCheckboxes.length;
            selectAllTasksChk.indeterminate = checkedCount > 0 && checkedCount < rowCheckboxes.length;
        }
        if (exportSheetBtnText) {
            exportSheetBtnText.textContent = checkedCount > 0 ? `Export Sheet (${checkedCount})` : 'Export Sheet';
        }
        if (btnExportSheet) {
            btnExportSheet.classList.toggle('active', checkedCount > 0);
        }
    }

    if (selectAllTasksChk) {
        selectAllTasksChk.addEventListener('change', function () {
            const isChecked = this.checked;
            document.querySelectorAll('#mwTasksTbody .mw-row-select').forEach(cb => {
                cb.checked = isChecked;
                const tr = cb.closest('tr');
                if (tr) tr.classList.toggle('row-selected', isChecked);
            });
            syncTaskSelectionUi();
        });
    }

    const tasksTbodyEl = document.getElementById('mwTasksTbody');
    if (tasksTbodyEl) {
        tasksTbodyEl.addEventListener('change', function (e) {
            const cb = e.target.closest('.mw-row-select');
            if (!cb) return;
            const tr = cb.closest('tr');
            if (tr) tr.classList.toggle('row-selected', cb.checked);
            syncTaskSelectionUi();
        });
    }

    if (btnExportSheet) {
        btnExportSheet.addEventListener('click', function () {
            const selectedIds = Array.from(document.querySelectorAll('#mwTasksTbody .mw-row-select:checked'))
                .map(cb => cb.value)
                .filter(Boolean);

            const params = new URLSearchParams({
                tab: currentTab,
                status: currentStatus,
                priority: currentPriority,
                metric: currentMetric,
                period_from: currentPeriodFrom,
                period_to: currentPeriodTo,
                search: searchInput ? searchInput.value.trim() : '',
                view_all: currentViewAll ? '1' : '0',
                export: 'excel'
            });
            if (selectedIds.length > 0) {
                params.set('task_ids', selectedIds.join(','));
            }
            window.location.href = `${baseUrl}/my-work-dashboard?${params.toString()}`;
        });
    }

    // Due Date Popup Items
    if (menuDueDate) {
        menuDueDate.querySelectorAll('.mw-popup-item').forEach(item => {
            item.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                menuDueDate.classList.remove('show');
                const metric = this.getAttribute('data-metric');
                currentMetric = metric;

                if (metric) {
                    btnDueDate.classList.add('active');
                } else {
                    btnDueDate.classList.remove('active');
                }

                document.querySelectorAll('.mw-stat-card').forEach(el => {
                    if (el.getAttribute('data-metric') === metric && metric) {
                        el.classList.add('active-metric');
                    } else {
                        el.classList.remove('active-metric');
                    }
                });

                fetchWorkspaceData();
            });
        });
    }

    // Filters Popup Items (Priority and Status)
    if (menuFilters) {
        menuFilters.querySelectorAll('.mw-popup-item[data-priority]').forEach(item => {
            item.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                menuFilters.classList.remove('show');
                currentPriority = this.getAttribute('data-priority');
                fetchWorkspaceData();
            });
        });

        menuFilters.querySelectorAll('.mw-popup-item[data-status]').forEach(item => {
            item.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                menuFilters.classList.remove('show');
                currentStatus = this.getAttribute('data-status');
                fetchWorkspaceData();
            });
        });
    }

    // 4. Delete Task with Custom Confirmation Modal
    const deleteModal = document.getElementById('mwDeleteModal');
    const deleteModalBackdrop = document.getElementById('mwDeleteModalBackdrop');
    const btnCancelDelete = document.getElementById('btnCancelDeleteTask');
    const btnConfirmDelete = document.getElementById('btnConfirmDeleteTask');

    let pendingDeleteTaskId = null;
    let pendingDeleteRow = null;

    function closeDeleteModal() {
        if (!deleteModal || !deleteModalBackdrop) return;
        deleteModal.classList.remove('show');
        deleteModalBackdrop.classList.remove('show');
        deleteModal.setAttribute('aria-hidden', 'true');
        pendingDeleteTaskId = null;
        pendingDeleteRow = null;
        if (btnConfirmDelete) {
            btnConfirmDelete.disabled = false;
            btnConfirmDelete.innerHTML = '<i class="fa-solid fa-trash-can me-1"></i> Delete Task';
        }
    }

    if (btnCancelDelete) {
        btnCancelDelete.addEventListener('click', closeDeleteModal);
    }
    if (deleteModalBackdrop) {
        deleteModalBackdrop.addEventListener('click', closeDeleteModal);
    }

    window.deleteMyWorkTask = function(taskId, btnEl) {
        pendingDeleteTaskId = taskId;
        pendingDeleteRow = btnEl ? btnEl.closest('tr') : document.querySelector(`tr[data-task-id="${taskId}"]`);

        if (deleteModal && deleteModalBackdrop) {
            deleteModal.classList.add('show');
            deleteModalBackdrop.classList.add('show');
            deleteModal.setAttribute('aria-hidden', 'false');
        }
    };

    if (btnConfirmDelete) {
        btnConfirmDelete.addEventListener('click', function() {
            if (!pendingDeleteTaskId) return;

            const taskId = pendingDeleteTaskId;
            const row = pendingDeleteRow;

            btnConfirmDelete.disabled = true;
            btnConfirmDelete.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Deleting...';

            if (row) {
                row.style.opacity = '0.35';
                row.style.pointerEvents = 'none';
            }

            fetch(`${baseUrl}/my-work/delete/${taskId}?ajax=1`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                closeDeleteModal();
                if (data.status === 'success') {
                    showMwToast(data.message || 'Task deleted successfully.', 'success');
                    if (row) {
                        row.remove();
                    }
                    // Close drawer if this task is currently open in drawer
                    if (typeof currentDetailTaskId !== 'undefined' && currentDetailTaskId === taskId) {
                        if (typeof closeTaskDetail === 'function') closeTaskDetail();
                    }
                    // Refresh statistics and data seamlessly
                    fetchWorkspaceData();
                } else {
                    showMwToast(data.message || 'Failed to delete task.', 'error');
                    if (row) {
                        row.style.opacity = '1';
                        row.style.pointerEvents = 'auto';
                    }
                }
            })
            .catch(err => {
                console.error('Delete error:', err);
                closeDeleteModal();
                showMwToast('An error occurred while deleting the task.', 'error');
                if (row) {
                    row.style.opacity = '1';
                    row.style.pointerEvents = 'auto';
                }
            });
        });
    }

    // =========================================================================
    // 5. Create Task Slide Modal (Right Drawer) Logic
    // =========================================================================
    const btnOpenCreateTask = document.getElementById('btnOpenCreateTask');
    const drawer = document.getElementById('mwCreateTaskDrawer');
    const backdrop = document.getElementById('mwDrawerBackdrop');
    const btnCloseCreateTask = document.getElementById('btnCloseCreateTask');
    const btnCancelDrawer = document.getElementById('btnCancelDrawer');
    const formCreateTask = document.getElementById('mwCreateTaskForm');
    const btnSubmitDrawer = document.getElementById('btnSubmitDrawer');

    window.syncWorkingHourFromHm = function () {
        const hrEl = document.getElementById('drawerWorkingHourHr');
        const minEl = document.getElementById('drawerWorkingHourMin');
        const hiddenEl = document.getElementById('drawerWorkingHour');
        if (!hrEl || !minEl || !hiddenEl) return;

        const rawHr = hrEl.value.trim();
        const rawMin = minEl.value.trim();
        if (rawHr === '' && rawMin === '') {
            hiddenEl.value = '';
            return;
        }

        let h = Math.max(0, Math.min(24, parseInt(rawHr || '0', 10) || 0));
        let m = Math.max(0, Math.min(59, parseInt(rawMin || '0', 10) || 0));
        if (h === 24 && m > 0) m = 0;

        if (rawHr !== '' && parseInt(rawHr, 10) !== h) hrEl.value = h;
        if (rawMin !== '' && parseInt(rawMin, 10) !== m) minEl.value = m;

        hiddenEl.value = (h + (m / 60)).toFixed(2);
    };

    window.setWorkingHourInputs = function (val) {
        const hrEl = document.getElementById('drawerWorkingHourHr');
        const minEl = document.getElementById('drawerWorkingHourMin');
        const hiddenEl = document.getElementById('drawerWorkingHour');
        if (!hrEl || !minEl || !hiddenEl) return;

        if (val === null || val === undefined || val === '') {
            hrEl.value = '';
            minEl.value = '';
            hiddenEl.value = '';
            return;
        }

        const totalMin = Math.max(0, Math.round(parseFloat(val) * 60));
        const h = Math.floor(totalMin / 60);
        const m = totalMin % 60;
        hrEl.value = h > 0 ? h : (m > 0 ? 0 : '');
        minEl.value = m > 0 ? m : (h > 0 ? 0 : '');
        hiddenEl.value = (h + (m / 60)).toFixed(2);
    };

    window.formatWorkingHourLabel = function (val) {
        const totalMin = Math.max(0, Math.round(parseFloat(val) * 60));
        const h = Math.floor(totalMin / 60);
        const m = totalMin % 60;
        const parts = [];
        if (h > 0) parts.push(`${h}h`);
        if (m > 0) parts.push(`${m}m`);
        return parts.length ? parts.join(' ') : '0m';
    };

    function openDrawer(mode = 'create') {
        if (drawer && backdrop) {
            const isEdit = (mode === 'edit');
            const drawerTitle = document.getElementById('mwDrawerTitle');
            const drawerSubtitle = document.getElementById('mwDrawerSubtitle');
            const editIdInput = document.getElementById('drawerEditTaskId');
            const isSelf = !isEdit && (arguments[1] === 'self');

            if (!isEdit && !isSelf && typeof isCurrentUserDeptHead !== 'undefined' && isCurrentUserDeptHead) {
                const curUid = '<?= (int)$userId ?>';
                const boxAssignedTo = document.getElementById('taskAssignedToSelect');
                if (boxAssignedTo) {
                    boxAssignedTo.querySelectorAll('input[type=radio]').forEach(r => { r.checked = false; });
                    if (boxAssignedTo._refresh) boxAssignedTo._refresh();
                }
                const boxApprover = document.getElementById('taskApproverSelect');
                if (boxApprover) {
                    boxApprover.querySelectorAll('input[type=radio]').forEach(r => {
                        r.checked = (String(r.value) === curUid);
                    });
                    if (boxApprover._refresh) boxApprover._refresh();
                }
                if (typeof updateNoticeBox === 'function') updateNoticeBox();
            }

            const colTaskOwner = document.getElementById('colTaskOwner');
            const colAssignedTo = document.getElementById('colAssignedTo');
            const colWorkingHour = document.getElementById('colWorkingHour');
            if (colTaskOwner) colTaskOwner.style.display = isSelf ? 'none' : '';
            if (colAssignedTo) colAssignedTo.style.display = isSelf ? 'none' : '';
            if (colWorkingHour) {
                colWorkingHour.style.display = isSelf ? '' : 'none';
                if (!isSelf && !isEdit) {
                    setWorkingHourInputs('');
                }
                if (isSelf && !isEdit) {
                    setWorkingHourInputs('');
                }
            }
            const wrapSelfCompleted = document.getElementById('wrapSelfCompleted');
            if (wrapSelfCompleted) {
                wrapSelfCompleted.style.display = isSelf ? '' : 'none';
                if (!isSelf) {
                    const chkSC = document.getElementById('chkSelfCompleted');
                    if (chkSC) chkSC.checked = false;
                }
            }

            if (drawerTitle) {
                drawerTitle.innerText = isEdit ? 'Edit task' : (isSelf ? 'Create Self Task' : 'Create task');
            }
            if (drawerSubtitle) {
                drawerSubtitle.innerText = isEdit
                    ? 'Update details, owner and deadline.'
                    : (isSelf ? 'Define the output and deadline for your task.' : 'Define the output, owner and deadline.');
            }
            if (btnSubmitDrawer) {
                btnSubmitDrawer.innerHTML = isEdit
                    ? '<i class="fa-solid fa-check me-1"></i> Update task'
                    : (isSelf ? '<i class="fa-solid fa-plus me-1"></i> Create task' : '<i class="fa-solid fa-plus me-1"></i> Create & assign');
            }

            drawer.classList.add('show');
            backdrop.classList.add('show');
            document.body.style.overflow = 'hidden';
            const titleInput = document.getElementById('drawerTaskTitle');
            if (titleInput) setTimeout(() => titleInput.focus(), 320);
        }
    }

    function resetDrawerForm() {
        if (!formCreateTask) return;
        formCreateTask.reset();
        const editIdInput = document.getElementById('drawerEditTaskId');
        if (editIdInput) editIdInput.value = '';
        if (expectedList) {
            expectedList.querySelectorAll('.mw-expected-row').forEach((r, idx) => { if (idx > 0) r.remove(); });
        }
        if (rowRecurrenceEnd) rowRecurrenceEnd.style.display = 'none';
        const selRec = document.getElementById('taskRecurrenceType');
        if (selRec) selRec.required = false;
        if (typeof window.syncDeadlineRequirement === 'function') {
            window.syncDeadlineRequirement(false);
        }
        const dlTimeReset = document.getElementById('drawerDeadlineTime');
        if (dlTimeReset) dlTimeReset.value = '18:00';
        if (typeof window.setCustomRecurringDates === 'function') {
            window.setCustomRecurringDates([]);
        }
        document.querySelectorAll('.mw-multi').forEach(b => {
            const s = b.querySelector('.mw-multi-search');
            if (s) s.value = '';
            b.querySelectorAll('.mw-multi-item').forEach(l => l.style.display = '');
            if (b._refresh) b._refresh();
        });
        updateNoticeBox();
    }

    function closeDrawer() {
        if (drawer && backdrop) {
            drawer.classList.remove('show');
            backdrop.classList.remove('show');
            document.body.style.overflow = '';
            resetDrawerForm();
            const drawerTitle = document.getElementById('mwDrawerTitle');
            if (drawerTitle) drawerTitle.innerText = 'Create task';
            if (btnSubmitDrawer) btnSubmitDrawer.innerHTML = '<i class="fa-solid fa-plus me-1"></i> Create & assign';
        }
    }

    const taskTypeModalEl = document.getElementById('mwTaskTypeModal');
    const btnChooseSelfTask = document.getElementById('btnChooseSelfTask');
    const btnChooseOthersTask = document.getElementById('btnChooseOthersTask');

    if (btnOpenCreateTask) {
        btnOpenCreateTask.addEventListener('click', function() {
            if (taskTypeModalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(taskTypeModalEl).show();
            } else {
                resetDrawerForm();
                openDrawer('create', 'others');
            }
        });
    }

    if (btnChooseSelfTask) {
        btnChooseSelfTask.addEventListener('click', function() {
            if (taskTypeModalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(taskTypeModalEl).hide();
            }
            resetDrawerForm();
            const curUid = '<?= (int)$userId ?>';
            const boxAssignedTo = document.getElementById('taskAssignedToSelect');
            if (boxAssignedTo) {
                boxAssignedTo.querySelectorAll('input[type=radio]').forEach(r => {
                    r.checked = (String(r.value) === curUid);
                });
                if (boxAssignedTo._refresh) boxAssignedTo._refresh();
            }
            const boxCc = document.querySelector('.mw-multi[data-placeholder="Select CC..."]');
            if (boxCc) {
                boxCc.querySelectorAll('input[type=checkbox]').forEach(c => { c.checked = false; });
                if (boxCc._refresh) boxCc._refresh();
            }
            updateNoticeBox();
            openDrawer('create', 'self');
        });
    }

    if (btnChooseOthersTask) {
        btnChooseOthersTask.addEventListener('click', function() {
            if (taskTypeModalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(taskTypeModalEl).hide();
            }
            resetDrawerForm();
            openDrawer('create', 'others');
        });
    }
    if (btnCloseCreateTask) btnCloseCreateTask.addEventListener('click', closeDrawer);
    if (btnCancelDrawer) btnCancelDrawer.addEventListener('click', closeDrawer);
    // Keep create/edit drawer open on outside backdrop click to prevent losing unsaved task input

    // Global function to open Edit Drawer for a Task
    window.openEditTaskDrawer = function(taskId, event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        resetDrawerForm();
        const editIdInput = document.getElementById('drawerEditTaskId');
        if (editIdInput) editIdInput.value = taskId;
        openDrawer('edit');

        // Show loading state in title field
        const titleInput = document.getElementById('drawerTaskTitle');
        if (titleInput) titleInput.placeholder = 'Loading task details...';

        fetch(`${baseUrl}/my-work/task-data/${taskId}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.task) {
                const t = data.task;
                if (titleInput) {
                    titleInput.value = t.title || '';
                    titleInput.placeholder = 'Client ledger: verify opening balances';
                }
                const deadlineInput = document.getElementById('drawerDeadline');
                if (deadlineInput) deadlineInput.value = t.deadline || '';
                const deadlineTimeInput = document.getElementById('drawerDeadlineTime');
                if (deadlineTimeInput) deadlineTimeInput.value = t.deadline_time || '18:00';

                const startDateInput = formCreateTask.querySelector('input[name="start_date"]');
                if (startDateInput) startDateInput.value = t.start_date || '';

                const prioritySelect = formCreateTask.querySelector('select[name="priority"]');
                if (prioritySelect && t.priority) prioritySelect.value = t.priority;

                setWorkingHourInputs((t.working_hour !== null && t.working_hour !== undefined) ? t.working_hour : '');
                const colWorkingHourEdit = document.getElementById('colWorkingHour');
                if (colWorkingHourEdit) {
                    const isSelfEdit = (parseInt(t.assigned_to_id, 10) === <?= (int)$userId ?>) || (t.working_hour !== null && t.working_hour !== '');
                    colWorkingHourEdit.style.display = isSelfEdit ? '' : 'none';
                }

                const projectSelect = formCreateTask.querySelector('select[name="project_id"]');
                if (projectSelect) projectSelect.value = t.project_id || '';

                // Recurring
                const chkRec = document.getElementById('chkIsRecurring');
                if (chkRec) {
                    chkRec.checked = (t.is_recurring === 1);
                    if (rowRecurrenceEnd) rowRecurrenceEnd.style.display = chkRec.checked ? 'block' : 'none';
                    const selRec = document.getElementById('taskRecurrenceType');
                    if (selRec) {
                        selRec.value = t.recurrence_type || '';
                        selRec.required = chkRec.checked;
                    }
                    if (typeof window.syncDeadlineRequirement === 'function') {
                        window.syncDeadlineRequirement(chkRec.checked);
                    }
                    if (typeof window.setCustomRecurringDates === 'function') {
                        window.setCustomRecurringDates(Array.isArray(t.recurrence_custom_dates) ? t.recurrence_custom_dates : []);
                    }
                    const endEl = document.getElementById('customRecurringEndInput');
                    if (endEl) endEl.value = t.recurrence_end_date || '';
                }

                // Expected output field
                const txtExpectedOutput = document.getElementById('drawerExpectedOutput');
                if (txtExpectedOutput) txtExpectedOutput.value = t.expected_output || '';

                // Acceptance checklist rows
                if (expectedList) {
                    expectedList.querySelectorAll('.mw-expected-row').forEach((r, idx) => { if (idx > 0) r.remove(); });
                    const firstTextarea = expectedList.querySelector('textarea');
                    const descs = Array.isArray(t.descriptions) && t.descriptions.length ? t.descriptions : [''];
                    if (firstTextarea) firstTextarea.value = descs[0] || '';
                    for (let i = 1; i < descs.length; i++) {
                        const row = document.createElement('div');
                        row.className = 'd-flex align-items-start gap-2 mb-2 mw-expected-row';
                        row.innerHTML = `<textarea name="description[]" class="mw-form-textarea" rows="1" placeholder="Another checklist item"></textarea>
                            <button type="button" class="mw-btn-create" title="Remove" style="white-space:nowrap;background:#C92A2A;"><i class="fa-solid fa-xmark"></i></button>`;
                        row.querySelector('textarea').value = descs[i];
                        row.querySelector('button').addEventListener('click', () => row.remove());
                        expectedList.appendChild(row);
                    }
                }

                // Assigned To (single select radio)
                const boxAssignedTo = document.getElementById('taskAssignedToSelect');
                if (boxAssignedTo && t.assigned_to_id) {
                    boxAssignedTo.querySelectorAll('input[type=radio]').forEach(r => {
                        r.checked = (parseInt(r.value, 10) === parseInt(t.assigned_to_id, 10));
                    });
                    if (boxAssignedTo._refresh) boxAssignedTo._refresh();
                }

                // Approver (single select radio)
                const boxApprover = document.getElementById('taskApproverSelect');
                if (boxApprover) {
                    boxApprover.querySelectorAll('input[type=radio]').forEach(r => {
                        r.checked = (t.approver_id && parseInt(r.value, 10) === parseInt(t.approver_id, 10));
                    });
                    if (boxApprover._refresh) boxApprover._refresh();
                }

                // Reviewer (single select radio)
                const boxReviewer = document.getElementById('taskReviewerSelect');
                if (boxReviewer) {
                    boxReviewer.querySelectorAll('input[type=radio]').forEach(r => {
                        r.checked = (t.reviewer_id && parseInt(r.value, 10) === parseInt(t.reviewer_id, 10));
                    });
                    if (boxReviewer._refresh) boxReviewer._refresh();
                }

                // CC (multiple select checkbox)
                const boxCc = document.querySelector('.mw-multi[data-placeholder="Select CC..."]');
                if (boxCc) {
                    const ccIds = Array.isArray(t.cc_ids) ? t.cc_ids.map(Number) : [];
                    boxCc.querySelectorAll('input[type=checkbox]').forEach(c => {
                        c.checked = ccIds.includes(parseInt(c.value, 10));
                    });
                    if (boxCc._refresh) boxCc._refresh();
                }

                // Collaborators (multiple select checkbox)
                const boxCollab = document.querySelector('.mw-multi[data-placeholder="Select Collaborators..."]');
                if (boxCollab) {
                    const colIds = Array.isArray(t.collaborator_ids) ? t.collaborator_ids.map(Number) : [];
                    boxCollab.querySelectorAll('input[type=checkbox]').forEach(c => {
                        c.checked = colIds.includes(parseInt(c.value, 10));
                    });
                    if (boxCollab._refresh) boxCollab._refresh();
                }

                updateNoticeBox();
            } else {
                showMwToast(data.message || 'Failed to load task details.', 'error');
                closeDrawer();
            }
        })
        .catch(err => {
            console.error('Error fetching edit task data:', err);
            showMwToast('Could not load task details for editing.', 'error');
            closeDrawer();
        });
    };

    // Do not auto-close the create/edit drawer on Escape key; close only via Close/Cancel button

    // =========================================================================
    // Task detail drawer (right side) - opens when a task row is clicked
    // =========================================================================
    const tdEl = document.getElementById('mwTd');
    const tdBackdrop = document.getElementById('mwTdBackdrop');
    const tdBody = document.getElementById('mwTdBody');
    const tdNote = document.getElementById('mwTdNote');
    const tdEsc = s => String(s ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
    const tdInitials = n => String(n || '?').replace(/\s*\([^)]*\)/g, '').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase();
    const tdAvatarHtml = (name, photo) => {
        if (photo) {
            return `<img src="${tdEsc(photo)}" alt="${tdEsc(name)}" class="mw-td-avatar" style="object-fit:cover;" onerror="this.outerHTML='<span class=\\'mw-td-avatar\\'>${tdEsc(tdInitials(name))}</span>'">`;
        }
        return `<span class="mw-td-avatar">${tdEsc(tdInitials(name))}</span>`;
    };
    const tdPeople = list => {
        if (!list || !list.length) return '<span class="mw-td-val plain">—</span>';
        return list.map(item => {
            const name = typeof item === 'object' && item !== null ? item.name : item;
            const photo = typeof item === 'object' && item !== null ? item.photo : null;
            return `<span class="mw-td-val">${tdAvatarHtml(name, photo)}${tdEsc(name)}</span>`;
        }).join('');
    };

    function closeTaskDetail() {
        if (!tdEl) return;
        tdEl.classList.remove('show');
        tdBackdrop.classList.remove('show');
        tdEl.setAttribute('aria-hidden', 'true');
    }

    const btnDrawerCompleteTask = document.getElementById('btnDrawerCompleteTask');
    let currentDetailTaskId = null;

    function renderTaskDetail(t) {
        currentDetailTaskId = t.id;
        const isReviewerView = Boolean(!t.is_completed && (t.can_approve || t.can_submit_for_approval));
        const approvalNoteHtml = (t.approval_note && String(t.approval_note).trim()) ? `
            <div class="mw-td-sec" style="border-bottom:none; margin-top: 12px;">
                <div style="background:#F0FDF4; border:1px solid #BBF7D0; border-radius:10px; padding:12px 14px;">
                    <div style="display:flex; align-items:center; gap:6px; font-size:12.5px; font-weight:700; color:#087F5B; margin-bottom:6px;">
                        <i class="fa-solid fa-file-signature"></i>
                        <span>Reviewer Approval Note</span>
                    </div>
                    <div style="font-size:13px; color:#1E293B; line-height:1.55; white-space:pre-wrap;">${tdEsc(String(t.approval_note).trim())}</div>
                </div>
            </div>` : '';
        const remindBtnHtml = (t.is_owner && !t.is_completed)
            ? `<button type="button" class="mw-td-remind-btn" id="btnSendTaskReminder" title="Send email reminder to Assignee, Collaborators, Reviewer & CC">
                <i class="fa-regular fa-bell"></i> Remind
               </button>`
            : '';
        const bindRemindBtn = () => {
            const btnRemind = tdBody.querySelector('#btnSendTaskReminder');
            if (!btnRemind) return;
            btnRemind.addEventListener('click', function() {
                btnRemind.disabled = true;
                btnRemind.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending...';

                fetch(`${baseUrl}/my-work/send-reminder/${t.id}`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        showMwToast(data.message || 'Reminder email sent to all task members!', 'success');
                        const activeTabEl = tdBody.querySelector('.mw-td-tab.active');
                        const activePaneIdx = activeTabEl ? activeTabEl.getAttribute('data-pane') : null;
                        openTaskDetail(t.id, activePaneIdx);
                    } else {
                        showMwToast(data.message || 'Failed to send reminder.', 'error');
                        btnRemind.disabled = false;
                        btnRemind.innerHTML = '<i class="fa-regular fa-bell"></i> Remind';
                    }
                })
                .catch(err => {
                    console.error('Error sending task reminder:', err);
                    showMwToast('Network error while sending reminder.', 'error');
                    btnRemind.disabled = false;
                    btnRemind.innerHTML = '<i class="fa-regular fa-bell"></i> Remind';
                });
            });
        };

        const pendingExtHtml = t.pending_extension ? `
            <div class="mw-td-sec" style="background:#FFF9DB; border:1px solid #FFE066; border-radius:10px; padding:12px 14px; margin-top:12px;">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:200px;">
                        <div style="font-size:12px; font-weight:700; color:#8D5B00; text-transform:uppercase; letter-spacing:0.4px;">
                            <i class="fa-regular fa-calendar-plus me-1"></i> Deadline Extension Requested
                        </div>
                        <div style="font-size:13px; color:#142D26; margin-top:4px;">
                            <strong>${tdEsc(t.pending_extension.requested_by)}</strong> requested to extend deadline to
                            <strong style="color:#087F5B;">${tdEsc(t.pending_extension.deadline_formatted)}</strong>
                        </div>
                        ${t.pending_extension.reason ? `<div style="font-size:12px; color:#5A6B63; margin-top:3px;">Reason: "${tdEsc(t.pending_extension.reason)}"</div>` : ''}
                    </div>
                    ${t.pending_extension.can_approve ? `
                    <div style="display:flex; align-items:center; gap:6px;">
                        <button type="button" class="mw-td-btn green js-ext-action" data-action="approve" style="padding:6px 12px; font-size:12px;">
                            <i class="fa-solid fa-check me-1"></i> Approve
                        </button>
                        <button type="button" class="mw-td-btn js-ext-action" data-action="reject" style="padding:6px 10px; font-size:12px;">
                            Decline
                        </button>
                    </div>` : `<span style="font-size:11.5px; font-weight:600; color:#8D5B00;">Awaiting approval</span>`}
                </div>
            </div>` : '';

        const bindExtensionActions = () => {
            tdBody.querySelectorAll('.js-ext-action').forEach(btn => {
                btn.addEventListener('click', function() {
                    const act = this.dataset.action;
                    this.disabled = true;
                    const origHtml = this.innerHTML;
                    this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
                    const fd = new FormData();
                    fd.append('action', act);
                    fetch(`${baseUrl}/my-work/handle-extension/${t.id}`, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showMwToast(data.message || 'Updated.', 'success');
                            openTaskDetail(t.id);
                            if (typeof fetchWorkspaceData === 'function') fetchWorkspaceData();
                        } else {
                            showMwToast(data.message || 'Failed to process request.', 'error');
                            this.disabled = false;
                            this.innerHTML = origHtml;
                        }
                    })
                    .catch(() => {
                        showMwToast('Network error occurred.', 'error');
                        this.disabled = false;
                        this.innerHTML = origHtml;
                    });
                });
            });
        };

        if (isReviewerView) {
            // =========================================================================
            // Reviewer Submission Drawer Layout (Figma Spec)
            // =========================================================================
            const ownerInitial = tdInitials(t.owner);
            const reviewerInitial = tdInitials(t.current_user_name || 'MJ');
            const ownerName = t.owner;
            const reviewerDisplay = `You · ${tdEsc(t.current_user_name || 'Mehedi H. Jony')}`;
            const departmentName = t.department || 'General';
            const dueDateDisplay = t.deadline || 'No deadline';
            const submissionText = (t.expected_output && t.expected_output.trim())
                ? tdEsc(t.expected_output).replace(/\n/g, '<br>')
                : (t.description_html ? t.description_html : 'No submission summary provided.');

            // Acceptance checks (all items completed or submitted)
            let checksHtml = '';
            if (Array.isArray(t.checklist) && t.checklist.length > 0) {
                const totalChecks = t.checklist.length;
                const completedChecks = t.checklist.filter(c => !!c.completed).length;
                checksHtml = `
                    <div class="mw-td-sec-head" style="margin-bottom:14px;">
                        <h4 style="font-size:16px;">Acceptance checks</h4>
                        <span class="mw-cl-counter-badge">${completedChecks} of ${totalChecks} complete</span>
                    </div>
                    <div class="mw-cl-items-wrap" style="margin-bottom:20px;">` +
                    t.checklist.map(item => {
                        const isChecked = !!item.completed;
                        const boxClass = isChecked ? 'checked' : 'unchecked';
                        const textClass = isChecked ? 'checked' : 'unchecked';
                        return `
                        <div class="mw-cl-item" style="cursor:default; margin-bottom:12px;">
                            <span class="mw-cl-box ${boxClass}" style="${isChecked ? 'background:#087F5B; border-color:#087F5B;' : 'background:#FFFFFF; border:1.5px solid #CCD7D0;'}">
                                ${isChecked ? '<svg width="10" height="8" viewBox="0 0 10 8" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M1.25 4L3.75 6.5L8.75 1.5" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>' : ''}
                            </span>
                            <span class="mw-cl-item-text ${textClass}" style="font-size:13px;">${tdEsc(item.text)}</span>
                        </div>`;
                    }).join('') +
                    `</div>`;
            }

            // Evidence attachment
            const evidenceHtml = t.attachment_url
                ? `<div class="mw-td-sec" style="margin-top:0;">
                    <h4 style="font-size:16px; margin-bottom:12px;">Evidence</h4>
                    <a class="mw-td-file" href="${tdEsc(t.attachment_url)}" target="_blank">
                        <span class="mw-td-file-left">
                            <i class="fa-regular fa-file-lines mw-td-file-icon"></i>
                            <span style="font-size:13px; font-weight:400;">${tdEsc(t.attachment_name)}</span>
                        </span>
                        <span class="mw-td-file-size">Open</span>
                    </a>
                   </div>`
                : '';

            // Build Activity & Comments HTML for Reviewer / Approver tabs
            const renderRevActItem = (act) => {
                const isSystem = (act.type === 'system');
                const initial = tdInitials(act.user_name || 'U');
                const attachChip = (act.attachment_url && act.attachment_name)
                    ? `<div><a href="${tdEsc(act.attachment_url)}" target="_blank" rel="noopener noreferrer" class="mw-act-attach-chip"><i class="fa-solid fa-paperclip"></i><span>${tdEsc(act.attachment_name)}</span></a></div>`
                    : '';
                const avatarHtml = act.user_photo
                    ? `<img src="${tdEsc(act.user_photo)}" alt="${tdEsc(act.user_name)}" class="mw-act-avatar" style="object-fit:cover;" onerror="this.outerHTML='<span class=\\'mw-act-avatar\\'>${tdEsc(initial)}</span>'">`
                    : `<span class="mw-act-avatar">${tdEsc(initial)}</span>`;
                const bodyContent = isSystem
                    ? `<div class="mw-act-comment" style="color:#65776F; font-style:italic;">${tdEsc(act.activity)}</div>`
                    : `<div class="mw-act-comment">${tdEsc(act.activity)}</div>`;
                return `
                    <div class="mw-activity-item">
                        ${avatarHtml}
                        <div style="flex:1;">
                            <div class="mw-act-head">${tdEsc(act.user_name)} <span class="mw-act-time">· ${tdEsc(act.created_at)}</span></div>
                            ${bodyContent}
                            ${attachChip}
                        </div>
                    </div>`;
            };
            const revActivities = Array.isArray(t.activities) ? t.activities : [];
            const revActivitiesHtml = revActivities.length > 0
                ? `<div class="mw-activity-timeline" style="margin-bottom:12px;">${revActivities.map(renderRevActItem).join('')}</div>`
                : '<div class="mw-td-empty mb-2">No activity yet.</div>';
            const revComments = revActivities.filter(a => a.type === 'comment');
            const revCommentsHtml = revComments.length > 0
                ? `<div class="mw-activity-timeline" style="margin-bottom:12px;">${revComments.map(renderRevActItem).join('')}</div>`
                : '<div class="mw-td-empty mb-2">No comments yet.</div>';
            const revTabsHtml = ['Overview', `Activity (${revActivities.length})`, `Comments (${revComments.length})`].map((n, i) =>
                `<button type="button" class="mw-td-tab ${i === 0 ? 'active' : ''}" data-pane="${i}">${n}</button>`).join('');

            tdBody.innerHTML = `
                <div class="mw-td-top">
                    <span>${tdEsc(t.code)} · ${tdEsc(t.project)}</span>
                    <button type="button" class="mw-td-close" id="mwTdClose" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <h2 class="mw-td-title" style="font-size:25px; line-height:30px; margin:14px 0 12px;">${tdEsc(t.title)}</h2>
                <div class="mw-td-pills" style="margin-bottom:14px; align-items:center;">
                    <span class="mw-td-pill in-review">${t.can_approve ? 'Pending approval' : 'In review'}</span>
                    ${t.due_badge ? `<span class="mw-td-pill ${t.overdue ? 'overdue' : ''}">${tdEsc(t.due_badge)}</span>` : ''}
                    ${remindBtnHtml ? `<span style="margin-left:auto;">${remindBtnHtml}</span>` : ''}
                </div>
                <div class="mw-td-tabs">${revTabsHtml}</div>

                <div data-td-pane="0">
                <!-- Your review / approval is needed banner -->
                <div class="mw-rev-banner">
                    <div class="mw-rev-banner-title">${t.can_approve ? 'Your approval is needed' : 'Your review is needed'}</div>
                    <div class="mw-rev-banner-sub">${tdEsc(ownerName)} submitted this task ${tdEsc(t.submission_time ? 'on ' + t.submission_time : (t.can_approve ? 'for your approval' : 'for your review'))}.</div>
                </div>

                <!-- 4-col Meta Grid -->
                <div class="mw-td-grid" style="margin-bottom:24px;">
                    <div>
                        <div class="mw-td-label">Task owner</div>
                        <div class="mw-td-val">
                            ${tdAvatarHtml(ownerName, t.owner_user ? t.owner_user.photo : null)}
                            <span>${tdEsc(ownerName)}</span>
                        </div>
                    </div>
                    <div>
                        <div class="mw-td-label">Approver</div>
                        <div class="mw-td-val">
                            ${t.approver_user ? `${tdAvatarHtml(t.approver_user.name, t.approver_user.photo)}<span>${tdEsc(t.approver_user.name)}</span>` : '<span class="mw-td-empty">—</span>'}
                        </div>
                    </div>
                    <div>
                        <div class="mw-td-label">Reviewer / SQA</div>
                        <div class="mw-td-val">
                            <span class="mw-td-avatar">${tdEsc(reviewerInitial)}</span>
                            <span>${reviewerDisplay}</span>
                        </div>
                    </div>
                    <div>
                        <div class="mw-td-label">Due date</div>
                        <div class="mw-td-val">${tdEsc(dueDateDisplay)}</div>
                    </div>
                    <div>
                        <div class="mw-td-label">Department</div>
                        <div class="mw-td-val plain">${tdEsc(departmentName)}</div>
                    </div>
                </div>

                <!-- Submission summary -->
                <div class="mw-td-sec">
                    <h3 class="mw-rev-summary-title">Submission summary</h3>
                    <div class="mw-rev-summary-text">${submissionText}</div>
                </div>

                <!-- Acceptance checks -->
                ${checksHtml ? `<div class="mw-td-sec">${checksHtml}</div>` : ''}

                <!-- Evidence -->
                ${evidenceHtml}

                ${pendingExtHtml}

                <!-- Review note input (Reviewer only) -->
                ${(!t.is_review_approved && t.can_submit_for_approval) ? `
                <div class="mw-td-sec" style="border-bottom:none;">
                    <div class="mw-rev-note-head">
                        <span class="mw-rev-note-label">Review note</span>
                        <span class="mw-rev-note-req">Required when requesting changes</span>
                    </div>
                    <textarea id="mwReviewFeedbackInput" class="mw-rev-textarea" placeholder="Add review note or feedback..."></textarea>
                    <div style="margin-top:10px; display:flex; justify-content:flex-start; gap:8px;">
                        ${t.can_request_changes ? `
                        <button type="button" class="mw-td-btn" id="btnRevRequestChanges">
                            <i class="fa-solid fa-rotate-left me-1"></i> Request changes
                        </button>` : ''}
                    </div>
                </div>` : ''}
                ${approvalNoteHtml}
                </div>

                <div data-td-pane="1" style="display:none;">
                    <div class="mw-td-sec" style="border-bottom:none;">
                        <h4>Activity</h4>
                        ${revActivitiesHtml}
                    </div>
                </div>

                <div data-td-pane="2" style="display:none;">
                    <div class="mw-td-sec" style="border-bottom:none;">
                        <h4>Comments</h4>
                        ${revCommentsHtml}
                        <div class="mw-figma-comment-box" style="margin-top:10px;">
                            <input type="text" id="mwRevCommentInput" class="mw-figma-comment-input" placeholder="Write a comment..." autocomplete="off">
                            <div class="mw-figma-comment-actions">
                                <button type="button" class="mw-figma-icon-btn" id="mwRevBtnPostComment" title="Post comment" style="color:#087F5B;">
                                    <i class="fa-solid fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            tdBody.querySelector('#mwTdClose').addEventListener('click', closeTaskDetail);
            tdBody.querySelectorAll('.mw-td-tab').forEach(b => b.addEventListener('click', () => {
                tdBody.querySelectorAll('.mw-td-tab').forEach(x => x.classList.toggle('active', x === b));
                tdBody.querySelectorAll('[data-td-pane]').forEach(p => p.style.display = p.dataset.tdPane === b.dataset.pane ? '' : 'none');
            }));
            const revCommentInput = tdBody.querySelector('#mwRevCommentInput');
            const revCommentBtn = tdBody.querySelector('#mwRevBtnPostComment');
            const postRevComment = () => {
                const txt = revCommentInput ? revCommentInput.value.trim() : '';
                if (!txt) return;
                if (revCommentBtn) revCommentBtn.disabled = true;
                const fd = new FormData();
                fd.append('comment', txt);
                fetch(`${baseUrl}/my-work/add-comment/${t.id}`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        openTaskDetail(t.id, 2);
                    } else {
                        showMwToast(data.message || 'Failed to post comment.', 'error');
                    }
                })
                .catch(() => showMwToast('Network error while posting comment.', 'error'))
                .finally(() => { if (revCommentBtn) revCommentBtn.disabled = false; });
            };
            if (revCommentBtn) revCommentBtn.addEventListener('click', postRevComment);
            if (revCommentInput) revCommentInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); postRevComment(); } });
            bindRemindBtn();
            bindExtensionActions();

            // Configure footer for Approver / Reviewer
            const footActions = document.querySelector('.mw-td-foot-actions');
            const revNoteWrap = document.getElementById('mwReviewNoteWrap');
            if (revNoteWrap) revNoteWrap.style.display = 'none';

            if (footActions) {
                if (t.is_review_approved) {
                    footActions.innerHTML = `
                        <button type="button" class="mw-td-btn" disabled style="background:#EDF2EF;color:#087F5B;border-color:#EDF2EF; font-weight:700;">
                            <i class="fa-solid fa-circle-check me-1"></i> Approved & completed
                        </button>
                        <button type="button" class="mw-td-btn" id="btnRevBackToTasks">Back to tasks</button>
                    `;
                    document.getElementById('btnRevBackToTasks').addEventListener('click', closeTaskDetail);
                } else {
                    footActions.innerHTML = `
                        ${t.can_approve ? `
                        <button type="button" class="mw-td-btn green" id="btnRevApproveComplete">
                            <i class="fa-solid fa-check me-1"></i> Approve & complete
                        </button>` : ''}
                        ${t.can_submit_for_approval ? `
                        <button type="button" class="mw-td-btn green" id="btnRevSubmitApproval">
                            <i class="fa-solid fa-paper-plane me-1"></i> Submit for approval
                        </button>` : ''}
                        <button type="button" class="mw-td-btn" id="btnRevBackToTasks">Back to tasks</button>
                    `;

                    document.getElementById('btnRevBackToTasks').addEventListener('click', closeTaskDetail);

                    const btnSubmitApproval = document.getElementById('btnRevSubmitApproval');
                    if (btnSubmitApproval) {
                        btnSubmitApproval.addEventListener('click', function() {
                            const feedbackEl = document.getElementById('mwReviewFeedbackInput');
                            const prefillNote = feedbackEl ? feedbackEl.value.trim() : '';
                            openApprovalNoteModal(t.id, prefillNote);
                        });
                    }

                    const btnReqChanges = document.getElementById('btnRevRequestChanges');
                    if (btnReqChanges) {
                        btnReqChanges.addEventListener('click', function() {
                            const feedbackEl = document.getElementById('mwReviewFeedbackInput');
                            const note = feedbackEl ? feedbackEl.value.trim() : '';
                            if (!note) {
                                showMwToast(`Please add a review note for ${ownerName} before requesting changes.`, 'error');
                                if (feedbackEl) feedbackEl.focus();
                                return;
                            }

                            this.disabled = true;
                            this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Requesting...';

                            const fd = new FormData();
                            fd.append('review_action', 'request_changes');
                            fd.append('review_note', note);

                            fetch(`${baseUrl}/my-work/reviewer-action/${t.id}`, {
                                method: 'POST',
                                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                body: fd
                            })
                            .then(r => r.json())
                            .then(data => {
                                if (data.status === 'success') {
                                    showMwToast('Review note added. Task returned to in progress.', 'success');
                                    closeTaskDetail();
                                    fetchWorkspaceData();
                                } else {
                                    showMwToast(data.message || 'Failed to request changes.', 'error');
                                }
                            })
                            .catch(() => {
                                showMwToast('Network error occurred.', 'error');
                            })
                            .finally(() => {
                                this.disabled = false;
                                this.innerHTML = '<i class="fa-solid fa-rotate-left me-1"></i> Request changes';
                            });
                        });
                    }

                    const btnApproveEl = document.getElementById('btnRevApproveComplete');
                    if (btnApproveEl) {
                        btnApproveEl.addEventListener('click', function() {
                            const feedbackEl = document.getElementById('mwReviewFeedbackInput');
                            const note = feedbackEl ? feedbackEl.value.trim() : '';

                            this.disabled = true;
                            this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Completing...';

                            const fd = new FormData();
                            fd.append('review_action', 'approve');
                            if (note) fd.append('review_note', note);

                            fetch(`${baseUrl}/my-work/reviewer-action/${t.id}`, {
                                method: 'POST',
                                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                body: fd
                            })
                            .then(r => r.json())
                            .then(data => {
                                if (data.status === 'success') {
                                    showMwToast('Task approved and marked as completed!', 'success');
                                    openTaskDetail(t.id);
                                    fetchWorkspaceData();
                                } else {
                                    showMwToast(data.message || 'Failed to approve task.', 'error');
                                }
                            })
                            .catch(() => {
                                showMwToast('Network error occurred.', 'error');
                            })
                            .finally(() => {
                                this.disabled = false;
                                this.innerHTML = '<i class="fa-solid fa-check me-1"></i> Approve & complete';
                            });
                        });
                    }
                }
            }

            tdNote.innerText = t.is_review_approved
                ? `This task has been approved and completed.`
                : (t.can_approve
                    ? `Approve completes the task. ${ownerName} remains the task owner.`
                    : `Submit for approval forwards this task to the Approver (Department Head). Request changes returns it to In progress with your review note.`);
            return;
        }

        // =========================================================================
        // Standard Assignee / Owner Layout
        // =========================================================================
        const tabsHtml = ['Overview', 'Activity', 'Comments'].map((n, i) =>
            `<button type="button" class="mw-td-tab ${i === 0 ? 'active' : ''}" data-pane="${i}">${n}</button>`).join('');
        const blocked = t.blocked ? `
            <div class="mw-td-blocked"><strong><i class="fa-solid fa-triangle-exclamation me-1"></i> Blocked</strong><span>${tdEsc(t.remarks || '')}</span></div>` : '';
        const expectedOut = t.expected_output && t.expected_output.trim()
            ? `<div class="mw-td-text">${tdEsc(t.expected_output).replace(/\n/g, '<br>')}</div>` : '<div class="mw-td-empty">No expected output specified.</div>';

        // Render Acceptance Checklist matching Figma spec
        const buildChecklistInnerHtml = (items, canCheck) => {
            if (Array.isArray(items) && items.length > 0) {
                const completedCount = items.filter(c => !!c.completed).length;
                const pct = Math.round((completedCount / items.length) * 100);
                return `
                    <div class="mw-td-sec-head">
                        <h4>Acceptance checklist</h4>
                        <span class="mw-cl-counter-badge">${completedCount} of ${items.length} complete</span>
                    </div>
                    <div class="mw-cl-progress-bar">
                        <div class="mw-cl-progress-fill" style="width: ${pct}%;"></div>
                    </div>
                    <div class="mw-cl-items-wrap">` +
                    items.map((item, idx) => {
                        const isChecked = !!item.completed;
                        const boxClass = isChecked ? 'checked' : 'unchecked';
                        const textClass = isChecked ? 'checked' : 'unchecked';
                        return `
                            <div class="mw-cl-item" data-cl-idx="${idx}" style="cursor:${canCheck ? 'pointer' : 'default'};">
                                <span class="mw-cl-box ${boxClass}">
                                    ${isChecked ? '<svg width="10" height="8" viewBox="0 0 10 8" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M1.25 4L3.75 6.5L8.75 1.5" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>' : ''}
                                </span>
                                <span class="mw-cl-item-text ${textClass}">${tdEsc(item.text)}</span>
                            </div>`;
                    }).join('') +
                    `</div>`;
            }
            return `
                <div class="mw-td-sec-head">
                    <h4>Acceptance checklist</h4>
                </div>
                <div class="mw-td-empty">No checklist items added.</div>`;
        };

        const addChecklistInputHtml = t.can_add_checklist ? `
            <div class="mw-cl-add-wrap" style="margin-top:10px;">
                <input type="text" id="mwClAddInput" class="mw-form-input" placeholder="Add acceptance checklist item and press Enter..." maxlength="500" style="height:34px; font-size:12.5px; padding:6px 12px;">
            </div>` : '';

        let checklistHtml = `<div id="mwClListContainer">${buildChecklistInnerHtml(t.checklist, !!t.can_check)}</div>${addChecklistInputHtml}`;

        // Precompile sorted teammates regex for full-name @mentions
        const teammatesList = Array.isArray(t.teammates) ? t.teammates : [];
        const sortedTeammateNames = teammatesList
            .map(tm => (tm.name || '').trim())
            .filter(Boolean)
            .sort((a, b) => b.length - a.length);

        const formatMentions = (rawText) => {
            let escaped = tdEsc(rawText);
            if (sortedTeammateNames.length > 0) {
                const escapeReg = s => s.replace(/[-/\\^$*+?.()|[\]{}]/g, '\\$&');
                const exactPattern = new RegExp('@(' + sortedTeammateNames.map(escapeReg).join('|') + ')(?=[.,!?]|$|\\s)', 'g');
                escaped = escaped.replace(exactPattern, '<span class="mw-act-mention">@$1</span>');
            }
            // Fallback for any other single-word or hyphenated @mention not in team list
            return escaped.replace(/(^|\s)@([a-zA-Z0-9_.-]+)(?=[.,!?]|$|\s)/g, '$1<span class="mw-act-mention">@$2</span>');
        };

        // Build single timeline item HTML
        const renderActivityItem = (act) => {
            const isSystem = (act.type === 'system');
            const initial = tdInitials(act.user_name || 'U');
            let formattedActivity = formatMentions(act.activity);
            let attachChip = '';
            if (act.attachment_url && act.attachment_name) {
                attachChip = `
                    <div>
                        <a href="${tdEsc(act.attachment_url)}" target="_blank" rel="noopener noreferrer" class="mw-act-attach-chip">
                            <i class="fa-solid fa-paperclip"></i>
                            <span>${tdEsc(act.attachment_name)}</span>
                            <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:10px; margin-left:2px;"></i>
                        </a>
                    </div>`;
            }
            const avatarHtml = act.user_photo
                ? `<img src="${tdEsc(act.user_photo)}" alt="${tdEsc(act.user_name)}" class="mw-act-avatar" style="object-fit:cover;" onerror="this.outerHTML='<span class=\\'mw-act-avatar\\'>${tdEsc(initial)}</span>'">`
                : `<span class="mw-act-avatar">${tdEsc(initial)}</span>`;

            const bodyContent = isSystem
                ? `<div class="mw-act-comment" style="color:#65776F; font-style:italic;">${formattedActivity}</div>`
                : `<div class="mw-act-comment">${formattedActivity}</div>`;

            return `
                <div class="mw-activity-item">
                    ${avatarHtml}
                    <div style="flex:1;">
                        <div class="mw-act-head">
                            ${tdEsc(act.user_name)} <span class="mw-act-time">· ${tdEsc(act.created_at)}</span>
                        </div>
                        ${bodyContent}
                        ${attachChip}
                    </div>
                </div>`;
        };

        // Render Latest Activity matching Figma spec
        let activitiesHtml = '';
        if (Array.isArray(t.activities) && t.activities.length > 0) {
            activitiesHtml = `
                <div class="mw-activity-timeline" style="margin-bottom:12px;">` +
                t.activities.map(renderActivityItem).join('') +
                `</div>`;
        } else {
            activitiesHtml = '<div class="mw-td-empty mb-2">No activity yet.</div>';
        }

        // Render Comments Only for Comments Tab (exclude system audit logs)
        const commentsList = (Array.isArray(t.activities) ? t.activities : []).filter(act => act.type === 'comment');
        let commentsOnlyHtml = '';
        if (commentsList.length > 0) {
            commentsOnlyHtml = `
                <div class="mw-activity-timeline" style="margin-bottom:12px;">` +
                commentsList.map(renderActivityItem).join('') +
                `</div>`;
        } else {
            commentsOnlyHtml = '<div class="mw-td-empty mb-2">No comments yet.</div>';
        }

        // Figma input box with trailing file upload button (Enter to post comment)
        const commentBoxHtml = `
            <div class="mw-figma-comment-box" id="mwCommentBoxContainer">
                <input type="text" id="mwCommentInput" class="mw-figma-comment-input" placeholder="Write a comment or @mention a teammate…" autocomplete="off">
                <input type="file" id="mwCommentFileInput" style="display:none;" accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip,.csv">
                <div class="mw-figma-comment-actions">
                    <button type="button" class="mw-figma-icon-btn" id="mwBtnAttachFile" title="Attach file">
                        <i class="fa-solid fa-paperclip"></i>
                    </button>
                    <button type="button" class="mw-figma-icon-btn" id="mwBtnPostComment" title="Post comment" style="color: #087F5B;">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </div>
                <!-- Mentions dropdown popup -->
                <div class="mw-mention-popup" id="mwMentionPopup"></div>
            </div>
            <!-- File preview tag -->
            <div class="mw-comment-file-preview" id="mwCommentFilePreview">
                <div class="d-flex align-items-center gap-2 text-truncate">
                    <i class="fa-solid fa-file-lines text-muted"></i>
                    <span id="mwCommentFileName" class="text-truncate"></span>
                </div>
                <span class="file-remove" id="mwBtnRemoveFile" title="Remove file"><i class="fa-solid fa-xmark"></i></span>
            </div>`;

        // Attachments row matching Figma
        const file = t.attachment_url
            ? `<a class="mw-td-file" href="${tdEsc(t.attachment_url)}" target="_blank">
                <span class="mw-td-file-left">
                    <i class="fa-regular fa-file-lines mw-td-file-icon"></i>
                    <span>${tdEsc(t.attachment_name)}</span>
                </span>
                <span class="mw-td-file-size">Open</span>
               </a>`
            : '<div class="mw-td-empty">No attachments.</div>';

        // Task Feedback & Satisfaction Rating section (Completed tasks; Owner, Reviewers, CC, Admin — including self-assigned tasks, excluding assignee)
        let ownerFeedbackHtml = '';
        if (t.is_completed) {
            const currentRating = parseInt(t.satisfaction_rating, 10) || 0;
            if (t.can_give_feedback) {
                if (currentRating > 0) {
                    // Already rated
                    let starsHtml = '';
                    for (let s = 1; s <= 5; s++) {
                        starsHtml += `<i class="fa-${s <= currentRating ? 'solid' : 'regular'} fa-star"></i>`;
                    }
                    ownerFeedbackHtml = `
                        <div class="mw-feedback-readonly">
                            <div>
                                <div style="font-size:11.5px; font-weight:700; color:#65776F; text-transform:uppercase; margin-bottom:4px;">Task Rating & Feedback</div>
                                <div class="mw-feedback-readonly-stars">
                                    ${starsHtml}
                                    <span style="font-weight:700; color:#142D26; font-size:13px; margin-left:6px;">${currentRating} of 5 Stars</span>
                                </div>
                            </div>
                            <span class="mw-feedback-readonly-badge"><i class="fa-solid fa-check me-1"></i> Feedback Submitted</span>
                        </div>`;
                } else {
                    // Eligible user (Owner / Reviewer / CC / Admin) can rate and give feedback
                    ownerFeedbackHtml = `
                        <div class="mw-feedback-card" id="mwOwnerFeedbackBox">
                            <div class="mw-feedback-head">
                                <h4 class="mw-feedback-title">
                                    <i class="fa-solid fa-award" style="color:#087F5B;"></i>
                                    Rate & Feedback for ${tdEsc(t.assigned_to)}
                                </h4>
                                <div class="mw-rating-stars-wrap" id="mwStarRatingPicker">
                                    <button type="button" class="mw-star-btn" data-star="1" title="1 Star"><i class="fa-solid fa-star"></i></button>
                                    <button type="button" class="mw-star-btn" data-star="2" title="2 Stars"><i class="fa-solid fa-star"></i></button>
                                    <button type="button" class="mw-star-btn" data-star="3" title="3 Stars"><i class="fa-solid fa-star"></i></button>
                                    <button type="button" class="mw-star-btn" data-star="4" title="4 Stars"><i class="fa-solid fa-star"></i></button>
                                    <button type="button" class="mw-star-btn" data-star="5" title="5 Stars"><i class="fa-solid fa-star"></i></button>
                                </div>
                            </div>
                            <textarea id="mwFeedbackComment" class="mw-feedback-textarea" placeholder="Add a feedback note for ${tdEsc(t.assigned_to)} (optional)…"></textarea>
                            <div style="display:flex; justify-content:flex-end;">
                                <button type="button" class="mw-td-btn green" id="btnSubmitOwnerFeedback" style="padding:6px 14px; font-size:12px;">
                                    <i class="fa-solid fa-paper-plane me-1"></i> Submit Feedback
                                </button>
                            </div>
                        </div>`;
                }
            } else if (currentRating > 0) {
                // Assignee or collaborator viewing the rating
                let starsHtml = '';
                for (let s = 1; s <= 5; s++) {
                    starsHtml += `<i class="fa-${s <= currentRating ? 'solid' : 'regular'} fa-star"></i>`;
                }
                ownerFeedbackHtml = `
                    <div class="mw-feedback-readonly">
                        <div>
                            <div style="font-size:11.5px; font-weight:700; color:#65776F; text-transform:uppercase; margin-bottom:4px;">Task Rating & Feedback</div>
                            <div class="mw-feedback-readonly-stars">
                                ${starsHtml}
                                <span style="font-weight:700; color:#142D26; font-size:13px; margin-left:6px;">${currentRating} of 5 Stars</span>
                            </div>
                        </div>
                        <span class="mw-feedback-readonly-badge"><i class="fa-solid fa-star me-1"></i> Completed Task</span>
                    </div>`;
            }
        }

        tdBody.innerHTML = `
            <div class="mw-td-top">
                <span>${tdEsc(t.code)} · ${tdEsc(t.project)}</span>
                <button type="button" class="mw-td-close" id="mwTdClose" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <h2 class="mw-td-title">${tdEsc(t.title)}</h2>
            <div class="mw-td-pills">
                <span class="mw-td-pill status" id="mwTdStatusPill">${tdEsc(t.status_label)}</span>
                <span class="mw-td-pill">${tdEsc(t.priority)} priority</span>
                ${t.working_hour !== null && t.working_hour > 0 ? `<span class="mw-td-pill"><i class="fa-regular fa-clock me-1"></i>${formatWorkingHourLabel(t.working_hour)}</span>` : ''}
                ${t.overdue ? `<span class="mw-td-pill overdue">${tdEsc(t.overdue)}</span>` : ''}
            </div>
            <div class="mw-td-tabs">${tabsHtml}${remindBtnHtml}</div>
            <div data-td-pane="0">
                ${blocked}
                <div class="mw-td-grid">
                    <div><div class="mw-td-label">Owner</div><div class="mw-td-val">${tdAvatarHtml(t.owner, t.owner_user ? t.owner_user.photo : null)}${tdEsc(t.owner)}</div></div>
                    <div><div class="mw-td-label">Approver</div><div>${t.approver_user ? `<span class="mw-td-val">${tdAvatarHtml(t.approver_user.name, t.approver_user.photo)}${tdEsc(t.approver_user.name)}</span>` : '<span class="mw-td-empty">—</span>'}</div></div>
                    <div><div class="mw-td-label">Reviewer / SQA</div><div>${tdPeople(t.reviewers)}</div></div>
                    <div><div class="mw-td-label">Deadline</div><div class="mw-td-val ${t.overdue ? 'late' : ''}">${tdEsc(t.deadline || 'No deadline')}</div></div>
                    <div><div class="mw-td-label">Collaborators</div><div>${tdPeople(t.collaborators)}</div></div>
                    <div><div class="mw-td-label">Assigned to</div><div class="mw-td-val">${tdAvatarHtml(t.assigned_to, t.assigned_user ? t.assigned_user.photo : null)}${tdEsc(t.assigned_to)}</div></div>
                    <div><div class="mw-td-label">CC</div><div>${tdPeople(t.cc)}</div></div>
                </div>
                ${pendingExtHtml}
                ${t.expected_output && t.expected_output.trim() ? `<div class="mw-td-sec"><h4>Expected output</h4>${expectedOut}</div>` : ''}
                <div class="mw-td-sec">${checklistHtml}</div>
                <div class="mw-td-sec"><h4>Attachments</h4>${file}</div>
                <div class="mw-td-sec">
                    <h4>Latest activity</h4>
                    ${activitiesHtml}
                    ${commentBoxHtml}
                    ${ownerFeedbackHtml}
                </div>
                ${approvalNoteHtml}
            </div>
            <div data-td-pane="1" style="display:none;">
                <div class="mw-td-sec">
                    ${activitiesHtml}
                    ${commentBoxHtml}
                    ${ownerFeedbackHtml}
                </div>
            </div>
            <div data-td-pane="2" style="display:none;">
                <div class="mw-td-sec">
                    ${commentsOnlyHtml}
                    ${commentBoxHtml}
                </div>
            </div>`;
        tdNote.innerText = t.blocked ? 'Resolve the blocker before submitting for review.' : '';
        tdBody.querySelector('#mwTdClose').addEventListener('click', closeTaskDetail);
        bindRemindBtn();
        bindExtensionActions();
        tdBody.querySelectorAll('.mw-td-tab').forEach(b => b.addEventListener('click', () => {
            tdBody.querySelectorAll('.mw-td-tab').forEach(x => x.classList.toggle('active', x === b));
            tdBody.querySelectorAll('[data-td-pane]').forEach(p => p.style.display = p.dataset.tdPane === b.dataset.pane ? '' : 'none');
        }));

        // Reviewer controls vs Assignee complete controls for standard view
        const footActions = document.querySelector('.mw-td-foot-actions');
        if (footActions) {
            const extBtnDisabled = (!t.can_request_extension || t.is_completed) ? 'disabled' : '';
            const hasReviewers = (Array.isArray(t.reviewers) && t.reviewers.length > 0);
            const hasApprover = Boolean(t.approver_id);
            const isPending = (t.status === 'pending');
            
            let actionBtnHtml = '';
            if (t.is_completed) {
                actionBtnHtml = `<button type="button" class="mw-td-btn" disabled style="background:#EDF2EF;color:#087F5B;border-color:#EDF2EF;"><i class="fa-solid fa-check-double me-1"></i> Completed</button>`;
            } else if (t.approval_status === 'pending_approval') {
                actionBtnHtml = `<button type="button" class="mw-td-btn" disabled style="background:#F4EFFA;color:#7757AB;border-color:#F4EFFA;font-weight:700;"><i class="fa-solid fa-hourglass-half me-1"></i> Pending approval</button>`;
            } else if (t.approval_status === 'in_review' || t.status_class === 'in_review') {
                actionBtnHtml = `<button type="button" class="mw-td-btn" disabled style="background:#F4EFFA;color:#7757AB;border-color:#F4EFFA;font-weight:700;"><i class="fa-solid fa-hourglass-half me-1"></i> Submitted for review</button>`;
            } else if (isPending && t.can_check) {
                actionBtnHtml = `<button type="button" class="mw-td-btn primary" id="btnDrawerStartTask" style="background:#087F5B;color:#fff;border-color:#087F5B;"><i class="fa-solid fa-play me-1"></i> Start working</button>`;
            } else if (t.can_complete) {
                const btnLabel = hasReviewers ? 'Submit for review' : (hasApprover ? 'Submit for approval' : 'Complete Task');
                actionBtnHtml = `<button type="button" class="mw-td-btn primary" id="btnDrawerCompleteTask" style="background:#087F5B;color:#fff;border-color:#087F5B;"><i class="fa-solid fa-check me-1"></i> ${btnLabel}</button>`;
            } else {
                const disabledLabel = hasReviewers ? 'Awaiting Review' : (hasApprover ? 'Awaiting Approval' : 'Complete Task');
                actionBtnHtml = `<button type="button" class="mw-td-btn" disabled style="background:#EDF2EF;color:#8A9992;border-color:#EDF2EF;"><i class="fa-solid fa-check me-1"></i> ${disabledLabel}</button>`;
            }

            const extBtnHtml = !t.is_owner
                ? `<button type="button" class="mw-td-btn" id="btnDrawerRequestExtension" ${extBtnDisabled}>Request extension</button>`
                : '';

            footActions.innerHTML = `
                ${actionBtnHtml}
                ${extBtnHtml}
            `;

            const btnStart = document.getElementById('btnDrawerStartTask');
            if (btnStart) {
                btnStart.addEventListener('click', function() {
                    if (window._mwIsSendingComment) {
                        showMwToast('Please wait for your comment to finish posting.', 'info');
                        return;
                    }
                    btnStart.disabled = true;
                    btnStart.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Starting...';
                    fetch(`${baseUrl}/my-work/start-task/${t.id}`, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showMwToast(data.message || 'Task started!', 'success');
                            openTaskDetail(t.id);
                            fetchWorkspaceData();
                        } else {
                            showMwToast(data.message || 'Failed to start task.', 'error');
                            btnStart.disabled = false;
                            btnStart.innerHTML = '<i class="fa-solid fa-play me-1"></i> Start working';
                        }
                    })
                    .catch(err => {
                        console.error('Error starting task:', err);
                        showMwToast('Network error while starting task.', 'error');
                        btnStart.disabled = false;
                        btnStart.innerHTML = '<i class="fa-solid fa-play me-1"></i> Start working';
                    });
                });
            }
        }
        const btnDrawerCompleteTask = document.getElementById('btnDrawerCompleteTask');
        const revNoteWrap = document.getElementById('mwReviewNoteWrap');
        if (revNoteWrap) revNoteWrap.style.display = 'none';

        // Wire up checklist item click handlers (Figma custom checkbox)
        let isChecklistToggling = false;
        const bindChecklistToggleHandlers = () => {
            tdBody.querySelectorAll('.mw-cl-item').forEach(itemEl => {
                itemEl.addEventListener('click', function() {
                    if (!t.can_check || isChecklistToggling) return;
                    const itemIdx = parseInt(this.getAttribute('data-cl-idx'), 10);
                    const box = this.querySelector('.mw-cl-box');
                    const textSpan = this.querySelector('.mw-cl-item-text');
                    const willBeChecked = !box.classList.contains('checked');

                    isChecklistToggling = true;
                    this.style.opacity = '0.6';
                    this.style.pointerEvents = 'none';

                    // Optimistic UI toggle
                    box.classList.toggle('checked', willBeChecked);
                    box.classList.toggle('unchecked', !willBeChecked);
                    box.innerHTML = willBeChecked ? '<i class="fa-solid fa-check" style="font-size:9px;"></i>' : '';
                    if (textSpan) {
                        textSpan.classList.toggle('checked', willBeChecked);
                        textSpan.classList.toggle('unchecked', !willBeChecked);
                    }

                    // Update local task checklist model and progress counter immediately
                    if (Array.isArray(t.checklist) && t.checklist[itemIdx]) {
                        t.checklist[itemIdx].completed = willBeChecked;
                        const doneCount = t.checklist.filter(c => !!c.completed).length;
                        const totalCount = t.checklist.length;
                        const pct = Math.round((doneCount / totalCount) * 100);

                        const badgeEl = tdBody.querySelector('.mw-cl-counter-badge');
                        if (badgeEl) badgeEl.textContent = `${doneCount} of ${totalCount} complete`;

                        const barEl = tdBody.querySelector('.mw-cl-progress-fill');
                        if (barEl) barEl.style.width = `${pct}%`;
                    }

                    // Send AJAX toggle request
                    const fd = new FormData();
                    fd.append('index', itemIdx);
                    fd.append('completed', willBeChecked ? 1 : 0);

                    fetch(`${baseUrl}/my-work/toggle-checklist/${t.id}`, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            if (data.all_completed) {
                                const hasRev = (Array.isArray(t.reviewers) && t.reviewers.length > 0);
                                showMwToast(hasRev ? 'All acceptance completed. You can now submit for review.' : 'All acceptance completed. You can now complete the task.', 'success');
                                if (window.openTaskDetail && currentDetailTaskId) {
                                    window.openTaskDetail(currentDetailTaskId);
                                }
                            } else if (t.status_class === 'in_review') {
                                // Unchecking an item while in review refreshes drawer back to in_progress
                                if (window.openTaskDetail && currentDetailTaskId) {
                                    window.openTaskDetail(currentDetailTaskId);
                                }
                            }
                            // Refresh background workspace tables and count cards without destroying open drawer
                            if (typeof fetchWorkspaceData === 'function') {
                                fetchWorkspaceData();
                            }
                        } else {
                            showMwToast(data.message || 'Failed to update checklist item.', 'error');
                            // Rollback
                            box.classList.toggle('checked', !willBeChecked);
                            box.classList.toggle('unchecked', willBeChecked);
                            box.innerHTML = !willBeChecked ? '<i class="fa-solid fa-check" style="font-size:9px;"></i>' : '';
                            if (textSpan) {
                                textSpan.classList.toggle('checked', !willBeChecked);
                                textSpan.classList.toggle('unchecked', willBeChecked);
                            }
                        }
                    })
                    .catch(err => {
                        console.error('Error toggling checklist:', err);
                        showMwToast('Network error while updating checklist.', 'error');
                        box.classList.toggle('checked', !willBeChecked);
                        box.classList.toggle('unchecked', willBeChecked);
                        box.innerHTML = !willBeChecked ? '<i class="fa-solid fa-check" style="font-size:9px;"></i>' : '';
                        if (textSpan) {
                            textSpan.classList.toggle('checked', !willBeChecked);
                            textSpan.classList.toggle('unchecked', willBeChecked);
                        }
                    })
                    .finally(() => {
                        this.style.opacity = '1';
                        this.style.pointerEvents = 'auto';
                        isChecklistToggling = false;
                    });
                });
            });
        };
        bindChecklistToggleHandlers();

        // Wire up inline Enter-to-add acceptance checklist item
        const clAddInput = document.getElementById('mwClAddInput');
        if (clAddInput && t.can_add_checklist) {
            let isAddingChecklist = false;
            clAddInput.addEventListener('keydown', function(e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                const textVal = this.value.trim();
                if (!textVal || isAddingChecklist) return;

                isAddingChecklist = true;
                this.disabled = true;
                const fd = new FormData();
                fd.append('text', textVal);

                fetch(`${baseUrl}/my-work/add-checklist-item/${t.id}`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success' && Array.isArray(data.checklist)) {
                        t.checklist = data.checklist;
                        this.value = '';
                        const clWrap = document.getElementById('mwClListContainer');
                        if (clWrap) {
                            clWrap.innerHTML = buildChecklistInnerHtml(t.checklist, !!t.can_check);
                            bindChecklistToggleHandlers();
                        }
                        if (typeof fetchWorkspaceData === 'function') {
                            fetchWorkspaceData();
                        }
                    } else {
                        showMwToast(data.message || 'Failed to add checklist item.', 'error');
                    }
                })
                .catch(() => {
                    showMwToast('Network error adding checklist item.', 'error');
                })
                .finally(() => {
                    isAddingChecklist = false;
                    this.disabled = false;
                    this.focus();
                });
            });
        }
        // Wire up comment send, @mention autocomplete, and file attachment handlers
        const commentBoxes = tdBody.querySelectorAll('.mw-figma-comment-box');
        commentBoxes.forEach(commentBox => {
            const input = commentBox.querySelector('.mw-figma-comment-input');
            const btnAttach = commentBox.querySelector('#mwBtnAttachFile') || commentBox.querySelector('.mw-figma-icon-btn[title="Attach file"]');
            const btnPost = commentBox.querySelector('#mwBtnPostComment') || commentBox.querySelector('.mw-figma-icon-btn[title="Post comment"]');
            const fileInput = commentBox.querySelector('input[type="file"]');
            const filePreview = commentBox.parentElement.querySelector('.mw-comment-file-preview');
            const fileNameSpan = filePreview ? filePreview.querySelector('span.text-truncate') : null;
            const btnRemoveFile = filePreview ? filePreview.querySelector('.file-remove') : null;
            const mentionPopup = commentBox.querySelector('.mw-mention-popup');

            let selectedFile = null;
            let mentionedUserIds = new Set();
            let isSendingComment = false;
            const teammates = Array.isArray(t.teammates) ? t.teammates : [];

            // Attachment trigger
            if (btnAttach && fileInput) {
                btnAttach.addEventListener('click', () => fileInput.click());
                fileInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        selectedFile = this.files[0];
                        if (fileNameSpan && filePreview) {
                            fileNameSpan.textContent = selectedFile.name + ' (' + (Math.round(selectedFile.size / 1024)) + ' KB)';
                            filePreview.classList.add('show');
                        }
                    }
                });
            }

            // Remove selected file
            if (btnRemoveFile) {
                btnRemoveFile.addEventListener('click', function() {
                    selectedFile = null;
                    if (fileInput) fileInput.value = '';
                    if (filePreview) filePreview.classList.remove('show');
                });
            }

            // @mention Autocomplete Logic
            let mentionQuery = '';
            let mentionStartIndex = -1;

            const hideMentionPopup = () => {
                if (mentionPopup) {
                    mentionPopup.classList.remove('show');
                    mentionPopup.innerHTML = '';
                }
                mentionStartIndex = -1;
            };

            const renderMentionList = (filterText) => {
                if (!mentionPopup) return;
                const q = filterText.toLowerCase();
                const matched = teammates.filter(u => u.name.toLowerCase().includes(q));

                if (matched.length === 0) {
                    hideMentionPopup();
                    return;
                }

                mentionPopup.innerHTML = matched.map((u, idx) => {
                    const avatar = u.photo
                        ? `<img src="${tdEsc(u.photo)}" class="mw-mention-avatar" alt="${tdEsc(u.name)}">`
                        : `<span class="mw-mention-avatar">${tdEsc(tdInitials(u.name))}</span>`;
                    return `
                        <div class="mw-mention-item${idx === 0 ? ' selected' : ''}" data-uid="${u.id}" data-name="${tdEsc(u.name)}">
                            ${avatar}
                            <span class="mw-mention-name">${tdEsc(u.name)}</span>
                            <span class="mw-mention-role">${tdEsc(u.designation)}</span>
                        </div>`;
                }).join('');

                mentionPopup.classList.add('show');

                mentionPopup.querySelectorAll('.mw-mention-item').forEach(item => {
                    item.addEventListener('click', function() {
                        const uid = parseInt(this.getAttribute('data-uid'), 10);
                        const uname = this.getAttribute('data-name');
                        insertMention(uname, uid);
                    });
                });
            };

            const insertMention = (name, uid) => {
                if (mentionStartIndex < 0 || !input) return;
                const text = input.value;
                const before = text.slice(0, mentionStartIndex);
                const cursor = input.selectionStart || text.length;
                const after = text.slice(cursor);
                input.value = before + '@' + name + ' ' + after;
                mentionedUserIds.add(uid);
                hideMentionPopup();
                input.focus();
            };

            if (input) {
                input.addEventListener('input', function() {
                    const val = this.value;
                    const cursorPos = this.selectionStart || 0;
                    const textBeforeCursor = val.slice(0, cursorPos);
                    const lastAt = textBeforeCursor.lastIndexOf('@');

                    if (lastAt !== -1 && (lastAt === 0 || /\s/.test(textBeforeCursor[lastAt - 1]))) {
                        mentionStartIndex = lastAt;
                        const query = textBeforeCursor.slice(lastAt + 1);
                        if (query.length <= 40) {
                            renderMentionList(query);
                            return;
                        }
                    }
                    hideMentionPopup();
                });
            }

            document.addEventListener('click', function(e) {
                if (commentBox && !commentBox.contains(e.target)) {
                    hideMentionPopup();
                }
            });

            // Comment submission via Enter key or Send button
            window._mwIsSendingComment = false;
            const doSendComment = () => {
                if (isSendingComment || window._mwIsSendingComment || !input) return;
                const commentText = input.value.trim();
                if (!commentText && !selectedFile) return;

                isSendingComment = true;
                window._mwIsSendingComment = true;
                input.disabled = true;
                if (btnPost) btnPost.disabled = true;

                const fd = new FormData();
                fd.append('comment', commentText);
                if (selectedFile) {
                    fd.append('attachment', selectedFile);
                }
                if (mentionedUserIds.size > 0) {
                    fd.append('mentioned_ids', Array.from(mentionedUserIds).join(','));
                }

                // Preserve active tab before refreshing drawer
                const activeTabEl = tdBody.querySelector('.mw-td-tab.active');
                const activePaneIdx = activeTabEl ? activeTabEl.getAttribute('data-pane') : null;

                fetch(`${baseUrl}/my-work/add-comment/${t.id}`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        showMwToast('Comment posted.', 'success');
                        input.value = '';
                        selectedFile = null;
                        mentionedUserIds.clear();
                        if (fileInput) fileInput.value = '';
                        if (filePreview) filePreview.classList.remove('show');
                        if (window.openTaskDetail && currentDetailTaskId) {
                            window.openTaskDetail(currentDetailTaskId, activePaneIdx);
                        }
                    } else {
                        showMwToast(data.message || 'Failed to post comment.', 'error');
                    }
                })
                .catch(err => {
                    console.error('Error posting comment:', err);
                    showMwToast('Network error while posting comment.', 'error');
                })
                .finally(() => {
                    isSendingComment = false;
                    window._mwIsSendingComment = false;
                    if (input) {
                        input.disabled = false;
                        input.focus();
                    }
                    if (btnPost) btnPost.disabled = false;
                });
            };

            if (input) {
                input.addEventListener('keydown', e => {
                    const isPopupOpen = mentionPopup && mentionPopup.classList.contains('show');
                    if (isPopupOpen && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                        const items = Array.from(mentionPopup.querySelectorAll('.mw-mention-item'));
                        if (items.length > 0) {
                            e.preventDefault();
                            let curIdx = items.findIndex(el => el.classList.contains('selected'));
                            if (curIdx >= 0) items[curIdx].classList.remove('selected');
                            curIdx = e.key === 'ArrowDown'
                                ? (curIdx + 1) % items.length
                                : (curIdx <= 0 ? items.length - 1 : curIdx - 1);
                            items[curIdx].classList.add('selected');
                            items[curIdx].scrollIntoView({ block: 'nearest' });
                            return;
                        }
                    }
                    if (e.key === 'Enter') {
                        if (isPopupOpen) {
                            const activeItem = mentionPopup.querySelector('.mw-mention-item.selected') || mentionPopup.querySelector('.mw-mention-item');
                            if (activeItem) {
                                e.preventDefault();
                                activeItem.click();
                                return;
                            }
                        }
                        e.preventDefault();
                        doSendComment();
                    } else if (e.key === 'Escape') {
                        hideMentionPopup();
                    }
                });
            }

            if (btnPost) {
                btnPost.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    doSendComment();
                });
            }
        });

        const btnCompleteDynamic = document.getElementById('btnDrawerCompleteTask');
        if (btnCompleteDynamic && !t.is_completed && t.can_complete) {
            btnCompleteDynamic.addEventListener('click', function() {
                if (window._mwIsSendingComment) {
                    showMwToast('Please wait for your comment to finish posting.', 'info');
                    return;
                }

                // Check if all checklist items are ticked
                if (Array.isArray(t.checklist) && t.checklist.length > 0) {
                    const incompleteCount = t.checklist.filter(c => !c.completed).length;
                    if (incompleteCount > 0) {
                        showMwToast(`Please complete all acceptance (${incompleteCount} remaining) before completing the task.`, 'error');
                        return;
                    }
                }

                btnCompleteDynamic.disabled = true;
                btnCompleteDynamic.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Processing...';
                fetch(`${baseUrl}/my-work/complete-task/${t.id}?ajax=1`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        showMwToast(data.message || 'Task updated successfully.', 'success');
                        openTaskDetail(t.id);
                        fetchWorkspaceData();
                    } else {
                        showMwToast(data.message || 'Failed to complete task.', 'error');
                        btnCompleteDynamic.disabled = false;
                        const hasReviewers = (Array.isArray(t.reviewers) && t.reviewers.length > 0);
                        btnCompleteDynamic.innerHTML = hasReviewers ? '<i class="fa-solid fa-check me-1"></i> Submit for review' : '<i class="fa-solid fa-check me-1"></i> Complete Task';
                    }
                })
                .catch(err => {
                    console.error('Error completing task:', err);
                    showMwToast('An error occurred while updating task.', 'error');
                    btnCompleteDynamic.disabled = false;
                    const hasReviewers = (Array.isArray(t.reviewers) && t.reviewers.length > 0);
                    btnCompleteDynamic.innerHTML = hasReviewers ? '<i class="fa-solid fa-check me-1"></i> Submit for review' : '<i class="fa-solid fa-check me-1"></i> Complete Task';
                });
            });
        }

        // Wire up Request Extension button
        const btnDrawerReqExt = document.getElementById('btnDrawerRequestExtension');
        if (btnDrawerReqExt) {
            btnDrawerReqExt.addEventListener('click', () => {
                if (t.is_completed || !t.can_request_extension) return;
                openExtensionModal(t);
            });
        }

        // Wire up Feedback & Star Rating submission (Owner / Reviewer / CC / Admin)
        const feedbackBox = tdBody.querySelector('#mwOwnerFeedbackBox');
        if (feedbackBox && t.is_completed && t.can_give_feedback) {
            const starWrap = feedbackBox.querySelector('#mwStarRatingPicker');
            const commentInput = feedbackBox.querySelector('#mwFeedbackComment');
            const btnSubmitFeedback = feedbackBox.querySelector('#btnSubmitOwnerFeedback');
            let selectedRating = 0;

            if (starWrap) {
                const starBtns = starWrap.querySelectorAll('.mw-star-btn');
                starBtns.forEach(btn => {
                    const starVal = parseInt(btn.getAttribute('data-star'), 10);
                    btn.addEventListener('mouseenter', () => {
                        starBtns.forEach(b => {
                            const val = parseInt(b.getAttribute('data-star'), 10);
                            b.classList.toggle('hovered', val <= starVal);
                        });
                    });
                    btn.addEventListener('mouseleave', () => {
                        starBtns.forEach(b => b.classList.remove('hovered'));
                    });
                    btn.addEventListener('click', () => {
                        selectedRating = starVal;
                        starBtns.forEach(b => {
                            const val = parseInt(b.getAttribute('data-star'), 10);
                            b.classList.toggle('active', val <= selectedRating);
                        });
                    });
                });
            }

            if (btnSubmitFeedback) {
                btnSubmitFeedback.addEventListener('click', function() {
                    if (selectedRating < 1 || selectedRating > 5) {
                        showMwToast('Please select a star rating (1 to 5).', 'error');
                        return;
                    }
                    const feedbackVal = commentInput ? commentInput.value.trim() : '';

                    btnSubmitFeedback.disabled = true;
                    btnSubmitFeedback.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Submitting...';

                    const fd = new FormData();
                    fd.append('rating', selectedRating);
                    if (feedbackVal) fd.append('feedback', feedbackVal);

                    fetch(`${baseUrl}/my-work/submit-feedback/${t.id}`, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showMwToast('Feedback submitted successfully!', 'success');
                            openTaskDetail(t.id, 0);
                            fetchWorkspaceData();
                        } else {
                            showMwToast(data.message || 'Failed to submit feedback.', 'error');
                            btnSubmitFeedback.disabled = false;
                            btnSubmitFeedback.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Submit Feedback';
                        }
                    })
                    .catch(err => {
                        console.error('Feedback submission error:', err);
                        showMwToast('Network error while submitting feedback.', 'error');
                        btnSubmitFeedback.disabled = false;
                        btnSubmitFeedback.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Submit Feedback';
                    });
                });
            }
        }
    }

    // Reviewer Action Handlers
    const btnRevApprove = document.getElementById('btnReviewerApprove');
    const btnRevChanges = document.getElementById('btnReviewerRequestChanges');
    const revNoteWrap = document.getElementById('mwReviewNoteWrap');
    const revNoteText = document.getElementById('mwReviewNoteText');
    const btnCancelReviewNote = document.getElementById('btnCancelReviewNote');
    const btnSubmitReviewNote = document.getElementById('btnSubmitReviewNote');

    if (btnRevChanges) {
        btnRevChanges.addEventListener('click', function() {
            if (revNoteWrap) {
                revNoteWrap.style.display = 'block';
                if (revNoteText) {
                    revNoteText.focus();
                }
            }
        });
    }

    if (btnCancelReviewNote) {
        btnCancelReviewNote.addEventListener('click', function() {
            if (revNoteWrap) revNoteWrap.style.display = 'none';
            if (revNoteText) revNoteText.value = '';
        });
    }

    if (btnSubmitReviewNote) {
        btnSubmitReviewNote.addEventListener('click', function() {
            if (!currentDetailTaskId) return;
            const note = revNoteText ? revNoteText.value.trim() : '';
            if (!note) {
                alert('Please enter a note explaining what needs improvement.');
                if (revNoteText) revNoteText.focus();
                return;
            }

            btnSubmitReviewNote.disabled = true;
            btnSubmitReviewNote.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Sending...';

            const formData = new FormData();
            formData.append('review_action', 'request_changes');
            formData.append('review_note', note);

            fetch(`${baseUrl}/my-work/reviewer-action/${currentDetailTaskId}`, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showMwToast(data.message || 'Review note sent successfully.', 'success');
                    if (revNoteWrap) revNoteWrap.style.display = 'none';
                    if (revNoteText) revNoteText.value = '';
                    openTaskDetail(currentDetailTaskId);
                    fetchWorkspaceData();
                } else {
                    showMwToast(data.message || 'Failed to submit review note.', 'error');
                }
            })
            .catch(err => {
                console.error('Review note error:', err);
                showMwToast('An error occurred while submitting the review note.', 'error');
            })
            .finally(() => {
                btnSubmitReviewNote.disabled = false;
                btnSubmitReviewNote.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Send Note';
            });
        });
    }

    if (btnRevApprove) {
        btnRevApprove.addEventListener('click', function() {
            if (!currentDetailTaskId) return;
            if (!confirm('Are you sure everything is verified and you want to approve this task as Done?')) {
                return;
            }

            btnRevApprove.disabled = true;
            btnRevApprove.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Approving...';

            const formData = new FormData();
            formData.append('review_action', 'approve');

            fetch(`${baseUrl}/my-work/reviewer-action/${currentDetailTaskId}`, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showMwToast(data.message || 'Task approved as completed.', 'success');
                    openTaskDetail(currentDetailTaskId);
                    fetchWorkspaceData();
                } else {
                    showMwToast(data.message || 'Failed to approve task.', 'error');
                }
            })
            .catch(err => {
                console.error('Approve task error:', err);
                showMwToast('An error occurred while approving the task.', 'error');
            })
            .finally(() => {
                btnRevApprove.disabled = false;
                btnRevApprove.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Approve & Done';
            });
        });
    }

    if (btnDrawerCompleteTask) {
        btnDrawerCompleteTask.addEventListener('click', function() {
            if (!currentDetailTaskId) return;
            btnDrawerCompleteTask.disabled = true;
            btnDrawerCompleteTask.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Updating...';

            fetch(`${baseUrl}/my-work/complete-task/${currentDetailTaskId}?ajax=1`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showMwToast(data.message || 'Task marked as completed successfully.', 'success');
                    openTaskDetail(currentDetailTaskId);
                    fetchWorkspaceData();
                } else {
                    showMwToast(data.message || 'Failed to complete task.', 'error');
                    btnDrawerCompleteTask.disabled = false;
                    btnDrawerCompleteTask.innerHTML = '<i class="fa-solid fa-check me-1"></i> Complete Task';
                }
            })
            .catch(err => {
                console.error('Error completing task:', err);
                showMwToast('An error occurred while updating the task status.', 'error');
                btnDrawerCompleteTask.disabled = false;
                btnDrawerCompleteTask.innerHTML = '<i class="fa-solid fa-check me-1"></i> Complete Task';
            });
        });
    }
    // Extension Modal Logic
    const extModal = document.getElementById('mwExtensionModal');
    const extBackdrop = document.getElementById('mwExtensionModalBackdrop');
    const extNewDeadlineInput = document.getElementById('mwExtNewDeadline');
    const extNewDeadlineTimeInput = document.getElementById('mwExtNewDeadlineTime');
    const extReasonInput = document.getElementById('mwExtReason');
    const btnCancelExt = document.getElementById('btnCancelExtension');
    const btnSubmitExt = document.getElementById('btnSubmitExtension');
    let extTaskId = null;

    function openExtensionModal(task) {
        if (!extModal || !extBackdrop) return;
        extTaskId = task.id;

        // Display current deadline clearly
        const curDlSpan = document.getElementById('mwExtCurrentDeadline');
        if (curDlSpan) {
            curDlSpan.textContent = task.deadline || 'No deadline';
        }

        if (extNewDeadlineInput) {
            const pad = n => String(n).padStart(2, '0');
            const toYmd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

            const today = new Date();
            today.setHours(0, 0, 0, 0);

            let parsedDl = null;
            if (task.raw_deadline) {
                const m = String(task.raw_deadline).match(/^(\d{4})-(\d{2})-(\d{2})/);
                if (m) {
                    parsedDl = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
                }
            }

            // Allow same day (so user can extend to a later time on the same day) or future dates
            let minDate = new Date(today.getTime());
            if (parsedDl && parsedDl > minDate) {
                minDate = new Date(parsedDl.getTime());
            }

            // Default to current deadline + 2 days (or today + 2 days), clamped to >= minDate
            const defaultDate = new Date((parsedDl || today).getTime());
            defaultDate.setDate(defaultDate.getDate() + 2);
            if (defaultDate < minDate) {
                defaultDate.setTime(minDate.getTime());
            }

            extNewDeadlineInput.min = toYmd(minDate);
            extNewDeadlineInput.value = toYmd(defaultDate);
        }
        if (extNewDeadlineTimeInput) {
            extNewDeadlineTimeInput.value = '18:00';
        }
        if (extReasonInput) extReasonInput.value = '';
        extModal.classList.add('show');
        extBackdrop.classList.add('show');
    }

    function closeExtensionModal() {
        if (extModal) extModal.classList.remove('show');
        if (extBackdrop) extBackdrop.classList.remove('show');
        extTaskId = null;
    }

    if (btnCancelExt) btnCancelExt.addEventListener('click', closeExtensionModal);
    if (extBackdrop) extBackdrop.addEventListener('click', closeExtensionModal);

    // Submit for Approval (Optional Approval Note) Modal Logic
    const approvalNoteModal = document.getElementById('mwApprovalNoteModal');
    const approvalNoteBackdrop = document.getElementById('mwApprovalNoteModalBackdrop');
    const approvalNoteInput = document.getElementById('mwApprovalNoteInput');
    const btnCancelApprovalNoteModal = document.getElementById('btnCancelApprovalNoteModal');
    const btnSubmitApprovalNoteModal = document.getElementById('btnSubmitApprovalNoteModal');
    let approvalNoteTaskId = null;

    function openApprovalNoteModal(taskId, prefillNote = '') {
        if (!approvalNoteModal || !approvalNoteBackdrop) return;
        approvalNoteTaskId = taskId;
        if (approvalNoteInput) {
            approvalNoteInput.value = prefillNote || '';
        }
        approvalNoteModal.classList.add('show');
        approvalNoteBackdrop.classList.add('show');
        if (approvalNoteInput) {
            setTimeout(() => approvalNoteInput.focus(), 60);
        }
    }

    function closeApprovalNoteModal() {
        if (approvalNoteModal) approvalNoteModal.classList.remove('show');
        if (approvalNoteBackdrop) approvalNoteBackdrop.classList.remove('show');
        approvalNoteTaskId = null;
    }

    if (btnCancelApprovalNoteModal) btnCancelApprovalNoteModal.addEventListener('click', closeApprovalNoteModal);
    if (approvalNoteBackdrop) approvalNoteBackdrop.addEventListener('click', closeApprovalNoteModal);

    if (btnSubmitApprovalNoteModal) {
        btnSubmitApprovalNoteModal.addEventListener('click', function() {
            if (!approvalNoteTaskId) return;
            const taskId = approvalNoteTaskId;
            const note = approvalNoteInput ? approvalNoteInput.value.trim() : '';

            this.disabled = true;
            this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Submitting...';

            const fd = new FormData();
            fd.append('review_action', 'submit_for_approval');
            if (note) fd.append('review_note', note);

            fetch(`${baseUrl}/my-work/reviewer-action/${taskId}`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    showMwToast(data.message || 'Submitted to Approver for approval.', 'success');
                    closeApprovalNoteModal();
                    closeTaskDetail();
                    fetchWorkspaceData();
                } else {
                    showMwToast(data.message || 'Failed to submit for approval.', 'error');
                }
            })
            .catch(() => showMwToast('Network error occurred.', 'error'))
            .finally(() => {
                this.disabled = false;
                this.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Submit';
            });
        });
    }

    if (btnSubmitExt) {
        btnSubmitExt.addEventListener('click', function() {
            if (!extTaskId) return;
            const newDeadline = extNewDeadlineInput ? extNewDeadlineInput.value.trim() : '';
            const newDeadlineTime = extNewDeadlineTimeInput ? extNewDeadlineTimeInput.value.trim() : '18:00';
            const reason = extReasonInput ? extReasonInput.value.trim() : '';

            if (!newDeadline) {
                showMwToast('Please select a proposed new deadline date.', 'error');
                if (extNewDeadlineInput) extNewDeadlineInput.focus();
                return;
            }
            if (!newDeadlineTime) {
                showMwToast('Please select a proposed new deadline time.', 'error');
                if (extNewDeadlineTimeInput) extNewDeadlineTimeInput.focus();
                return;
            }
            if (!reason) {
                showMwToast('Please provide a reason for the extension request.', 'error');
                if (extReasonInput) extReasonInput.focus();
                return;
            }

            btnSubmitExt.disabled = true;
            btnSubmitExt.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Submitting...';

            const fd = new FormData();
            fd.append('new_deadline', newDeadline);
            fd.append('new_deadline_time', newDeadlineTime);
            fd.append('reason', reason);

            fetch(`${baseUrl}/my-work/request-extension/${extTaskId}`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    showMwToast(data.message || 'Extension request submitted.', 'success');
                    closeExtensionModal();
                    if (window.openTaskDetail && currentDetailTaskId) {
                        window.openTaskDetail(currentDetailTaskId);
                    }
                    fetchWorkspaceData();
                } else {
                    showMwToast(data.message || 'Failed to submit extension request.', 'error');
                }
            })
            .catch(err => {
                console.error('Error requesting extension:', err);
                showMwToast('Network error while requesting extension.', 'error');
            })
            .finally(() => {
                btnSubmitExt.disabled = false;
                btnSubmitExt.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Submit Request';
            });
        });
    }

    window.filterReviewSubmissionTasks = function() {
        currentMetric = 'review_submission';
        // Clear conflicting dropdown filters so review submission filter operates cleanly
        currentStatus = '';
        currentPriority = '';
        const priorityText = document.getElementById('priorityText');
        if (priorityText) priorityText.innerText = 'Priority';
        const statusText = document.getElementById('statusText');
        if (statusText) statusText.innerText = 'Status';
        const filterBtnText = document.getElementById('filterBtnText');
        if (filterBtnText) filterBtnText.innerText = 'Filters';

        document.querySelectorAll('.mw-stat-card').forEach(el => el.classList.remove('active-metric'));
        fetchWorkspaceData();

        // Highlight/scroll to table
        const tableWrap = document.querySelector('.mw-table-wrap');
        if (tableWrap) {
            tableWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    window.openTaskDetail = function(taskId, activePaneIndex = null) {
        if (!tdEl) return;
        if (activePaneIndex === null) {
            tdBody.innerHTML = '<div class="mw-td-empty" style="padding:24px 0;">Loading…</div>';
        }
        tdEl.classList.add('show');
        tdBackdrop.classList.add('show');
        tdEl.setAttribute('aria-hidden', 'false');
        fetch(`${baseUrl}/my-work/task-detail/${taskId}`, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    renderTaskDetail(d.task);
                    if (activePaneIndex !== null) {
                        const targetTab = tdBody.querySelector(`.mw-td-tab[data-pane="${activePaneIndex}"]`);
                        if (targetTab) {
                            tdBody.querySelectorAll('.mw-td-tab').forEach(x => x.classList.toggle('active', x === targetTab));
                            tdBody.querySelectorAll('[data-td-pane]').forEach(p => p.style.display = p.dataset.tdPane === String(activePaneIndex) ? '' : 'none');
                        }
                    }
                } else {
                    tdBody.innerHTML = `<div class="mw-td-empty" style="padding:24px 0;">${tdEsc(d.message || 'Could not load task.')}</div>`;
                }
            })
            .catch(() => { tdBody.innerHTML = '<div class="mw-td-empty" style="padding:24px 0;">Could not load task.</div>'; });
    };

    if (tbody) {
        tbody.addEventListener('click', function (e) {
            if (e.target.closest('.mw-actions-group')) return;
            const row = e.target.closest('tr[data-task-id]');
            if (!row) return;
            e.preventDefault();
            openTaskDetail(row.getAttribute('data-task-id'));
        });
        tbody.style.cursor = 'pointer';
    }
    if (tdBackdrop) tdBackdrop.addEventListener('click', closeTaskDetail);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeTaskDetail(); });

    // View All Tasks toggle logic
    const btnViewAll = document.getElementById('btnMyWorkViewAll');
    if (btnViewAll) {
        btnViewAll.addEventListener('click', function(e) {
            e.preventDefault();
            currentViewAll = !currentViewAll;
            this.innerText = currentViewAll ? 'View less' : 'View all';
            fetchWorkspaceData();
        });
    }
    // Dynamic Notice Box Text
    // Single-select dropdown helper: { value, name } of the ticked user
    const mwPicked = id => {
        const i = document.querySelector('#' + id + ' input:checked');
        return { value: i ? i.value : '', name: i ? i.dataset.name : '' };
    };
    const taskOwnerSelect = document.getElementById('taskAssignedToSelect');
    const taskReviewerSelect = document.getElementById('taskReviewerSelect');
    const noticeOwnerText = document.getElementById('noticeOwnerText');
    const noticeReviewerText = document.getElementById('noticeReviewerText');

    function updateNoticeBox() {
        if (taskOwnerSelect && noticeOwnerText) {
            const o = mwPicked('taskAssignedToSelect');
            const firstName = (o.name || 'Owner').trim().split(' ')[0];
            noticeOwnerText.innerText = `${firstName} will receive the assignment.`;
        }
        if (taskReviewerSelect && noticeReviewerText) {
            const r = mwPicked('taskReviewerSelect');
            if (r.value) {
                const firstNameR = r.name.trim().split(' ')[0];
                noticeReviewerText.innerText = `${firstNameR} will be notified when the task is submitted for review.`;
                noticeReviewerText.style.display = 'block';
            } else {
                noticeReviewerText.style.display = 'none';
            }
        }
    }

    const defaultCreatorApproverId = <?= json_encode($userDeptHeadMap[(int)$userId] ?? null) ?>;
    const isCurrentUserDeptHead = <?= !empty($isCurrentUserDeptHead) ? 'true' : 'false' ?>;

    function resetDefaultCreatorApprover() {
        const boxApprover = document.getElementById('taskApproverSelect');
        if (!boxApprover) return;
        boxApprover.querySelectorAll('input[type=radio]').forEach(r => {
            r.checked = (defaultCreatorApproverId !== null && parseInt(r.value, 10) === parseInt(defaultCreatorApproverId, 10));
        });
        if (boxApprover._refresh) boxApprover._refresh();
    }

    if (taskOwnerSelect) taskOwnerSelect.addEventListener('change', updateNoticeBox);
    if (taskReviewerSelect) taskReviewerSelect.addEventListener('change', updateNoticeBox);
    updateNoticeBox();

    // Show Repeat options only when "Is Recurring" is ticked + Custom 7-day selector
    const chkIsRecurring = document.getElementById('chkIsRecurring');
    const rowRecurrenceEnd = document.getElementById('rowRecurrenceEnd');
    const selRecType = document.getElementById('taskRecurrenceType');
    const customDatesWrap = document.getElementById('customRecurringDatesWrap');
    const btnClearCustomDates = document.getElementById('btnClearCustomDates');

    window.setCustomRecurringDates = function (datesArr) {
        const picked = new Set(Array.isArray(datesArr) ? datesArr.map(d => String(d).trim().toLowerCase()) : []);
        document.querySelectorAll('#customRecurringDaysGroup .mw-custom-day-chk').forEach(chk => {
            chk.checked = picked.has(chk.value);
        });
        if (customDatesWrap) {
            customDatesWrap.style.display = (chkIsRecurring && chkIsRecurring.checked && selRecType && selRecType.value === 'custom') ? 'block' : 'none';
        }
    };

    if (btnClearCustomDates) {
        btnClearCustomDates.addEventListener('click', () => {
            document.querySelectorAll('#customRecurringDaysGroup .mw-custom-day-chk').forEach(chk => {
                chk.checked = false;
            });
        });
    }

    if (selRecType) {
        selRecType.addEventListener('change', () => {
            const isCust = (selRecType.value === 'custom');
            if (customDatesWrap) customDatesWrap.style.display = isCust ? 'block' : 'none';
        });
    }

    window.syncDeadlineRequirement = function (isRecurring) {
        const dlInput = document.getElementById('drawerDeadline');
        const dlTimeInput = document.getElementById('drawerDeadlineTime');
        const dlReq = document.getElementById('drawerDeadlineReq');
        if (dlInput) dlInput.required = !isRecurring;
        if (dlTimeInput) dlTimeInput.required = !isRecurring;
        if (dlReq) dlReq.style.display = isRecurring ? 'none' : '';
    };

    if (chkIsRecurring && rowRecurrenceEnd) {
        chkIsRecurring.addEventListener('change', () => {
            rowRecurrenceEnd.style.display = chkIsRecurring.checked ? 'block' : 'none';
            if (selRecType) selRecType.required = chkIsRecurring.checked;
            window.syncDeadlineRequirement(chkIsRecurring.checked);
            const isCust = (chkIsRecurring.checked && selRecType && selRecType.value === 'custom');
            if (customDatesWrap) customDatesWrap.style.display = isCust ? 'block' : 'none';
        });
    }

    // Multi-select dropdowns (CC, Collaborators)
    document.querySelectorAll('.mw-multi').forEach(box => {
        const txt = box.querySelector('.mw-multi-text');
        const checks = box.querySelectorAll('input[type=checkbox], input[type=radio]');
        const refresh = () => {
            const names = [...checks].filter(i => i.checked).map(i => i.dataset.name);
            txt.innerText = names.length === 0 ? box.dataset.placeholder : (names.length <= 2 ? names.join(', ') : names.length + ' selected');
        };
        box._refresh = refresh;
        box.querySelector('.mw-multi-btn').addEventListener('click', () => {
            const wasOpen = box.classList.contains('open');
            document.querySelectorAll('.mw-multi.open').forEach(b => b.classList.remove('open'));
            if (!wasOpen) box.classList.add('open');
        });
        checks.forEach(i => i.addEventListener('change', () => {
            if (box.dataset.single === '1' && i.checked) {
                checks.forEach(o => { if (o !== i) o.checked = false; });
                box.classList.remove('open');
            }
            refresh();
            box.dispatchEvent(new Event('change', { bubbles: true }));
        }));
        // Optional single-select (e.g. Reviewer): clicking the ticked radio again clears it
        checks.forEach(i => i.addEventListener('click', () => {
            if (i.type !== 'radio' || box.dataset.clearable !== '1') return;
            if (i.dataset.was === '1') {
                i.checked = false;
                i.dataset.was = '0';
                box.classList.remove('open');
                refresh();
                box.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                checks.forEach(o => o.dataset.was = '0');
                i.dataset.was = '1';
            }
        }));
        refresh();
        box.querySelector('.mw-multi-search').addEventListener('input', function () {
            const q = this.value.toLowerCase();
            box.querySelectorAll('.mw-multi-item').forEach(l => l.style.display = l.innerText.toLowerCase().includes(q) ? '' : 'none');
        });
    });
    // Capture phase: still fires when the drawer stops click propagation
    document.addEventListener('click', e => {
        document.querySelectorAll('.mw-multi.open').forEach(b => { if (!b.contains(e.target)) b.classList.remove('open'); });
    }, true);

    // Acceptance checklist: add / remove extra rows (+ press Enter to add new row)
    const expectedList = document.getElementById('expectedOutputList');
    const btnAddExpected = document.getElementById('btnAddExpectedOutput');
    if (expectedList && btnAddExpected) {
        const addChecklistRow = () => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-start gap-2 mb-2 mw-expected-row';
            row.innerHTML = '<textarea name="description[]" class="mw-form-textarea" rows="1" placeholder="Another checklist item"></textarea>' +
                '<button type="button" class="mw-btn-create" title="Remove" style="white-space:nowrap;background:#C92A2A;"><i class="fa-solid fa-xmark"></i></button>';
            row.querySelector('button').addEventListener('click', () => row.remove());
            expectedList.appendChild(row);
            row.querySelector('textarea').focus();
        };
        btnAddExpected.addEventListener('click', addChecklistRow);
        expectedList.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey && e.target && e.target.matches('textarea[name="description[]"]')) {
                e.preventDefault();
                if (e.target.value.trim() !== '') {
                    addChecklistRow();
                }
            }
        });
    }

    // Toast notification helper
    function showMwToast(message, type = 'success') {
        let wrap = document.getElementById('mwToastWrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'mwToastWrap';
            wrap.className = 'mw-toast-wrap';
            document.body.appendChild(wrap);
        }
        const el = document.createElement('div');
        const isErr = type === 'error';
        el.className = 'mw-toast' + (isErr ? ' error' : '');
        const icon = isErr ? 'fa-circle-exclamation' : 'fa-circle-check';
        el.innerHTML = `<i class="fa-solid ${icon} mw-toast-icon"></i><span></span><button type="button" class="mw-toast-close" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>`;
        el.querySelector('span').textContent = message;
        el.querySelector('.mw-toast-close').addEventListener('click', () => el.remove());
        wrap.appendChild(el);
        setTimeout(() => { if (el.parentNode) el.remove(); }, 4500);
    }

    // AJAX Form Submit
    if (formCreateTask) {
        formCreateTask.addEventListener('submit', function(e) {
            e.preventDefault();
            if (chkIsRecurring && chkIsRecurring.checked && selRecType && selRecType.value === 'custom') {
                const pickedDays = document.querySelectorAll('#customRecurringDaysGroup .mw-custom-day-chk:checked').length;
                if (pickedDays === 0) {
                    showMwToast('Please select at least one day for the custom recurring schedule.', 'error');
                    return;
                }
            }
            const colAssignedToEl = document.getElementById('colAssignedTo');
            const isAssigneeVisible = !!(colAssignedToEl && colAssignedToEl.style.display !== 'none');
            const pickedOwnerVal = mwPicked('taskAssignedToSelect').value;
            if (isAssigneeVisible && !pickedOwnerVal) {
                showMwToast('Please select an Assignee.', 'error');
                return;
            }
            const ownerVal = pickedOwnerVal || '<?= (int)$userId ?>';
            const approverVal = mwPicked('taskApproverSelect').value;
            if (!approverVal && !isCurrentUserDeptHead) {
                showMwToast('Approver is required. Only Department Heads can leave Approver blank.', 'error');
                return;
            }
            const reviewerVal = mwPicked('taskReviewerSelect').value;
            if (reviewerVal && ownerVal && reviewerVal === ownerVal &&
                !confirm('Assignee and Reviewer are the same person. Continue?')) {
                return;
            }
            const editTaskId = document.getElementById('drawerEditTaskId')?.value;
            const isEditing = !!(editTaskId && editTaskId.trim() !== '');

            if (btnSubmitDrawer) {
                btnSubmitDrawer.disabled = true;
                btnSubmitDrawer.innerHTML = isEditing
                    ? '<i class="fa-solid fa-spinner fa-spin me-1"></i> Updating...'
                    : '<i class="fa-solid fa-spinner fa-spin me-1"></i> Creating...';
            }

            const formData = new FormData(formCreateTask);
            const targetUrl = isEditing
                ? `${baseUrl}/my-work/update-task/${encodeURIComponent(editTaskId)}?ajax=1`
                : `${baseUrl}/my-work/store-task?ajax=1`;

            fetch(targetUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(async res => {
                const text = await res.text();
                try { return JSON.parse(text); }
                catch (_) { throw new Error('Invalid server response.'); }
            })
            .then(data => {
                if (data.status === 'success') {
                    closeDrawer();
                    showMwToast(data.message || (isEditing ? 'Task updated successfully.' : 'Task created and assigned successfully.'), 'success');
                    // Instant live refresh of workspace table & counters
                    fetchWorkspaceData();
                } else {
                    showMwToast(data.message || (isEditing ? 'Failed to update task.' : 'Failed to create task.'), 'error');
                }
            })
            .catch(err => {
                console.error(isEditing ? 'Error updating task:' : 'Error creating task:', err);
                showMwToast(err.message || (isEditing ? 'An error occurred while updating the task.' : 'An error occurred while creating the task.'), 'error');
            })
            .finally(() => {
                if (btnSubmitDrawer) {
                    btnSubmitDrawer.disabled = false;
                    btnSubmitDrawer.innerHTML = isEditing
                        ? '<i class="fa-solid fa-check me-1"></i> Update task'
                        : '<i class="fa-solid fa-plus me-1"></i> Create & assign';
                }
            });
        });
    }

    const initialTaskId = parseInt(new URLSearchParams(window.location.search).get('task_id'), 10);
    if (initialTaskId > 0 && typeof window.openTaskDetail === 'function') {
        window.openTaskDetail(initialTaskId);
    }

    // Mobile Bottom Navigation wiring (My Work / Review / Menu)
    const mobileNav = document.getElementById('mwMobileBottomNav');
    if (mobileNav) {
        const setMobileNavActive = (key) => {
            mobileNav.querySelectorAll('.mw-bn-item').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.bn === key);
            });
        };

        mobileNav.querySelectorAll('.mw-bn-item').forEach(btn => {
            btn.addEventListener('click', function () {
                const action = this.dataset.bn;
                if (action === 'work') {
                    const allTab = document.querySelector('.mw-tab-item[data-tab="all"]');
                    if (allTab) allTab.click();
                    setMobileNavActive('work');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else if (action === 'review') {
                    const revTab = document.querySelector('.mw-tab-item[data-tab="reviewer"]');
                    if (revTab) revTab.click();
                    setMobileNavActive('review');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else if (action === 'menu') {
                    const sidebarBtn = document.getElementById('sidebar__active');
                    if (sidebarBtn) sidebarBtn.click();
                }
            });
        });

        document.querySelectorAll('.mw-tab-item').forEach(tabEl => {
            tabEl.addEventListener('click', function () {
                setMobileNavActive(this.dataset.tab === 'reviewer' ? 'review' : 'work');
            });
        });
    }
});
</script>

<!-- Mobile Bottom Navigation (visible only on <= 767px) -->
<nav class="mw-bottom-nav" id="mwMobileBottomNav" aria-label="My Work mobile navigation">
    <button type="button" class="mw-bn-item <?= $tab !== 'reviewer' ? 'active' : '' ?>" data-bn="work">
        <span class="mw-bn-pill"><i class="fa-solid fa-briefcase"></i></span>
        <span class="mw-bn-label">My Work</span>
    </button>
    <button type="button" class="mw-bn-item <?= $tab === 'reviewer' ? 'active' : '' ?>" data-bn="review">
        <span class="mw-bn-pill"><i class="fa-solid fa-clipboard-check"></i></span>
        <span class="mw-bn-label">Review</span>
    </button>
    <button type="button" class="mw-bn-item" data-bn="menu">
        <span class="mw-bn-pill"><i class="fa-solid fa-bars"></i></span>
        <span class="mw-bn-label">Menu</span>
    </button>
</nav>
