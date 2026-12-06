-- Reset legacy snapshot penalty fields on non-penalty_settlement rows in lead_payments
-- Date: 2026-12-06
-- Reason: Regular EMI/cash-in vouchers previously stamped live overdue penalty_amount/penalty_due
--         snapshots onto every transaction row, causing double/triple counting and noisy entries
--         in the Penalty History Modal.
-- Safety: Preserves all payment_type = 'penalty_settlement' vouchers and preserves
--         penalty_waived / waiver_status / waiver_reason / waiver_attachment on all rows.

-- 1) Preview affected rows before updating (read-only)
SELECT
    id,
    booking_id,
    payment_date,
    payment_type,
    amount,
    penalty_amount,
    penalty_paid,
    penalty_due,
    penalty_waived,
    waiver_status,
    verification_status
FROM `lead_payments`
WHERE COALESCE(`payment_type`, '') != 'penalty_settlement'
  AND (
      `penalty_amount` > 0
      OR `penalty_paid` > 0
      OR `penalty_due` > 0
  )
ORDER BY `booking_id` ASC, `payment_date` ASC, `id` ASC;

-- 2) Clear stale snapshot penalty fields on non-settlement vouchers
UPDATE `lead_payments`
SET
    `penalty_amount` = 0.00,
    `penalty_paid`   = 0.00,
    `penalty_due`    = 0.00
WHERE COALESCE(`payment_type`, '') != 'penalty_settlement'
  AND (
      `penalty_amount` > 0
      OR `penalty_paid` > 0
      OR `penalty_due` > 0
  );
