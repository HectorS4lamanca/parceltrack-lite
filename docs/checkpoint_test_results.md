# Checkpoint security test results

Executed 22 Oct 2026 by an automated script against the checkpoint build (PHP 8.3, MariaDB 10.11, fresh import of `sql/parceltrack_db.sql`).
**Re-run these on your own Laragon machine and capture screenshots before you report them as your evidence.**

| # | Module | Test | Result |
|---|---|---|---|
| 1 | M1 | Invalid password rejected with generic message | PASS |
| 2 | M1 | SQL injection in login does not bypass | PASS |
| 3 | M1 | Disabled rider cannot log in | PASS |
| 4 | M1 | Admin login -> admin area | PASS |
| 5 | M1 | Seller A login -> seller area | PASS |
| 6 | M1 | Seller B login | PASS |
| 7 | M1 | Rider 1 login -> rider area | PASS |
| 8 | M1 | Rider 2 login | PASS |
| 9 | M1 | Seller blocked from admin page (403) | PASS |
| 10 | M1 | Rider blocked from parcel registration (403) | PASS |
| 11 | M1 | Admin blocked from parcel registration (role matrix) | PASS |
| 12 | M1 | Anonymous redirected from protected page | PASS |
| 13 | M1 | Account locked after 5 failures (even correct pw) | PASS |
| 14 | M1 | Short password rejected | PASS |
| 15 | M1 | Injected role=admin ignored; created as seller | PASS |
| 16 | M1 | Password stored as bcrypt hash | PASS |
| 17 | M2 | Negative weight rejected | PASS |
| 18 | M2 | Invalid phone rejected | PASS |
| 19 | M2 | Script in name not reflected raw | PASS |
| 20 | M2 | POST without CSRF token rejected (400) | PASS |
| 21 | M2 | Valid parcel created with RX tracking number | PASS |
| 22 | M2 | seller_id from session (injected 3 ignored), phone normalised, history row written | PASS |
| 23 | M2 | Parcel appears in Seller A list | PASS |
| 24 | M2 | Seller B parcel NOT in Seller A list | PASS |
| 25 | M2 | IDOR: Seller A opening Seller B parcel id=1 -> 404 | PASS |
| 26 | M2 | Search injection returns no extra rows | PASS |
| 27 | M2 | HTML in address encoded on detail page | PASS |
| 28 | M3 | Seller POST to assign rejected (403) | PASS |
| 29 | M3 | Assign to DISABLED rider rejected | PASS |
| 30 | M3 | Assign to a SELLER id rejected | PASS |
| 31 | M3 | Assigned to Rider One; status + history saved (4/Assigned/2) | PASS |
| 32 | M3 | Dashboard count shows 1 Assigned | PASS |
| 33 | M3 | Rider One sees the parcel | PASS |
| 34 | M3 | Rider Two does NOT see the parcel | PASS |
| 35 | M3 | Unassigned Rider Two cannot update | PASS |
| 36 | M3 | Skipping steps (Assigned->Delivered) rejected | PASS |
| 37 | M3 | Rider One updates to Picked Up | PASS |
| 38 | M2 | Public tracking shows status history | PASS |
| 39 | M2 | Public tracking hides name/phone/address/rider/seller | PASS |
| 40 | M1 | Disabled Rider One kicked out on next request | PASS |
| 41 | M1 | Admin cannot disable non-rider accounts | PASS |
| 42 | M1 | Protected page inaccessible after logout | PASS |
| 43 | M1 | GET logout refused (POST+CSRF only) | PASS |

**Total:** 43 passed, 0 failed
