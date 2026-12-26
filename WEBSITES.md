# Websites changelog — 2026-12-26

Sites hosted on Synology NAS (Web Station, Apache 2.4 + PHP 8, Let's Encrypt):
bowlink.net, flumedominicana.com, redesdelyaque.com, telemetry.bowlink.net.

## SEO package (all 3 sites)
- Meta/OG/Twitter/canonical, JSON-LD LocalBusiness, sitemap.xml, robots.txt
- HSTS + security headers (.htaccess), WhatsApp floating button, lazy images

## Client portal + billing (/portal/ on all 3)
- Email login/register, admin setup (first user, then locks), password_hash, CSRF
- Admin: create client by email, plan selector auto-sets monthly cost,
  monthly bill (amount/balance/due/status), record payments, printable invoice
- Plans: ReDY 50/50 RD$800, 100/100 RD$1,000, 150/150 RD$1,250;
  bowLink Entrepreneur $800 / Start-Up $1,400 / Takeover $2,000; Flume custom USD
- Client: dashboard, bill, pay instructions, WhatsApp receipt, payment history
- Manual: portal-manual-guia.pdf (bilingual, 11 pages, delivered separately)

## Flume connectivity dashboard
- Animated RD map, nodes Santiago/Puerto Plata/Santo Domingo, arcs to
  Miami/New York/Panamá/Madrid, bandwidth counters, traffic chart, gauges
- Illustrative visualization; real inventory stat: 95 devices / 87 sites (UISP)

## Notes
- Portal data/ (DB) and secrets are never committed.
- Always without harm. Build with Art and Purpose.
