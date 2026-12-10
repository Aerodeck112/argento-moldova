# Raport de migrare și SEO

Sursa: instantaneu public al magazinului actual, 10.12.2026 (`database/snapshots/argento-public-2026-12-10`, fără date private).
Exportul privat (clienți, comenzi) nu a fost primit; când sosește, se păstrează în afara directorului public și a depozitului de cod.

## Rezultatul importului

| | Sursă | Importat |
|---|---|---|
| Produse | 533 (252 simple + 281 variabile) | 533 |
| Variații | 1.759 | 1.759 |
| Articole vandabile (variante) | 2.011 | 2.011 |
| Categorii / mărci | 50 / 13 | 50 / 13 |
| Fișiere media | 719 | 710 copiate și verificate; **9 lipsesc** (404 pe site-ul vechi) |
| Pagini și articole | 20 + 8 | 16 preluate, din care 4 **nepublicate** (plată și livrare, despre noi, suport clienți, regulament tombolă: conțin reguli comerciale vechi sau trebuie revăzute) |
| Redirecționări 301 individuale | – | 447 (439 etichete → căutare, 8 articole → `/blog/…`) |

- **Simulare (dry-run):** parcurge tot, scrie raportul, baza rămâne neschimbată (verificat: 0 produse după simulare).
- **Reluare:** a doua rulare dă „neschimbat” pentru toate elementele; fără dubluri (cheia este identificatorul din WooCommerce).
- **Preț pe variantă:** fiecare variantă are prețul ei din sursă; intervalul din listare este calculat, nu stocat ca preț. Exemplu: 119MSTDDS125 = 83,50 MDL, 119MSTDDS230 = 272,10 MDL.
- **Relația părinte–variantă, ordinea galeriei, unitatea, cantitatea minimă și pasul** sunt păstrate.
- **Integritatea imaginilor:** cod HTTP, lungime, semnătura formatului (AVIF/JPEG/PNG/WebP), dimensiuni citite din fișier, SHA-256 salvat.
- **Adrese:** `/produs/<slug>/`, `/categorie-produs/<cale>/`, `/brand/<slug>/` sunt identice cu cele vechi (cu bara finală), deci nu au nevoie de redirecționare.

### De rezolvat de beneficiar (din raportul de import)

- 9 articole fără cod: Bandă de semnalizare 75mm 200mt; Suport stâlp cu talpă fixă negru; Suport de stâlp pentru sarcini grele negru; Suport stâlp pt. sarcini ușoare negru; Șurub cu cap șaibă, amprenta T-STAR plus, WIROX; Suport stâlp cu reglare laterală (×2); Suport stâlp cu reglare verticală; Suport stâlp cu reglare laterală și verticală.
- 3 variații fără preț: 119MSTDSL060, 119MSTLSK2CR, 1811080140050.
- 93 de variații fără etichetă de dimensiune în tabelul din descriere; 4 produse fără marcă; 2 fără categorie.
- 9 imagini lipsă pe sursă (toate din `wp-content/uploads/2025/03/`): 21-25-scaled.jpg, 82.png, 33-37-scaled.jpg, 1041403012ZF-scaled.jpg, NUM9463-scaled.jpg, NUM9476-2-scaled.jpg, 78-3.png, 103047000-scaled.jpg, 1-9-scaled.jpg.

Lista completă, pe element: *Sistem → Importuri catalog → Raport CSV*.

## Copia completă a sitului vechi (10.12.2026)

Făcută înainte de oprirea sitului vechi, din sursele publice (WooCommerce Store API și WordPress REST). Comparația cu instantaneul inițial: **0 produse noi, 0 lipsă, 0 prețuri schimbate**.

| Ce | Câte | Unde este păstrat |
|---|---|---|
| Produse / variații cu prețuri | 533 / 1.759 | `database/snapshots/argento-public-2026-12-10/` (în git) și baza de date |
| Categorii | 51 (una goală: „Plăci multicui”) | idem |
| Branduri | 15 (două goale: GEBOL, Vormann) | idem |
| Logouri de brand / imagini de categorie | 13 / 50 | `public/media/wc/` (în git) |
| Etichete | 522 în WordPress, 439 folosite | instantaneu |
| Imagini de produs | 723 fișiere valide + miniaturi (2.152 fișiere, 109 MB) | `public/media/wc/` (în git) |
| Biblioteca media completă | 3.799 intrări în listă; **3.349 fișiere descărcate (1,3 GB)**; 443 răspund 404 și 5 sunt goale chiar pe situl vechi | lista: `wp-media.json.gz` (în git); fișierele: `storage/app/wp-archive/uploads/` cu `SHA256SUMS`, **numai în mediul de lucru, nu în git** |
| Documente atașate produselor (fișe tehnice, DoP, cataloage) | 134 fișiere la 153 de produse | `public/media/maistor/` (în git); lista: `product-documents.json.gz` |
| Documente din biblioteca media a sitului vechi | 209 PDF + 2 Word, 300 MB | `arhiva-sit-vechi/documente/` (în git) |

Ce **nu** s-a putut copia din exterior:

- **9 imagini de produs** răspund 404 pe situl vechi (lipsesc și acolo).
- **Fișierele găzduite pe maistor.ro și folosite de produse** (132 PDF, 2 Word, 528 imagini din descrieri; 662 în total, 308 MB) au fost copiate integral în `public/media/maistor/` (în git). Paginile de produs le servesc din copia locală; în descrieri nu a rămas nicio legătură către maistor.ro.
- **Clienți, comenzi, conturi, meniuri, setări WooCommerce, cupoane**: nu sunt publice și **nu se migrează**. Decizia beneficiarului (10.12.2026): lista de clienți și comenzile de pe situl vechi nu sunt necesare și nu se păstrează o copie WordPress.
- **Atribute pe variații**: situl vechi nu le are completate (un singur produs are un tabel de atribute, cu „Greutate: nu se aplică”).

Urmări ale acestei decizii: clienții existenți își fac cont nou pe situl nou; istoricul comenzilor vechi nu va fi disponibil nici în contul clientului, nici în panou; după oprirea sitului vechi, aceste date nu mai pot fi recuperate. Catalogul (produse, prețuri, categorii, branduri, imagini, documente) nu este afectat: este copiat integral.

## SEO

Măsurat cu Lighthouse 12, mobil, **local** (nu pe găzduirea reală), 10.12.2026:

| Pagină | Performanță | Accesibilitate | Bune practici | SEO |
|---|---|---|---|---|
| Acasă | 100 | 100 | 100 | 100 |
| Categorie (scule și unelte) | 100 | 100 | 100 | 100 |
| Produs simplu (clește) | 100 | 100 | 100 | 100 |
| Produs variabil (disc diamantat) | 99 | 100 | 100 | 100 |
| Contact | 100 | 100 | 100 | 100 |

SEO 100 este obținut cu modul staging oprit. Cu staging pornit scorul este 69, exclusiv din cauza blocării intenționate a indexării.
Performanța pe găzduirea reală va depinde de server; local nu există latență de rețea.

Implementat: HTML complet de la server (fără JS obligatoriu pentru conținut) · titlu și H1 distincte pe pagină · `canonical` · fir de navigare ·
date structurate `Product` + `Offer`/`AggregateOffer` (cu prețul real al variantelor), `BreadcrumbList`, `Organization` (numai câmpurile completate) ·
`sitemap.xml` index cu hărți separate pentru produse, categorii, mărci, pagini · `robots.txt` dinamic · paginile filtrate și sortate au `noindex` și canonical spre categoria curată ·
căutarea, coșul, contul și portalul sunt `noindex`; portalul cere autentificare · 404 real pentru adrese inexistente.

Neimplementat: `hreflang` (nu există încă pagini traduse publicate în afara formularului de parteneriat RO/RU), `LocalBusiness` complet (lipsesc program și coordonate),
titluri SEO scrise de mână (acum sunt generate din denumire).
