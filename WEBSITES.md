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

## 2026-12-26 evening – 2026-12-27
- AI + human support sections on bowlink.net, flumedominicana.com,
  redesdelyaque.com (Muse-assisted solutions, human support, ReDIX
  neutral datacenter investment in DR; no endorsement claim)
- luiscgonzalez.com migrated WordPress.com -> NAS one-pager
  (quote, business-labeled LinkedIn/GitHub/X/Instagram cards,
  Global Connectivity dashboard, Proton + WhatsApp contact);
  WordPress Personal cancelled and site deleted, domain stays at IONOS
- Telemetry: Website visits counter (first-party /track beacon on all
  4 public sites, no cookies, DNT honored, hashed visitor id, no raw IP),
  day/week/month/year cards, 30-day chart, per-site table, top pages
- Telemetry site checks: public-IP pinned, then NAS-LAN, then public DNS
  (HTTPS only), via label shown; fixes hairpin false-down
- Telemetry route fix: Options -MultiViews (extensionless routes sharing
  a basename with .php files 404'd from content negotiation)
- Telemetry v9: dynamic searchable UniFi + UISP dashboard (global search,
  online/offline chips, filters, CSV export, all UISP devices/sites)
- Certifications/expertise sections on bowlink.net + flumedominicana.com
  as team credentials; footers © 2010–2026 bowLink,
  © 2024–2026 Flume Dominicana (DGII registered 25/06/2024)
- LinkedIn verified linkedin.com/in/lcgonzalez
