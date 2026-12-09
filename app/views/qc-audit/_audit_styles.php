<style>
.audit-wrap {
    --au-primary: #14532d;
    --au-primary-light: #ecfdf5;
    --au-primary-border: #bbf7d0;
    --au-ink: #0f172a;
    --au-muted: #64748b;
    --au-border: #e2e8f0;
    --au-bg: #f8fafc;
    --au-card: #ffffff;
    width: 100%;
    padding: 8px 4px 20px;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: var(--au-ink);
}
.audit-wrap * { box-sizing: border-box; }

/* Header Bar */
.audit-header {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    background: var(--au-card);
    border: 1px solid var(--au-border);
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 14px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
}
.audit-title-group { display: flex; align-items: center; gap: 12px; min-width: 0; }
.audit-title-icon {
    width: 40px; height: 40px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 17px; flex-shrink: 0;
    background: var(--au-primary-light); color: var(--au-primary);
    border: 1px solid var(--au-primary-border);
}
.audit-title-icon.danger { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
.audit-title-icon.info { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
.audit-title { font-size: 17px; font-weight: 700; margin: 0; color: var(--au-ink); line-height: 1.25; }
.audit-subtitle { font-size: 12.5px; color: var(--au-muted); margin: 2px 0 0; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.audit-period-pill {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 600;
    background: var(--au-primary-light); color: var(--au-primary); border: 1px solid var(--au-primary-border);
}
.audit-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.audit-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px; border-radius: 8px; font-size: 12.5px; font-weight: 600;
    text-decoration: none; border: 1px solid var(--au-border); cursor: pointer;
    transition: all .15s ease; white-space: nowrap;
}
.audit-btn-outline { background: #fff; color: var(--au-ink); }
.audit-btn-outline:hover { background: #f1f5f9; color: var(--au-ink); border-color: #cbd5e1; }
.audit-btn-primary { background: var(--au-primary); color: #fff; border-color: var(--au-primary); }
.audit-btn-primary:hover { background: #166534; color: #fff; }
.audit-btn-danger { background: #dc2626; color: #fff; border-color: #dc2626; }
.audit-btn-danger:hover { background: #b91c1c; color: #fff; }

/* Compact Full-Width Filter Bar */
.audit-filter-card {
    background: var(--au-card);
    border: 1px solid var(--au-border);
    border-radius: 12px;
    padding: 12px 16px;
    margin-bottom: 14px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}
.audit-filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 10px;
    align-items: end;
}
.audit-filter-grid.cols-4 {
    grid-template-columns: 1.2fr 1fr 1fr auto;
}
.audit-field label {
    display: block; font-size: 11px; font-weight: 600; text-transform: uppercase;
    letter-spacing: .03em; color: var(--au-muted); margin-bottom: 4px;
}
.audit-field select,
.audit-field input[type="date"],
.audit-field input[type="text"] {
    width: 100%; height: 34px; padding: 0 10px; font-size: 12.5px;
    border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: var(--au-ink);
    outline: none; transition: border-color .15s;
}
.audit-field select:focus, .audit-field input:focus { border-color: var(--au-primary); }
.audit-filter-btns { display: flex; gap: 6px; align-items: center; }
.audit-filter-btns .audit-btn { height: 34px; justify-content: center; }

/* 4-Column Single-Row KPI Grid (NEVER wraps to 2 rows on desktop!) */
.audit-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 14px;
    width: 100%;
}
.audit-kpi-card {
    background: var(--au-card);
    border: 1px solid var(--au-border);
    border-radius: 12px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    transition: transform .15s ease, box-shadow .15s ease;
    min-width: 0;
}
.audit-kpi-card:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06); }
.audit-kpi-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: var(--kpi-accent, #14532d);
}
.audit-kpi-card.green { --kpi-accent: #16a34a; }
.audit-kpi-card.red   { --kpi-accent: #dc2626; }
.audit-kpi-card.blue  { --kpi-accent: #2563eb; }
.audit-kpi-card.amber { --kpi-accent: #d97706; }
.audit-kpi-card.cyan  { --kpi-accent: #0891b2; }
.audit-kpi-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px; }
.audit-kpi-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--au-muted); }
.audit-kpi-ico {
    width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center;
    font-size: 12px; background: #f1f5f9; color: var(--kpi-accent, #14532d); flex-shrink: 0;
}
.audit-kpi-val {
    font-size: 20px; font-weight: 800; line-height: 1.2; color: var(--au-ink);
    font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.audit-kpi-val.text-green { color: #15803d; }
.audit-kpi-val.text-red   { color: #dc2626; }
.audit-kpi-val.text-blue  { color: #1d4ed8; }
.audit-kpi-val.text-amber { color: #b45309; }
.audit-kpi-val.text-cyan  { color: #0e7490; }
.audit-kpi-sub { font-size: 11.5px; color: var(--au-muted); margin-top: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* Balanced 2-Column Content Grid */
.audit-split-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 14px;
    width: 100%;
    align-items: start;
}
.audit-split-grid.ratio-60-40 {
    grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr);
}
.audit-stack { display: flex; flex-direction: column; gap: 14px; min-width: 0; }

/* Clean Panel Cards & Tables */
.audit-panel {
    background: var(--au-card);
    border: 1px solid var(--au-border);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    width: 100%;
    min-width: 0;
}
.audit-panel-hdr {
    display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px;
    padding: 11px 16px; background: #fff; border-bottom: 1px solid var(--au-border);
}
.audit-panel-title { font-size: 13.5px; font-weight: 700; color: var(--au-ink); margin: 0; display: flex; align-items: center; gap: 7px; }
.audit-search {
    height: 30px; padding: 0 10px; font-size: 12px; border: 1px solid #cbd5e1;
    border-radius: 7px; min-width: 220px; outline: none;
}
.audit-search:focus { border-color: var(--au-primary); }
.audit-table-wrap { width: 100%; overflow-x: auto; }
.audit-table-wrap.scroll-y { max-height: 340px; overflow-y: auto; }
.audit-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.audit-table thead th {
    background: #f8fafc; color: #475569; font-size: 11px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .03em; padding: 9px 12px;
    border-bottom: 1px solid var(--au-border); white-space: nowrap; position: sticky; top: 0; z-index: 1;
}
.audit-table tbody td {
    padding: 8px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #1e293b;
}
.audit-table tbody tr:last-child td { border-bottom: none; }
.audit-table tbody tr:hover { background: #f8fafc; }
.audit-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
.audit-ctr { text-align: center; }
.audit-pill {
    display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 6px;
    font-size: 11px; font-weight: 600; white-space: nowrap;
}
.audit-pill.slate { background: #f1f5f9; color: #334155; }
.audit-pill.green { background: #dcfce7; color: #166534; }
.audit-pill.red   { background: #fee2e2; color: #991b1b; }
.audit-pill.amber { background: #fef3c7; color: #92400e; }
.audit-pill.blue  { background: #dbeafe; color: #1e40af; }
.audit-pill.dark  { background: #1e293b; color: #f8fafc; }

/* Modern Pill Tabs */
.audit-tabs {
    display: flex; flex-wrap: wrap; gap: 6px;
    background: var(--au-card); border: 1px solid var(--au-border);
    border-radius: 12px; padding: 8px; margin-bottom: 14px;
}
.audit-tabs .nav-link {
    border: 1px solid transparent; border-radius: 8px; padding: 6px 12px;
    font-size: 12.5px; font-weight: 600; color: var(--au-muted); background: transparent;
    display: inline-flex; align-items: center; gap: 6px;
}
.audit-tabs .nav-link.active {
    background: var(--au-primary); color: #fff; border-color: var(--au-primary);
}
.audit-tabs .nav-link:hover:not(.active) { background: #f1f5f9; color: var(--au-ink); }

@media (max-width: 1100px) {
    .audit-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .audit-split-grid, .audit-split-grid.ratio-60-40 { grid-template-columns: 1fr; }
    .audit-filter-grid.cols-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
    .audit-kpi-grid { grid-template-columns: 1fr; }
    .audit-filter-grid.cols-4 { grid-template-columns: 1fr; }
}
</style>
