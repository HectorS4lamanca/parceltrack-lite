# ParcelTrack Lite – RapidExpress Sdn. Bhd.

STTCK3033 Secure Software Development · Developed by **Azfar Muiz** · Universiti Utara Malaysia (2026)

| Module | Developer | Pages |
|---|---|---|
| M1 Login & User Management | Azfar Muiz | `login.php`, `register.php`, `logout.php`, `change_password.php`, `admin_users.php`, `includes/auth.php` |
| M2 Parcel Registration & Public Tracking | Azfar Muiz | `seller_new_parcel.php`, `seller_parcels.php`, `seller_parcel.php`, `track.php`, `includes/parcels.php` |
| M3 Delivery Update & Admin Dashboard | Azfar Muiz | `admin_parcels.php`, `rider_parcels.php` |
| Shared | Azfar Muiz | `includes/bootstrap.php`, `includes/helpers.php`, `includes/layout.php`, `sql/`, `public/assets/` |

**Starter declaration:** This project adapts the lecturer's ParcelTrack Lite starter kit (originally EazySurvey). The survey routes, MD5 passwords, URL-based page inclusion and unrestricted uploads were replaced rather than renamed.

---

## 1. Run locally in Laragon

1. Start Laragon → **Start All** (Apache + MySQL).
2. Copy the `parceltrack` folder to `C:\laragon\www\parceltrack`.
3. Open **HeidiSQL** (Laragon → Database) → *File → Run SQL file* → `sql/parceltrack_db.sql`.
   This creates the `parceltrack_db` database with fake test data.
4. Copy `config/config.example.php` to `config/config.php` (already done in this package; Laragon default `root` with empty password).
5. Open **http://localhost/parceltrack/public/**

### Test accounts (password for all: `Demo@12345`)

| Role | Email |
|---|---|
| Admin | admin@rapidexpress.test |
| Seller A | sellera@rapidexpress.test |
| Seller B | sellerb@rapidexpress.test (owns parcel `RXBETA0000TEST`) |
| Rider One | rider1@rapidexpress.test |
| Rider Two | rider2@rapidexpress.test |
| Rider (disabled) | rider3@rapidexpress.test – cannot log in |

> To reset everything before a demo, run `sql/parceltrack_db.sql` again.
> If you get locked out after 5 wrong passwords, wait 15 minutes or reset the database.

---

## 2. Folder structure

```
parceltrack/
├── public/            ← the only web-facing folder
│   ├── assets/app.css
│   └── *.php          ← one file per page
├── includes/          ← shared PHP (blocked from browser by .htaccess)
├── config/            ← database settings (config.php is git-ignored)
├── sql/               ← schema + fake seed data
├── storage/           ← private logs and future proof photos (outside web root)
└── docs/ERD.png
```

---

## 3. Checkpoint demo scripts (~3 min each)

Reset the database first so the flow starts clean.

### M1 – Login
1. Open the login page. Enter `sellera@rapidexpress.test` with password `WrongPass123` → **"Invalid email or password."** Point out that the message is identical whether the email exists or not.
2. Try `rider3@rapidexpress.test` / `Demo@12345` → rejected (disabled account, policy P1).
3. Log in as Seller A → lands on *My Parcels* (seller area).
4. Paste `http://localhost/parceltrack/public/admin_parcels.php` → **403**. The check is on the server, not just a hidden menu.
5. Log out → press browser Back / reopen `seller_parcels.php` → redirected to login.
6. Show in HeidiSQL: `users.password_hash` starts with `$2y$` (bcrypt) and `audit_logs` shows login success/failure rows.

**Changes beyond the starter:** MD5 → bcrypt; prepared statements; generic error; 5-attempt lockout in `rate_limit_events`; `session_regenerate_id` at login; session destroyed at logout (POST + CSRF); role check on every request; disabled accounts kicked out immediately.

### M2 – Parcel registration
1. Logged in as Seller A → **Register Parcel**.
2. Enter weight `-2` → rejected. Enter phone `abc123` → rejected.
3. Enter valid data: Siti Aminah / `012-345 6789` / `No 5, Jalan Mawar, 06000 Jitra, Kedah` / `2.35` → success message with tracking number `RX…` (12 random characters).
4. The parcel appears highlighted in *My Parcels*. Seller B's parcel `RXBETA0000TEST` is **not** listed.
5. Click **View**, then change the URL to `seller_parcel.php?id=1` (Seller B's parcel) → **"Parcel not found"** (IDOR blocked).
6. Show in HeidiSQL: `parcels.seller_id = 2` (taken from the session) and one `Registered` row in `status_history`.

### M3 – Admin assignment
1. Log out. Log in as Admin → **Assign Riders**. The status summary cards show `Registered: 2`.
2. On the M2 parcel, select **Rider One** → **Assign** → status becomes *Assigned* and the rider name is shown. The summary updates.
3. Log in as Rider One (another browser or incognito) → *My Deliveries* shows the parcel. Update it to **Picked Up**.
4. Log in as Rider Two → the parcel is **not** listed.
5. Public tracking (no login): **Track Parcel** → enter the tracking number → only status, date and time are shown. No name, phone or address appears.
6. Show in HeidiSQL: `status_history` holds the Registered → Assigned → Picked Up rows, plus `audit_logs`.

---

## 4. Security controls implemented so far

| ID | Control | Where |
|---|---|---|
| SR01/SR05 | PDO prepared statements everywhere, emulation off | all queries |
| SR02 | bcrypt cost 12, min 10 chars + letter + digit | `auth.php`, `register.php` |
| SR03 | 5 failed logins / 15 min lockout, session regenerate, destroy on logout, 30-min idle timeout, HttpOnly + SameSite cookies | `login.php`, `auth.php`, `bootstrap.php` |
| SR04 | role re-checked from DB every request; self-registration = seller only; Admin creates riders | `auth.php`, `register.php`, `admin_users.php` |
| SR05 | server-side validation of phone, weight, address, name | `parcels.php` |
| SR06 | `htmlspecialchars` output encoding; ownership in SQL `WHERE id=? AND seller_id=?` | `helpers.php`, `parcels.php` |
| SR07 | `random_int` tracking numbers + UNIQUE index; public lookup limited to 20 / 10 min per IP; status + time only | `parcels.php`, `track.php` |
| SR08 | Admin-only assignment to **active** riders; rider updates only own parcels, allowed transitions only | `admin_parcels.php`, `rider_parcels.php` |
| SR10 | audit log of logins, registrations, assignments, status changes, denied access (no passwords/addresses) | `helpers.php` |
| SR11 | config outside web root and git-ignored; generic error page; errors logged to `storage/logs` | `bootstrap.php` |
| SR12 | no URL-based includes; each page is its own file; `includes/`, `config/`, `sql/`, `storage/` denied by `.htaccess` | structure |
| Extra | CSRF token on every POST form; CSP, X-Frame-Options, nosniff headers | `helpers.php`, `bootstrap.php` |

**Not done yet (next milestone):** SR09 proof-photo upload, P3 12-month anonymisation job, breach-report procedure (P5), online deployment with HTTPS.
