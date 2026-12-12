-- Migration: Clean duplicate Land Purchase journals & stray Bayana/Registration cost_purpose
-- Date: 2026-12-12
-- Safe & idempotent for Local, Staging, and Live servers

-- 1. Remove journal_details belonging strictly to duplicate 'land_purchase' journals
--    that already have a canonical 'land_requisition' journal for the same source_ref_id
DELETE jd
FROM `journal_details` jd
INNER JOIN `journals` j_dup
    ON j_dup.id = jd.journal_id
   AND j_dup.source_module = 'land_purchase'
INNER JOIN `journals` j_orig
    ON j_orig.source_module = 'land_requisition'
   AND j_orig.source_ref_id = j_dup.source_ref_id;

-- 2. Remove the duplicate 'land_purchase' journal headers themselves
DELETE j_dup
FROM `journals` j_dup
INNER JOIN `journals` j_orig
    ON j_orig.source_module = 'land_requisition'
   AND j_orig.source_ref_id = j_dup.source_ref_id
WHERE j_dup.source_module = 'land_purchase';

-- 3. If any standalone 'land_purchase' journal existed without a 'land_requisition' twin, normalize its module key
UPDATE `journals`
SET `source_module` = 'land_requisition'
WHERE `source_module` = 'land_purchase';

-- 4. Clear stray 'cost_purpose' values saved on 'Bayana' and 'Registration' land requisitions
UPDATE `land_fund_requisitions`
SET `cost_purpose` = NULL
WHERE `requisition_type` IN ('Bayana', 'Registration')
  AND `cost_purpose` IS NOT NULL;
