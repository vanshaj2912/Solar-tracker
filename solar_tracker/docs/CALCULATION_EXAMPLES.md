# Hand-calculated examples (Day 13)

Warranty status rule (`warranty_status()` in `includes/bootstrap.php`), "today" = **2026-12-07**, soon-window = today + 30 days = **2027-01-06**:

| # | Start | End | Hand calculation | Expected badge |
|---|---|---|---|---|
| 1 | 2026-01-12 | 2027-01-12 | end ≥ today; start ≤ today; end 2027-01-12 > 2027-01-06 | **Active** |
| 2 | 2026-01-01 | 2026-12-20 | end ≥ today; end ≤ 2027-01-06 | **Expiring Soon** |
| 3 | 2025-01-01 | 2026-12-06 | end < today | **Expired** |
| 4 (boundary) | 2026-01-01 | 2026-12-07 | end = today → not expired; ≤ soon-window | **Expiring Soon** |
| 5 (boundary) | 2026-12-08 | 2027-12-07 | start > today | **Not Started** |
| 6 (invalid) | 2026-12-10 | 2026-12-09 | end < start | **Rejected** (PHP check + DB CHECK) |

Service charge line total: 2 × ₹500.00 = **₹1,000.00**; 3 × ₹0.00 = ₹0.00; quantity 0 or charge −1 → rejected.
Compare each row with the Warranties page badge and with the saved MySQL values (`SELECT start_date,end_date FROM warranties`). Use screenshots as evidence; the dates move with the real current date, so recalculate if you test on another day.
