# Client portal

Email-as-username client portal. Public website stays public; only `/portal/` requires login.

## First run (admin)
1. Visit `/portal/setup.php` and create the first admin account (email + password, min 10 chars).
2. Setup locks automatically once any account exists — it cannot create a second admin.
3. Admin lands on `/portal/admin.php`: create clients by email (set an initial password to share),
   pick a plan (monthly amount auto-fills, editable override), set balance, due date,
   payment status, client-visible billing notes and internal notes.
4. Record payments in Admin → Edit billing; balance drops and status becomes Paid/Partially paid.
5. Clients can also self-register at `/portal/register.php`; admin then assigns plan/billing.

## Client view
Dashboard shows plan, monthly amount, balance, due date, payment status, pay instructions,
WhatsApp receipt button, payment history, change password, and a printable invoice
(`/portal/invoice.php`, browser Print → Save as PDF).

## Storage / deploy safety
- SQLite (`portal/data/portal.sqlite`) when `pdo_sqlite` is available, JSON fallback
  (`portal/data/portal.json`). Passwords stored with `password_hash`, forms use CSRF tokens,
  session cookie is HttpOnly + SameSite=Lax + Secure on HTTPS, scoped to `/portal/`.
- `portal/data/` is deny-all via `.htaccess`. The deploy zip ships only
  `data/.htaccess` + `data/index.html`, so Paste-Overwrite preserves the live database.
  NEVER delete `portal/data/` on the server.
- Web server needs write access to `portal/data/` (Synology: `http` group Read & Write,
  recursive on the portal folder — same fix as telemetry).
- No email password-reset yet: clients contact support on WhatsApp; admin can reset a
  client's password in Admin → Edit billing.
- Pay instructions are placeholders in `portal/config.php` — put the real BanReservas
  account details there when ready (never invented in code).
