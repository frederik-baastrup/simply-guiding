# Simply Guiding – projektnoter til Claude

Simply Guiding er en konsulentvirksomhed inden for IPS/Supported Employment. Dette repo er WordPress-temaet til simplyguiding.dk, under opbygning hos kunden Frederik Baastrup (Mondae).

Designet er bygget og itereres som et Claude-artefakt (ren HTML/CSS/JS), og konverteres herfra til WordPress-tema-filer i `wp-content/themes/simply-guiding/`.

## Opbygning

- `wp-content/themes/simply-guiding/style.css` – alt CSS (skrifttyper i `assets/fonts/`)
- `wp-content/themes/simply-guiding/front-page.php` – forsidens markup (konverteret 1:1 fra artefaktet)
- `wp-content/themes/simply-guiding/header.php` / `footer.php` – fælles skelet
- `wp-content/themes/simply-guiding/script.js` – al interaktivitet (scroll-reveal, menu, kort-animation osv.)
- `wp-content/themes/simply-guiding/assets/` – billeder og video
- `wp-content/themes/simply-guiding/index.php` / `page.php` – minimale fallback-skabeloner for undersider, der endnu ikke har deres eget design

Når en side skal have sit eget layout (fx "Sådan arbejder vi", "Projekter"), laves en `page-<slug>.php` efter samme mønster som `front-page.php`.

## Udrulning

Sitet ligger på simplyguiding.dk hos Simply.com (flyttet fra SiteGround-staging 14. dec. 2026). Hvert push til `main` udrulles via GitHub Actions (FTPS) til `public_html/wp-content/themes/simply-guiding/` (se `SITE_DIR` i `.github/workflows/deploy.yml`). Udrulningen stopper, hvis mappen ikke indeholder `wp-config.php`.

Staging: push til branchen `staging` udrulles via `.github/workflows/staging.yml` til SiteGround-staging frederikb9.sg-host.com (noindex), secrets `STAGING_FTP_SERVER`/`STAGING_FTP_USERNAME`/`STAGING_FTP_PASSWORD`. Ændringer testes på staging og flettes derefter ind i `main`.

GitHub-secrets (Settings → Secrets and variables → Actions): `FTP_SERVER` = ftp.simply.com, `FTP_USERNAME` = simplyguiding.dk, `FTP_PASSWORD` (Simply.com FTP).

## Cache og cookies

Sidecache: W3 Total Cache (installeret via Simplys "Optimer WordPress", 14. dec. 2026). `deploy.yml` udruller `mu-plugins/sg-purge-on-deploy.php` og kalder `?sg_deploy_purge=<token>` efter hvert push, som tømmer cachen (`w3tc_flush_all()`), så ændringer er synlige med det samme. Skrifttyperne ligger som woff2 i `assets/fonts/` (ikke base64 i style.css); Nohemi 600 og General Sans 400 forudindlæses.

Cookie-samtykke ligger i temaet (`functions.php`, cookien `sg_consent`): uden samtykke tæller Matomo uden cookies (`requireCookieConsent`) og Leadinfo indlæses ikke. "Cookie-indstillinger" i footeren (`.sg-cookie-open`) åbner banneret igen. Cookiepolitikken (`page-cookies-og-privatlivspolitik.php`) nævner Matomo og Leadinfo.
