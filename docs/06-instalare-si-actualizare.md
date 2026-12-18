# Instalare pe cPanel, cron, copii de siguranță, actualizare și revenire

Serverul nu are nevoie de SSH, Composer sau Node. Cerințe: PHP ≥ 8.2 cu pdo_mysql, mbstring, openssl, intl, zip, sodium, gd, fileinfo, curl; MySQL 8 / MariaDB 10.6+.

## Instalare (staging întâi)

1. În cPanel creați un subdomeniu de probă (ex. `nou.argento.md`) cu **Document Root = `argento/public`** (nu `public_html` direct: aplicația trebuie să stea în afara directorului public).
2. File Manager → încărcați în directorul home `argento-<versiune>-partea-1-aplicatie.zip` și dezarhivați (rezultă `~/argento`). Apoi încărcați și dezarhivați în același loc `argento-<versiune>-partea-2-documente-maistor.zip`: adaugă `~/argento/public/media/maistor` (fișele PDF și imaginile din descrieri). Pachetul este împărțit în două doar din cauza mărimii.
3. MySQL Databases → bază nouă + utilizator cu toate drepturile pe ea.
4. File Manager → creați `argento/storage/install.secret` cu un text ales de dvs., de minimum 20 de caractere.
5. Deschideți `https://nou.argento.md/install.php`: verificarea mediului, apoi secretul, baza de date și contul de administrator.
6. După „Instalare încheiată” instalatorul se închide singur (răspunde 404) și șterge secretul. Configurarea este în `argento/.env`, inaccesibil din web.
7. Cron Jobs → la 5 minute: `php /home/<cont>/argento/artisan argento:cron`
8. `/admin` → la prima intrare configurați codul 2FA. Apoi *Sistem → Importuri catalog → Simulare import*, verificați raportul, apoi *Importă catalogul* și *Verifică imaginile*. Imaginile sunt deja în pachet, deci verificarea nu are nevoie de situl vechi (probat la 18.12.2026 cu rețeaua tăiată: 533 de produse, 723 de imagini valide, 9 lipsă și pe situl vechi).

Site-ul pornește în **staging**: antet și meta `noindex`, `robots.txt` cu `Disallow: /`, e-mailurile nu pleacă (se văd în *Sistem → E-mailuri trimise*, marcate „reținut”).
Trecerea în producție = `ARGENTO_STAGING=false` în `.env` + date SMTP, numai după validarea dvs.

## Cron

O singură intrare. Are blocare la suprapunere (o rulare lungă nu pornește a doua), fiecare sarcină e izolată, iar sarcinile sunt idempotente, deci o rulare ratată se recuperează la următoarea.
Acum rulează: e-mailuri în așteptare, reluarea trimiterilor către 1C, stoc (la 15 min), facturi și plăți (la 30 min).

## Copii de siguranță

*Sistem → Stare, copii și actualizare → Copie de siguranță acum* sau `php artisan argento:system backup`. Copia conține baza de date completă și, la actualizări, fișierele atinse.
Stă în `storage/app/backups` (în afara directorului public). **Descărcați periodic copiile de pe server**; activați și backup-ul cPanel al găzduirii pentru imagini.

## Actualizare din arhivă semnată

1. Dezvoltatorul construiește `argento-update-A-to-B.zip` și îl semnează cu cheia privată (care nu ajunge niciodată pe server). Pe server există numai cheia publică, în `.env` (`ARGENTO_UPDATE_PUBLIC_KEY`).
2. *Sistem → Actualizează din arhivă* → încărcați fișierul, scrieți ACTUALIZEZ.
3. Sistemul verifică semnătura, versiunea de pornire și suma de control a fiecărui fișier **înainte de orice modificare**; apoi copie de siguranță → mentenanță → fișiere → migrări → verificare → ieșire din mentenanță.
4. La orice eroare revine singur la copie. Manual: *Restaurează o copie*.

O actualizare nu poate atinge `.env`, `storage/`, `public/media/`.

### Demonstrație rulată (10.12.2026, local, instalare din arhivă pe bază de date goală)

| Pas | Rezultat |
|---|---|
| Instalare 0.1.0 din ZIP, import catalog, date demo | VERSION 0.1.0 · 533 produse · 3 comenzi · site 200 · admin 200 |
| Arhivă cu un fișier modificat după semnare | Respinsă: „Fișier lipsă sau alterat în arhivă: app/Models/Company.php”; nimic schimbat |
| Arhivă semnată cu altă cheie | Respinsă: „Semnătura arhivei nu este validă”; nimic schimbat |
| Arhiva validă 0.1.0 → 0.1.1 (7 fișiere, 1 șters, 1 migrare) | VERSION 0.1.1 · coloana nouă există · 533 produse, 3 comenzi păstrate · site 200 |
| Restaurare din copia „inainte-de-0.1.1” | VERSION 0.1.0 · coloana nouă dispărută · 12.645 de rânduri restaurate · site 200 |
| Reaplicarea actualizării | VERSION 0.1.1 · site 200 |

Testele automate (`UpdaterTest`) acoperă în plus revenirea automată când aplicarea eșuează la jumătate și căile interzise.
**Netestat:** pe găzduirea cPanel reală (drepturi de fișiere, limite de timp și memorie, opcache).

## Plan de înlocuire a site-ului public și de revenire

1. Staging validat de dvs. pe subdomeniu (catalog, prețuri pe variante, comenzi de probă, e-mailuri reținute).
2. Copie completă a site-ului WordPress actual (fișiere + bază), păstrată neatinsă.
3. Import final din exportul autorizat; raport de diferențe față de staging.
4. Comutarea domeniului: Document Root-ul `argento.md` → `argento/public`; `ARGENTO_STAGING=false`; SMTP activ.
5. Verificare imediată: 20 de adrese vechi (301 corecte), o comandă reală, sitemap, robots.
6. **Revenire:** Document Root înapoi la WordPress (minute). Comenzile primite între timp rămân în platforma nouă și se exportă pentru contabilă.
