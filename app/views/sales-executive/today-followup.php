<!-- Todays Follow up -->
 <div class="col-12 mt-3">
     <div class="card__wrapper">
          <div class="card__header d-flex justify-content-between align-items-center mb-3">
              <h5 class="card__title mb-0" id="transactionsTitle">
                  Today's Follow-ups
              </h5>
          </div>

          <!-- Filters -->
          <div class="filters mb-3">
              <form action="" method="get">
                  <div class="row g-2 align-items-center flex-wrap">
                      <!-- Project Filter -->
                      <?php if (!empty($projects)): ?>
                      <div class="col-auto col-sm-6 col-md-3">
                          <?php $selectedProject = $_GET['project_id'] ?? ''; ?>
                          <select class="form-select form-select-sm filter-select select2" name="project_id" data-placeholder="Project: All">
                              <option value=""></option>
                              <?php foreach ($projects as $p): ?>
                                  <option value="<?= $p['id'] ?>" <?= $selectedProject == $p['id'] ? 'selected' : '' ?>>
                                      <?= htmlspecialchars($p['name']) ?>
                                  </option>
                              <?php endforeach; ?>
                          </select>
                      </div>
                      <?php endif; ?>

                      <!-- Category Filter -->
                      <?php if (!empty($projectCategories)): ?>
                      <div class="col-auto col-sm-6 col-md-3">
                          <?php $selectedCategory = $_GET['project_category_id'] ?? ''; ?>
                          <select class="form-select form-select-sm filter-select select2" name="project_category_id" data-placeholder="Category: All">
                              <option value=""></option>
                              <?php foreach ($projectCategories as $cat): ?>
                                  <option value="<?= $cat['id'] ?>" <?= $selectedCategory == $cat['id'] ? 'selected' : '' ?>>
                                      <?= htmlspecialchars($cat['name']) ?>
                                  </option>
                              <?php endforeach; ?>
                          </select>
                      </div>
                      <?php endif; ?>

                      <!-- Country Filter (Multi-Select) -->
                      <?php if (!empty($countries)): ?>
                      <div class="col-auto col-sm-6 col-md-3">
                          <?php 
                          $selectedCountry = $_GET['filter_country'] ?? [];
                          $selectedCountriesArr = is_array($selectedCountry) ? $selectedCountry : (array)$selectedCountry;
                          ?>
                          <select class="form-select form-select-sm filter-select select2" name="filter_country[]" multiple data-placeholder="Country: All">
                              <?php foreach ($countries as $c): ?>
                                  <option value="<?= htmlspecialchars($c) ?>" <?= in_array($c, $selectedCountriesArr) ? 'selected' : '' ?>>
                                      <?= htmlspecialchars($c) ?>
                                  </option>
                              <?php endforeach; ?>
                          </select>
                      </div>
                      <?php endif; ?>

                      <!-- Submit & Clear buttons -->
                      <div class="col-auto">
                          <div class="d-flex gap-2">
                              <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm d-flex align-items-center gap-1" style="height: 31px;">
                                  <i class="bi bi-filter" style="font-size: 14px;"></i> Filter
                              </button>
                              <?php if (!empty($_GET['project_id']) || !empty($_GET['project_category_id']) || !empty($_GET['filter_country'])): ?>
                              <a href="<?= $GLOBALS['base_url'] ?>/today-follow-up" class="btn btn-outline-danger btn-sm px-2 shadow-sm d-flex align-items-center gap-1" style="height: 31px;" title="Clear Filters">
                                  <i class="bi bi-x-circle" style="font-size: 14px;"></i> Clear
                              </a>
                              <?php endif; ?>
                          </div>
                      </div>
                  </div>
              </form>
          </div>

         <div class="table__wrapper table-responsive">
             <table class="table mb-20">
                 <thead>
                     <tr class="table__title">
                         <th>S/L</th>
                         <th>Last Contact Date</th>
                         <th>Lead Name</th>
                         <th>phone</th>
                         <th>Project</th>
                         <th>Flat</th>
                         <th>Last Decussion Note</th>

                         <th class="text-center">Action</th>
                     </tr>
                 </thead>
                 <tbody id="">
                     <?php if (!empty($todayFollowUpLeads)): ?>
                         <?php foreach ($todayFollowUpLeads as $key => $followUp): ?>
                             <tr>
                                 <td><?= $key + 1 ?></td>
                                 <td><?= date('d M, Y', strtotime($followUp['follow_up_date'])) ?></td>
                                 <td><?= htmlspecialchars($followUp['full_name'] ?? 'N/A') ?></td>
                                 <?php
                                    $phone = $followUp['phone_number'] ?? $followUp['phone'] ?? '';
                                    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);

                                    // convert 01 → 8801
                                    if (substr($cleanPhone, 0, 2) === '01') {
                                        $cleanPhone = '880' . substr($cleanPhone, 1);
                                    }
                                    ?>

                                 <td>
                                     <?php if (!empty($cleanPhone)): ?>
                                         <a href="https://wa.me/<?= $cleanPhone ?>" target="_blank">
                                             <?= htmlspecialchars($phone) ?>
                                         </a>
                                     <?php else: ?>
                                         N/A
                                     <?php endif; ?>
                                 </td>
                                 <td><?= htmlspecialchars($followUp['project_name'] ?? 'N/A') ?></td>
                                 <td><?= htmlspecialchars($followUp['flat_name'] ?? 'N/A') ?></td>
                                 <td><?= htmlspecialchars($followUp['discussion_note'] ?? 'N/A') ?></td>
                                 <td class="text-center">
                            <div class="d-inline-flex align-items-center gap-1 flex-nowrap">
                                <!-- Follow Up Action -->
                                <button type="button" class="btn btn-success btn-sm position-relative follow-up-btn create-followup-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#createFollowUpModal"
                                        data-lead-id="<?= $followUp['lead_id'] ?>"
                                        style="white-space:nowrap; padding: 0.25rem 0.5rem;">
                                    <i class="bi bi-calendar-plus"></i>
                                    Follow Up
                                    <?php if (!empty($followUpCounts[$followUp['lead_id']])): ?>
                                        <span class="action-badge" style="">
                                            <?= $followUpCounts[$followUp['lead_id']] ?>
                                        </span>
                                    <?php endif; ?>
                                </button>

                                <!-- Lead History Timeline -->
                                <button type="button" class="btn btn-outline-info btn-sm position-relative viewLeadHistoryBtn"
                                        data-lead-id="<?= $followUp['lead_id'] ?>"
                                        title="Lead History"
                                        style="white-space:nowrap; padding: 0.25rem 0.5rem;">
                                    <i class="bi bi-clock-history"></i>
                                </button>

                                <!-- Follow Up History -->
                                <button type="button" class="d-none btn btn-info btn-sm position-relative ms-1 view-history-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#followupHistoryModal"
                                        data-lead-id="<?= $followUp['lead_id'] ?>"
                                        data-history="<?= htmlspecialchars(json_encode($followUpHistories[$followUp['lead_id']] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                        style="white-space:nowrap; padding: 0.25rem 0.5rem; color: #fff;">
                                    <i class="bi bi-clock-history"></i> History
                                </button>
                            </div>
                        </td>
                             </tr>
                         <?php endforeach; ?>
                     <?php else: ?>
                         <tr>
                             <td colspan="10" class="text-center py-4">
                                 <div class="text-muted">
                                     No follow-ups found
                                 </div>
                             </td>
                         </tr>
                     <?php endif; ?>
                 </tbody>
             </table>
         </div>
     </div>
 </div>

 

<!-- Follow Up History Modal -->
<div class="modal custom-modal fade" id="followupHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-list-task me-2"></i> Follow Up History</h5>
                <button type="button" class="bd-btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fa-solid fa-xmark-large"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" style="white-space: nowrap;">
                        <thead class="bg-light">
                            <tr>
                                <th>#</th>
                                <th>Lead</th>
                                <th>Project</th>
                                <th>Flat</th>
                                <th>Follow Up Date</th>
                                <th>Follow Up Time</th>
                                <th>Type</th>
                                <th>Discussion Note</th>
                                <th>Next Follow Up</th>
                                <th>Next Action</th>
                                <th class="text-center" style="min-width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="followUpHistoryBody">
                            <tr>
                                <td colspan="11" class="text-center text-muted">Loading history...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
// Fetch locations list for autocomplete datalist if not already set
if (!isset($allLocationsList)) {
    $locDb = $GLOBALS['db'] ?? (isset($this) && isset($this->db) ? $this->db : (class_exists('Database') ? Database::getInstance()->getConnection() : null));
    $locRes = $locDb ? $locDb->query("SELECT DISTINCT name FROM locations WHERE name IS NOT NULL AND name != '' ORDER BY name ASC") : null;
    $allLocationsList = $locRes ? $locRes->fetch_all(MYSQLI_ASSOC) : [];
}
?>
<datalist id="interestedLocationsList">
    <?php foreach (($allLocationsList ?? []) as $loc): ?>
        <option value="<?= htmlspecialchars($loc['name']) ?>"></option>
    <?php endforeach; ?>
</datalist>

<!-- Create Follow Up Modal -->
<?php include dirname(__DIR__) . '/components/followup-modal.php'; ?>
<?php include dirname(__DIR__) . '/components/lead-history-modal.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // History Modal Show handler
    $('#followupHistoryModal').on('show.bs.modal', function(event) {
        const button = $(event.relatedTarget);
        const tbody = $('#followUpHistoryBody');
        let historyDataRaw = button.attr('data-history');
        let historyData = [];
        if (historyDataRaw) {
            try { historyData = JSON.parse(historyDataRaw); } catch(e) { console.error("Failed to parse history JSON", e); }
        }
        
        let html = '';
        if (Array.isArray(historyData) && historyData.length > 0) {
            const currentLeadId = button.attr('data-lead-id');
            historyData.forEach(function(item, index) {
                const canEdit = (currentUserId && Number(item.created_by) === Number(currentUserId)) || (currentUserRole === 1);
                let actionHtml = '';
                if (canEdit) {
                    actionHtml = `<button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 history-modal-edit-btn" data-fuid="${item.id}" data-lead-id="${item.lead_id || currentLeadId}" title="Edit this follow up">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                    </button>`;
                } else {
                    actionHtml = `<span class="badge bg-light text-muted border py-1 px-2" title="Only creator can edit"><i class="fa-solid fa-lock me-1"></i> No Access</span>`;
                }

                html += `<tr>
                    <td>${index + 1}</td>
                    <td>${escapeHtml(item.full_name || '')}</td>
                    <td>${escapeHtml(item.project_name || '')}</td>
                    <td>${escapeHtml(item.flat_name || '')}</td>
                    <td>${item.follow_up_date || ''}</td>
                    <td>${item.follow_up_time || ''}</td>
                    <td>${escapeHtml(item.follow_up_type || '')}</td>
                    <td>${escapeHtml(item.discussion_note || '')}</td>
                    <td>${item.next_follow_up_date || ''}</td>
                    <td>${escapeHtml(item.next_action || '')}</td>
                    <td class="text-center">${actionHtml}</td>
                </tr>`;
            });
        } else {
            html = '<tr><td colspan="11" class="text-center text-danger">No follow-ups found for this lead.</td></tr>';
        }
        tbody.html(html);
    });

    // Edit button click inside Follow Up History Modal
    $(document).on('click', '.history-modal-edit-btn', function() {
        const fuid = $(this).data('fuid');
        const leadId = $(this).data('lead-id');
        $('#followupHistoryModal').modal('hide');
        setTimeout(function() {
            $('#createFollowUpLeadId').val(leadId);
            $('#createFollowUpModal').modal('show');
            let attempts = 0;
            let checkInterval = setInterval(function() {
                attempts++;
                let btn = $(`.edit-modal-followup-btn[data-fuid="${fuid}"]`);
                if (btn.length > 0) {
                    clearInterval(checkInterval);
                    btn.trigger('click');
                    return;
                }
                if (attempts > 30) clearInterval(checkInterval);
            }, 100);
        }, 400);
    });
});
</script>
