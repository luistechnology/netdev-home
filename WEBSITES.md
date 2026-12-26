# Websites changelog — 2026-12-26

Sites hosted on Synology NAS (Web Station, Apache 2.4 + PHP 8, Let's Encrypt):
bowlink.net, flumedominicana.com, redesdelyaque.com, telemetry.bowlink.net.

## SEO package (all 3 sites)
- Meta/OG/Twitter/canonical, JSON-LD LocalBusiness, sitemap.xml, robots.txt
- HSTS + security headers (.htaccess), WhatsApp floating button, lazy images

## Client portal + billing (/securelogin/ on all 3)
- Email login/register, admin setup (first user, then locks), password_hash, CSRF
- Admin: create client by email, plan selector auto-sets monthly cost,
  monthly bill (amount/balance/due/status), record payments, printable invoice
- Plans: ReDY 50/50 RD$800, 100/100 RD$1,000, 150/150 RD$1,250;
  bowLink Entrepreneur $800 / Start-Up $1,400 / Takeover $2,000; Flume custom USD
- Client: dashboard, bill, pay instructions, WhatsApp receipt, payment history
- Clean URLs /securelogin/* (no .php), privacy pages /privacy/
- Email confirmation + Google SSO configured and test emails verified
  2026-12-26 on all 3 (SMTP Gmail, secrets server-only in portal/data/)
- PHP openssl + curl extensions required in Web Station profile
  (without openssl: "STARTTLS failed", Google callback fails)
- Manual v2.1: portal-manual-guia.md in this repo (bilingual ES/EN)

## Flume connectivity dashboard
- Animated RD map, nodes Santiago/Puerto Plata/Santo Domingo, arcs to
  Miami/New York/Panamá/Madrid, bandwidth counters, traffic chart, gauges
- Illustrative visualization; real inventory stat: 95 devices / 87 sites (UISP)

## Accounts verified 2026-12-26
- luis@flumedominicana.com Gmail + Google Workspace Super Admin
- Zoho Mail l.gonzalez@redesdelyaque.com

## Notes
- Portal data/ (DB), secrets, tokens, reset scripts are never committed.
- .htaccess examples in examples/ (reset routes stripped).
- Always without harm. Build with Art and Purpose.
