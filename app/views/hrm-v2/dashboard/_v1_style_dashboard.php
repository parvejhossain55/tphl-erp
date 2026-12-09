<?php
/**
 * Shared V1-Style HRM Dashboard Template (Used by HR Head, HR Executive & HR Intern Dashboards)
 * Matches existing V1 hrm-dashboard.php visual layout 1:1 with custom From Date -> To Date range support.
 */
?>
<div class="app__slide-wrapper">
<style>
    .v2-att-scrollable {
        max-height: 420px;
        overflow-y: auto;
        position: relative;
    }
    .v2-att-scrollable thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: #f8fafc !important;
        box-shadow: inset 0 -1px 0 #cbd5e1;
    }
    .v2-att-scrollable::-webkit-scrollbar { width: 6px; height: 6px; }
    .v2-att-scrollable::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 4px; }
    .v2-att-scrollable::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
</style>

    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><?= hrmV2E($dashHeading ?? 'HR Dashboard') ?></h4>
            <strong class="text-muted small"><?= hrmV2E($dashSubHeading ?? 'Human Resources • HRM V2') ?></strong>
        </div>
        <span class="badge px-3 py-2" style="background:#0f6b43;color:#fff;font-size:12px;">
            <i class="fa-solid fa-layer-group me-1"></i>HRM V2 Live
        </span>
    </div>

    <!-- BIRTHDAY BANNER -->
    <?php if (!empty($birthdays)): ?>
        <div class="birthday-notification-wrapper mb-3">
            <div class="birthday-card">
                <div class="cake-icon"><div class="flame"></div></div>
                <div class="birthday-content">
                    <span class="birthday-label">Birthday Today</span>
                    <ul class="birthday-names">
                        <?php foreach ($birthdays as $b): ?>
                            <li class="birthday-name">
                                <?= hrmV2E($b['full_name']) ?>
                                Department: <span><?= hrmV2E($b['dept_name']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="confetti-dots"><span></span><span></span><span></span></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- CUSTOM FROM DATE -> TO DATE RANGE FILTER -->
    <div class="card custom-card shadow-xs mb-4">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3 col-6">
                    <label class="form-label mb-1 text-muted fs-11 fw-semibold">From Date</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-calendar text-muted"></i></span>
                        <input type="date" id="v2FromDate" class="form-control" value="<?= hrmV2E($fromDate) ?>">
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <label class="form-label mb-1 text-muted fs-11 fw-semibold">To Date</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-calendar-check text-muted"></i></span>
                        <input type="date" id="v2ToDate" class="form-control" value="<?= hrmV2E($toDate) ?>">
                    </div>
                </div>
                <div class="col-md-6 col-12 d-flex flex-wrap align-items-center justify-content-md-end gap-2">
                    <button type="button" id="v2ApplyRangeBtn" class="btn btn-sm text-white px-3" style="background:#0f6b43;">
                        <i class="fa-solid fa-filter me-1"></i>Apply Range
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary v2-preset-btn" data-preset="latest">Today</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary v2-preset-btn" data-preset="7d">Last 7 Days</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary v2-preset-btn" data-preset="month">This Month</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 6 TOP KPI CARDS (Exact V1 hrm-dashboard Design) -->
    <div class="row align-items-stretch mb-4 gy-3">
        <!-- Card 1: ERP Employees -->
        <div class="col-xxl-2 col-xl-4 col-md-6 col-12">
            <div class="card__wrapper border-top border-4 border-success-custom shadow-xs h-100">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon" style="background: rgba(25, 135, 84, 0.1); color: #198754; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-1 text-muted fs-11">ERP Employees</h6>
                        <h4 class="card__title text-success mb-0" style="color: #198754 !important; font-weight: 700;"><?= (int) ($totalEmployees ?? 0) ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Synced / Active Attendance Employees -->
        <div class="col-xxl-2 col-xl-4 col-md-6 col-12">
            <div class="card__wrapper border-top border-4 border-success-custom shadow-xs h-100">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon" style="background: rgba(25, 135, 84, 0.1); color: #198754; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-users-line"></i>
                    </div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-1 text-muted fs-11">Attendance Logged</h6>
                        <h4 class="card__title text-success mb-0" id="v2CardSynced" style="color: #198754 !important; font-weight: 700;">0</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Present -->
        <div class="col-xxl-2 col-xl-4 col-md-6 col-12">
            <div class="card__wrapper border-top border-4 border-success-custom shadow-xs h-100 v2-kpi-filter" data-status="Present" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon" style="background: rgba(25, 135, 84, 0.1); color: #198754; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-1 text-muted fs-11">Present</h6>
                        <h4 class="card__title text-success mb-0" id="v2CardPresent" style="color: #198754 !important; font-weight: 700;">0</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: Absent -->
        <div class="col-xxl-2 col-xl-4 col-md-6 col-12">
            <div class="card__wrapper border-top border-4 border-danger-custom shadow-xs h-100 v2-kpi-filter" data-status="Absent" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon" style="background: rgba(220, 53, 69, 0.1); color: #dc3545; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-user-xmark"></i>
                    </div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-1 text-muted fs-11">Absent</h6>
                        <h4 class="card__title text-danger mb-0" id="v2CardAbsent" style="font-weight: 700;">0</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 5: Late -->
        <div class="col-xxl-2 col-xl-4 col-md-6 col-12">
            <div class="card__wrapper border-top border-4 border-warning-custom shadow-xs h-100 v2-kpi-filter" data-status="Late" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon" style="background: rgba(255, 193, 7, 0.1); color: #ffc107; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-user-clock"></i>
                    </div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-1 text-muted fs-11">Late</h6>
                        <h4 class="card__title text-warning mb-0" id="v2CardLate" style="font-weight: 700;">0</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 6: On Leave -->
        <div class="col-xxl-2 col-xl-4 col-md-6 col-12">
            <div class="card__wrapper border-top border-4 border-info-custom shadow-xs h-100 v2-kpi-filter" data-status="Leave" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon" style="background: rgba(13, 202, 240, 0.1); color: #0dcaf0; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-bed"></i>
                    </div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-1 text-muted fs-11">On Leave</h6>
                        <h4 class="card__title text-info mb-0" id="v2CardLeave" style="font-weight: 700;">0</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DEPARTMENT WISE ATTENDANCE DONUTS CAROUSEL (Exact V1 Design) -->
    <div class="card custom-card shadow-xs mb-4 border-top border-4 border-success-custom">
        <div class="card-header py-3 border-bottom d-flex justify-content-between align-items-center bg-white">
            <h5 class="card-title fw-bold mb-0 text-success-custom fs-14" style="color: #198754 !important;">DEPARTMENT WISE ATTENDANCE</h5>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-light border" id="v2ScrollLeftBtn" style="border-radius: 50%; width: 32px; height: 32px; padding: 0;">
                    <i class="fa-solid fa-angle-left"></i>
                </button>
                <button type="button" class="btn btn-sm btn-light border" id="v2ScrollRightBtn" style="border-radius: 50%; width: 32px; height: 32px; padding: 0;">
                    <i class="fa-solid fa-angle-right"></i>
                </button>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="d-flex overflow-auto gap-3 py-2" id="v2DeptChartsContainer" style="scroll-behavior: smooth; -ms-overflow-style: none; scrollbar-width: none;">
                <div class="text-center w-100 py-4 text-muted">Loading department charts...</div>
            </div>

            <!-- Unified 6-Color Legend -->
            <div class="d-flex flex-wrap justify-content-center gap-4 mt-4 pt-3 border-top fs-11 fw-semibold text-muted">
                <div class="d-flex align-items-center gap-2"><span style="background-color: #00897B; width: 12px; height: 12px; display: inline-block; border-radius: 2px;"></span>On Time</div>
                <div class="d-flex align-items-center gap-2"><span style="background-color: #E2B93B; width: 12px; height: 12px; display: inline-block; border-radius: 2px;"></span>Late</div>
                <div class="d-flex align-items-center gap-2"><span style="background-color: #E53935; width: 12px; height: 12px; display: inline-block; border-radius: 2px;"></span>Absent</div>
                <div class="d-flex align-items-center gap-2"><span style="background-color: #7CB342; width: 12px; height: 12px; display: inline-block; border-radius: 2px;"></span>On Leave</div>
                <div class="d-flex align-items-center gap-2"><span style="background-color: #B0BEC5; width: 12px; height: 12px; display: inline-block; border-radius: 2px;"></span>Holiday/Day Off</div>
                <div class="d-flex align-items-center gap-2"><span style="background-color: #8E24AA; width: 12px; height: 12px; display: inline-block; border-radius: 2px;"></span>Special Day</div>
            </div>
        </div>
    </div>

    <!-- ATTENDANCE LIST DETAILED TABLE (Exact V1 Design) -->
    <div class="card custom-card shadow-xs border-top border-4 border-success-custom mb-4">
        <div class="card-header py-3 border-bottom bg-white">
            <div class="row g-2 align-items-center">
                <div class="col-md-4 col-12">
                    <h5 class="card-title fw-bold mb-0 text-success-custom fs-14" style="color: #198754 !important;" id="v2AttTableTitle">Attendance List</h5>
                </div>
                <div class="col-md-4 col-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" id="v2AttSearchInput" class="form-control" placeholder="Search Employee by Name/ID/RFID">
                    </div>
                </div>
                <div class="col-md-4 col-6">
                    <select id="v2AttStatusFilter" class="form-select form-select-sm fs-12">
                        <option value="">All Statuses</option>
                        <option value="Present">Present (On Time)</option>
                        <option value="Late">Late Only</option>
                        <option value="Absent">Absent Only</option>
                        <option value="Leave">On Leave</option>
                        <option value="Off Day">Off Day / Holiday</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive v2-att-scrollable">
                <table class="table table-hover table-striped align-middle mb-0 fs-12" style="border-color: #cbd5e1;">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 5%;">S/L</th>
                            <th class="text-center" style="width: 8%;">ID</th>
                            <th>Employee Name</th>
                            <th>Department</th>
                            <th>Shift</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Punch In</th>
                            <th class="text-center">Punch Out</th>
                            <th class="text-center">Late</th>
                            <th class="text-center">Hours</th>
                        </tr>
                    </thead>
                    <tbody id="v2DailyAttTbody">
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <div class="spinner-border spinner-border-sm text-success mb-2" role="status"></div>
                                <div class="fw-semibold text-muted">Loading attendance records...</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MONTHLY CALENDAR & GOVERNMENT HOLIDAYS (Exact V1 Design) -->
    <div class="row mb-4 align-items-stretch">
        <div class="col-lg-7 mb-3 mb-lg-0 d-flex">
            <div class="card__wrapper w-100">
                <div class="cal-header">
                    <div class="cal-title"><?= hrmV2E($monthName) ?> <?= (int) $calYear ?></div>
                </div>
                <div class="cal-grid">
                    <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayLabel): ?>
                        <div class="cal-day-label"><?= $dayLabel ?></div>
                    <?php endforeach; ?>
                    <?php for ($i = 0; $i < $firstDayOfWeek; $i++): ?>
                        <div class="cal-cell other-month"></div>
                    <?php endfor; ?>
                    <?php for ($day = 1; $day <= $daysInMonth; $day++):
                        $dateStr = sprintf('%04d-%02d-%02d', $calYear, $calMonth, $day);
                        $classes = 'cal-cell';
                        if ($dateStr === $today) $classes .= ' today';
                        if ((int) date('w', strtotime($dateStr)) === 5) $classes .= ' weekend';
                        if (isset($holidaysByDay[$day])) $classes .= ' holiday';
                        $title = isset($holidaysByDay[$day]) ? implode(', ', $holidaysByDay[$day]) : '';
                    ?>
                        <div class="<?= $classes ?>" title="<?= hrmV2E($title) ?>"><?= $day ?></div>
                    <?php endfor; ?>
                    <?php
                    $totalCells = $firstDayOfWeek + $daysInMonth;
                    $remaining  = (7 - ($totalCells % 7)) % 7;
                    for ($i = 0; $i < $remaining; $i++): ?>
                        <div class="cal-cell other-month"></div>
                    <?php endfor; ?>
                </div>
                <div class="legend">
                    <div class="legend-item"><div class="legend-dot" style="background:var(--today-bg)"></div>Today</div>
                    <div class="legend-item"><div class="legend-dot" style="background:var(--holiday)"></div>Government Holiday</div>
                    <div class="legend-item"><div class="legend-dot" style="background:#d5593c"></div>Weekly Holiday</div>
                </div>
            </div>
        </div>

        <div class="col-lg-5 d-flex">
            <div class="card__wrapper w-100">
                <div class="section-title-holiday">
                    Government Holidays in <?= (int) $calYear ?> <span><?= (int) $holidayCount ?></span>
                </div>
                <ul class="holiday-list">
                    <?php if (empty($allYearHolidays)): ?>
                        <li class="text-muted small py-3">No holidays configured for <?= (int) $calYear ?>.</li>
                    <?php else: foreach ($allYearHolidays as $h):
                        $s = strtotime($h['start_date']);
                        $e = strtotime($h['end_date']);
                        $sDay = date('d', $s); $eDay = date('d', $e);
                        $sMon = date('M', $s); $eMon = date('M', $e);
                    ?>
                        <li class="holiday-item">
                            <div class="holiday-date-box">
                                <div class="day"><?= ($sDay === $eDay && $sMon === $eMon) ? $sDay : ($sDay . ' - ' . $eDay) ?></div>
                                <div class="month"><?= ($sMon === $eMon) ? $sMon : ($sMon . ' - ' . $eMon) ?></div>
                            </div>
                            <div class="holiday-info">
                                <strong><?= hrmV2E($h['title']) ?></strong>
                                <?php if (!empty($h['applies_to'])): ?><small><?= hrmV2E($h['applies_to']) ?></small><?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <?php if (!empty($extraSectionHtml)): ?>
        <?= $extraSectionHtml ?>
    <?php endif; ?>
</div>

<?php ob_start(); ?>
document.addEventListener("DOMContentLoaded", function() {
    let allDailyRows = [];
    let activeCharts = [];
    const defaultLatestDate = <?= json_encode($defaultDate) ?>;

    const container = document.getElementById("v2DeptChartsContainer");
    const leftBtn = document.getElementById("v2ScrollLeftBtn");
    const rightBtn = document.getElementById("v2ScrollRightBtn");
    if (leftBtn && container) leftBtn.addEventListener("click", () => container.scrollBy({ left: -260, behavior: "smooth" }));
    if (rightBtn && container) rightBtn.addEventListener("click", () => container.scrollBy({ left: 260, behavior: "smooth" }));

    const fromInput = document.getElementById("v2FromDate");
    const toInput = document.getElementById("v2ToDate");
    const applyBtn = document.getElementById("v2ApplyRangeBtn");
    const searchInput = document.getElementById("v2AttSearchInput");
    const statusFilter = document.getElementById("v2AttStatusFilter");

    if (applyBtn) applyBtn.addEventListener("click", loadV2Dashboard);
    if (fromInput) fromInput.addEventListener("change", loadV2Dashboard);
    if (toInput) toInput.addEventListener("change", loadV2Dashboard);
    if (searchInput) searchInput.addEventListener("input", applyV2TableFilters);
    if (statusFilter) statusFilter.addEventListener("change", applyV2TableFilters);

    document.querySelectorAll(".v2-preset-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            const p = this.getAttribute("data-preset");
            const base = new Date(defaultLatestDate + "T00:00:00");
            const fmt = d => d.toISOString().slice(0, 10);
            if (p === "latest") {
                fromInput.value = defaultLatestDate;
                toInput.value = defaultLatestDate;
            } else if (p === "7d") {
                const s = new Date(base); s.setDate(s.getDate() - 6);
                fromInput.value = fmt(s);
                toInput.value = defaultLatestDate;
            } else if (p === "month") {
                fromInput.value = defaultLatestDate.slice(0, 8) + "01";
                toInput.value = defaultLatestDate;
            }
            loadV2Dashboard();
        });
    });

    document.querySelectorAll(".v2-kpi-filter").forEach(card => {
        card.addEventListener("click", function() {
            const st = this.getAttribute("data-status") || "";
            statusFilter.value = st;
            applyV2TableFilters();
            document.getElementById("v2AttTableTitle").scrollIntoView({ behavior: "smooth", block: "center" });
        });
    });

    loadV2Dashboard();

    function loadV2Dashboard() {
        const f = fromInput.value || defaultLatestDate;
        const t = toInput.value || f;

        document.getElementById("v2CardSynced").textContent = "...";
        document.getElementById("v2CardPresent").textContent = "...";
        document.getElementById("v2CardAbsent").textContent = "...";
        document.getElementById("v2CardLate").textContent = "...";
        document.getElementById("v2CardLeave").textContent = "...";
        document.getElementById("v2AttTableTitle").textContent = (f === t) ? ("Attendance List (" + f + ")") : ("Attendance List (" + f + " to " + t + ")");

        activeCharts.forEach(c => { try { c.destroy(); } catch (e) {} });
        activeCharts = [];

        fetch(`<?= $base_url ?>/hrm-v2/api/dashboard-attendance?from_date=${encodeURIComponent(f)}&to_date=${encodeURIComponent(t)}`)
            .then(r => r.json())
            .then(data => {
                if (!data.success) throw new Error(data.message || "Failed to load attendance data");
                allDailyRows = data.rows || [];
                document.getElementById("v2CardSynced").textContent = data.syncedCount || 0;
                document.getElementById("v2CardPresent").textContent = data.presentCount || 0;
                document.getElementById("v2CardAbsent").textContent = data.absentCount || 0;
                document.getElementById("v2CardLate").textContent = data.lateCount || 0;
                document.getElementById("v2CardLeave").textContent = data.leaveCount || 0;

                renderDeptDonuts(allDailyRows);
                applyV2TableFilters();
            })
            .catch(err => {
                container.innerHTML = `<div class="text-center w-100 py-4 text-danger fw-semibold">${err.message}</div>`;
                document.getElementById("v2DailyAttTbody").innerHTML = `<tr><td colspan="10" class="text-center py-4 text-danger">${err.message}</td></tr>`;
            });
    }

    function renderDeptDonuts(rows) {
        container.innerHTML = "";
        if (!rows.length) {
            container.innerHTML = `<div class="text-center w-100 py-4 text-muted">No attendance records found in this date range.</div>`;
            return;
        }
        const deptMap = {};
        rows.forEach(row => {
            const dept = row.department || "Unassigned";
            if (!deptMap[dept]) deptMap[dept] = { onTime: 0, late: 0, absent: 0, leave: 0, offday: 0, special: 0 };
            if (row.status === "Present") deptMap[dept].onTime++;
            else if (row.status === "Late") deptMap[dept].late++;
            else if (row.status === "Leave") deptMap[dept].leave++;
            else if (row.status === "Off Day" || row.status === "Govt. Holiday") deptMap[dept].offday++;
            else if (row.status === "Absent") deptMap[dept].absent++;
            else deptMap[dept].special++;
        });

        let idx = 0;
        for (const deptName in deptMap) {
            idx++;
            const c = deptMap[deptName];
            const total = c.onTime + c.late + c.absent + c.leave + c.offday + c.special;
            if (!total) continue;
            const chartId = `v2-chart-dept-${idx}`;
            container.insertAdjacentHTML("beforeend", `
                <div class="card shadow-xs border p-3 flex-shrink-0 text-center" style="width: 240px; background-color: #ffffff; border-radius: 8px;">
                    <div id="${chartId}" style="height: 180px;"></div>
                    <div class="fw-bold mt-2 text-dark fs-12 text-truncate" title="${deptName}">${deptName}</div>
                </div>
            `);
        }

        let chartIdx = 0;
        for (const deptName in deptMap) {
            chartIdx++;
            const c = deptMap[deptName];
            const total = c.onTime + c.late + c.absent + c.leave + c.offday + c.special;
            if (!total) continue;
            const el = document.querySelector(`#v2-chart-dept-${chartIdx}`);
            if (!el || typeof ApexCharts === "undefined") continue;
            const chart = new ApexCharts(el, {
                series: [c.onTime, c.late, c.absent, c.leave, c.offday, c.special],
                chart: { type: "donut", height: 185, sparkline: { enabled: true } },
                colors: ["#00897B", "#E2B93B", "#E53935", "#7CB342", "#B0BEC5", "#8E24AA"],
                labels: ["On Time", "Late", "Absent", "On Leave", "Holiday/Day Off", "Special Day"],
                dataLabels: { enabled: false },
                plotOptions: {
                    pie: {
                        donut: {
                            size: "72%",
                            labels: {
                                show: true,
                                name: { show: true, fontSize: "9px", fontWeight: 700, color: "#64748b", offsetY: 20 },
                                value: { show: true, fontSize: "15px", fontWeight: 700, color: "#1e293b", offsetY: -15, formatter: val => val },
                                total: {
                                    show: true,
                                    label: deptName.length > 15 ? deptName.substring(0, 12) + "..." : deptName,
                                    fontSize: "8px",
                                    fontWeight: 700,
                                    color: "#64748b",
                                    formatter: () => total
                                }
                            }
                        }
                    }
                },
                tooltip: { y: { formatter: val => `${val} Records` } },
                legend: { show: false }
            });
            chart.render();
            activeCharts.push(chart);
        }
    }

    function applyV2TableFilters() {
        const q = (searchInput.value || "").toLowerCase().trim();
        const st = statusFilter.value || "";
        const filtered = allDailyRows.filter(row => {
            const matchQ = !q
                || String(row.name || "").toLowerCase().includes(q)
                || String(row.id || "").toLowerCase().includes(q)
                || String(row.department || "").toLowerCase().includes(q);
            let matchS = true;
            if (st === "Present") matchS = row.status === "Present";
            else if (st === "Late") matchS = row.status === "Late";
            else if (st === "Absent") matchS = row.status === "Absent";
            else if (st === "Leave") matchS = row.status === "Leave";
            else if (st === "Off Day") matchS = (row.status === "Off Day" || row.status === "Govt. Holiday");
            return matchQ && matchS;
        });
        renderTable(filtered);
    }

    function renderTable(rows) {
        const tbody = document.getElementById("v2DailyAttTbody");
        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="10" class="text-center py-4 text-muted">No matching attendance records found.</td></tr>`;
            return;
        }
        const multiDay = fromInput.value !== toInput.value;
        let html = "";
        rows.slice(0, 300).forEach((row, idx) => {
            let badge = `<span class="badge" style="background:rgba(142,36,170,.1);color:#8E24AA;border:1px solid #8E24AA;">${row.status}</span>`;
            if (row.status === "Present") badge = `<span class="badge" style="background:rgba(0,137,123,.1);color:#00897B;border:1px solid #00897B;">On Time</span>`;
            else if (row.status === "Late") badge = `<span class="badge" style="background:rgba(226,185,59,.1);color:#E2B93B;border:1px solid #E2B93B;">Late</span>`;
            else if (row.status === "Absent") badge = `<span class="badge" style="background:rgba(229,57,53,.1);color:#E53935;border:1px solid #E53935;">Absent</span>`;
            else if (row.status === "Leave") badge = `<span class="badge" style="background:rgba(124,179,66,.1);color:#7CB342;border:1px solid #7CB342;">Leave</span>`;
            else if (row.status === "Off Day" || row.status === "Govt. Holiday") badge = `<span class="badge" style="background:rgba(176,190,197,.1);color:#78909c;border:1px solid #B0BEC5;">Off Day</span>`;

            const initial = (row.name || "E").charAt(0).toUpperCase();
            html += `
                <tr>
                    <td class="text-center text-muted fw-semibold">${idx + 1}</td>
                    <td class="text-center fw-bold text-dark">${row.id || "-"}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="text-white rounded-circle d-inline-flex align-items-center justify-content-center me-2 flex-shrink-0" style="width:28px;height:28px;font-size:11px;font-weight:700;background:#0f6b43;">${initial}</div>
                            <div>
                                <span class="fw-bold text-dark d-block">${row.name}</span>
                                <small class="text-muted d-block" style="font-size:10px;">${row.designation || ""}${multiDay ? " • " + row.date : ""}</small>
                            </div>
                        </div>
                    </td>
                    <td class="fw-semibold">${row.department || "-"}</td>
                    <td><div class="text-muted" style="font-size:11px;">${row.shift_name || "Regular"}</div><div class="fw-semibold" style="font-size:11px;">${row.shift_time || ""}</div></td>
                    <td class="text-center">${badge}</td>
                    <td class="text-center fw-semibold text-success font-monospace">${row.entry}</td>
                    <td class="text-center fw-semibold text-danger font-monospace">${row.exit}</td>
                    <td class="text-center text-warning font-monospace">${row.late}</td>
                    <td class="text-center fw-bold text-primary font-monospace">${row.hours}</td>
                </tr>`;
        });
        tbody.innerHTML = html;
    }
});
<?php $page_script = ob_get_clean(); ?>
