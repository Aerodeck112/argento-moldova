# Stare reală la versiunea 0.4.0 (18.12.2026)

## Unde s-a testat

Totul a fost testat **numai local** (container Linux, PHP 8.3, MariaDB 10.11, serverul de dezvoltare PHP). **Nimic nu a fost testat pe găzduirea cPanel reală**, pentru că nu am acces la ea.
Schimbul cu 1C a fost testat numai cu adaptorul simulat. Niciun e-mail real nu a fost trimis.

## Teste automate: 78, toate trec (`php artisan test`)

| Suită | Ce demonstrează |
|---|---|
| `ShippingCalculatorTest` | Chișinău 100 MDL, zona adiacentă 250 MDL, 30.000,00 plătește / 30.000,01 gratuit / un ban sub, altă localitate = ofertă, ridicare, o localitate = un tarif |
| `PricingEngineTest` | Praguri la limită și cu un ban sub, fără recalcul circular, ridicare → transport anulează pragul, procente goale = inactiv, categoria cea mai specifică, excepție pe articol, cumulat vs. cel mai avantajos, rotunjire |
| `CheckoutTest` | Comandă cu numerar, dublu clic = o comandă, transfer bancar blocat până la date complete apoi afișat în checkout/confirmare/e-mail, ofertă de transport cu accept, cantitate minimă, ultimul exemplar, stoc vechi |
| `B2bApprovalTest` | Comandă la termen → aprobare → coada contabilei; refuz cu motiv; numai administratorul aprobă; schimbarea condițiilor → reverificare cu prețurile păstrate; 90 de zile ca excepție motivată; stările contabilei; export cu coduri exacte; IBAN; limită de expunere |
| `PortalIsolationTest` | Două firme cu condiții diferite; o firmă nu vede nimic din cealaltă; două puncte sub același IDNO; responsabilul nu poate comanda pentru alt punct nici cu identificator modificat |
| `OnecExchangeTest` | Idempotență, timeout cu reconciliere, reîncercări, eroare de mapare, stoc fără dublă scădere, facturare parțială, plată, stornare |
| `UpdaterTest` | Semnătură, fișier alterat, căi interzise, revenire automată, restaurare |
| `AgentFieldTest` | Agentul vede numai firmele sale; vizită cu oră și coordonate, fără duplicat la retrimitere; fără GPS cere locație declarată și motiv; poze private; duplicate și sucursale la client nou; comanda agentului la prețul firmei și prin aprobare; comanda trimisă offline se reverifică; sarcina de apel cu 2 zile înainte, o singură dată, închisă la încasare/stornare; butonul de apel; poze mașină vineri 17:00 / luni 09:00 fără notificări duble; contract pe versiuni; cerere de condiții cu vizită și contract; ciclul standului |
| `RadarTest` | Import din fișier cu duplicate, sucursale, rânduri invalide și reimport fără dubluri; nicio comunicare către firme; scor explicabil; aprobarea creează o singură sarcină de vizită; acoperire pe raioane |

Verificat manual în browser: paginile magazinului (desktop și telefon), toate ecranele panoului pentru administrator și contabilă, aprobarea condițiilor din interfață, setările (refuzul activării transferului fără date, IBAN greșit), portalul B2B pe telefon, instalarea din arhivă și actualizarea 0.1.0 → 0.1.1 cu restaurare.

## Gata și testabil

Magazin și checkout · importator reluabil cu simulare și raport · panou de administrare · livrare și preț printr-un singur serviciu de calcul · portal B2B · aprobări · coada contabilei cu export ·
contract 1C + adaptor simulat + jurnal · instalator · arhivă instalabilă · actualizare semnată cu revenire · cron unic.

## Parțial (există, dar nu este complet)

- **Căutare:** cod, denumire cu/fără diacritice, dimensiuni; filtre numai după marcă și preț, pentru că sursa nu are atribute pe variații.
- **Traduceri:** numai formularul de parteneriat (RO/RU); traducerile administrabile ale catalogului nu există.
- **2FA:** obligatoriu la panou (TOTP), neverificat cu un telefon real în această sesiune.
- **Copii de siguranță:** la cerere și la actualizare; fără programare automată și fără trimitere în afara serverului.
- **Documente private:** pozele și contractele se păstrează în afara zonei publice și se deschid numai după verificarea drepturilor (tip și mărime validate la încărcare). Nu există scanare antivirus.

## Etapa 3: ce este construit și verificat (0.2.0)

Verificat în browser pe ecran de telefon, cu contul demonstrativ de agent: toate ecranele, vizită cu coordonate (locație simulată de browser), vizită salvată cu rețeaua oprită și trimisă singură la revenire, comandă pentru SKU 119MSTCLD160 ajunsă în „Așteaptă aprobare”. În panou: importul unui CSV în Radar din interfață și fereastra de scor.

- **Aplicația agentului** (`/agent/`): Astăzi, clienți, fișa clientului, scanare de zonă, client nou, vizită, comandă, apel de scadență, mașină, contracte, standuri.
- **Reguli în cron:** apeluri de scadență și poze mașină.
- **Panou → „Teren și Radar”:** prospecți (import CSV/XLSX, scor, alocare, respingere), acoperire, vizite, sarcini, poze mașini (aprobare / refuz motivat), standuri, modele de stand, contracte.

### Limite reale ale etapei 3

- **Nu a fost încercată pe un telefon real.** GPS-ul, camera și comportamentul fără semnal au fost verificate numai în browserul de test.
- **Fără semnal:** funcționează pentru o pagină deja deschisă (vizită, client nou, comandă). Aplicația nu se poate *deschide* fără semnal și pozele nu se păstrează offline.
- **Hartă:** nu există. Zona și traseul sunt liste. O hartă cere alegerea unui furnizor.
- **Traseu propus:** grupare pe raion și localitate, fără distanțe și fără ordine optimă.
- **Apel:** se înregistrează numai apăsarea butonului și rezultatul ales de agent. Durata și conectarea cer integrare telefonică.
- **Standuri:** fără cod QR, fără sortiment pe articole (text liber), fără raport pe stand. Catalogul de modele are un singur exemplu demonstrativ; fotografiile modelelor nu se pot încărca încă.
- **Radar:** numai fișiere proprii și prospecți adăugați de agenți. Niciun conector extern. Scorul este o regulă fixă. „Proximitatea traseului” înseamnă doar „există clienți în aceeași localitate / raion”.
- **Legarea prospect → firmă** (pentru parcurs) nu are încă buton; se face numai din baza de date.
- **2FA pentru agenți:** agentul intră prin autentificarea magazinului, fără al doilea factor. 2FA este obligatoriu numai în panou (administrator, contabilă).
- **Notificările** (vineri/luni) sunt e-mailuri puse în coadă; în staging nu se expediază. Nu există notificări push.

## Neînceput

Asistentul AI · tabloul de bord al directorului · promoții · traduceri administrabile · adaptorul 1C real · copii de siguranță programate.

**Scos din proiect prin decizia beneficiarului (10.12.2026):** migrarea clienților și a comenzilor de pe situl vechi.

## Date de probă

`php artisan argento:demo --password=<parolă>` (numai în staging) creează: administrator, contabilă, agent, client retail, două firme fictive cu două puncte fiecare
(una cu condiții aprobate, una cu cerere în așteptare) și trei comenzi (una nouă, una cu ofertă de transport, una de aprobat). Pentru teren: agentul are mașina `DEMO 001`, trei prospecți (unul alocat), o factură scadentă peste două zile (cu sarcina de apel) și o sarcină de la administrator.

## Prima pagină nouă (0.2.1)

Construit și verificat în browser (calculator 1366 px și telefon 390 px, fără erori JavaScript):

- **Slider** cu patru imagini din biblioteca sitului vechi (`public/media/slider/`): derulare automată cu bară de progres, etichete pe care se poate apăsa, săgeți, glisare cu degetul, săgețile tastaturii, buton de pauză. Se oprește singur când cursorul sau focusul este pe el și când utilizatorul a cerut mișcare redusă în sistem.
- **Configurator de dimensiuni**: tip, diametru, lungime; desenul piesei se schimbă odată cu valorile, iar dedesubt apar variantele din catalog cu cod, preț de listă și buton de adăugare în coș. Datele vin din `/configurator/dimensiuni.json`.
- **Categorii cu imagine** și titluri cu fontul Barlow Condensed (găzduit local, licență OFL în `public/fonts/`).
- Blocurile se editează din panou: Conținut → Blocuri homepage (imagini, texte, butoane, ordine).

Limite reale:

- Configuratorul cuprinde doar variantele la care diametrul și lungimea se pot citi din datele migrate: 660 din 2.011 variante (58 de produse). Restul produselor se găsesc prin căutare și catalog.
- Desenul este o schiță orientativă (șurub, bolț, burghiu sau bară simplă), aleasă după denumirea produsului; nu este desenul tehnic al producătorului. Grosimea are un minim ca să rămână lizibilă, deci nu este la scară.
- Configuratorul arată prețul de listă; prețul contractual B2B apare pe pagina produsului și în coș.
- Indexul se reface la cel mult 10 minute după o schimbare de preț.
- Nu a fost testat pe un telefon real, doar în emularea browserului.

## Direcția „magazin mare de bricolaj” (0.3.0)

Structura magazinului a fost dusă spre modelul marilor magazine de bricolaj, păstrând identitatea Argento (negru, galben, logo, fotografii proprii). Nu s-a copiat nimic din aspectul, textele sau imaginile altui magazin.

Construit și verificat în browser (1366 px și 390 px, fără erori JavaScript):

- **Antet nou**: buton „Toate produsele” cu meniu complet (categorii principale în stânga, subcategorii cu imagine în dreapta; pe telefon, ecran întreg cu pas înapoi), căutare lată cu **sugestii pe măsură ce scrii** (categorii, produse cu imagine și preț de listă, număr total de rezultate), cont și coș cu pictograme.
- **Prima pagină**: slider, bandă de servicii (tarifele vin din regulile de livrare, nu sunt scrise de mână), categorii cu imagine, șir „Produse noi în catalog” cu săgeți, configurator, mărci.
- **Carduri de produs**: preț mare, buton „Adaugă în coș” direct din listă la produsele cu o singură variantă (adaugă cantitatea minimă), „Alege varianta” la celelalte.
- **Pagina de categorie**: subcategorii ca plăci cu imagine, filtrele active afișate deasupra listei.

Limite reale:

- Sugestiile arată prețul de listă, nu prețul contractual B2B.
- Nu se afișează „în stoc”: stocul vine din 1C, iar legătura reală cu 1C nu este făcută.
- „Produse noi” înseamnă ultimele produse adăugate în baza de date, nu o selecție comercială.
- Pagina de produs, coșul și finalizarea comenzii au primit doar fontul nou de titlu; nu au fost reproiectate.
- Unele filtre din categorii au denumiri ciudate (de exemplu „3,5×25”), pentru că așa sunt atributele în datele migrate.

## Import automat al catalogului și trecerea pe live din panou (0.3.1)

- La instalare sau la actualizare, dacă magazinul nu are niciun produs, catalogul se importă singur din instantaneul livrat în pachet, iar imaginile din `public/media` sunt marcate valide fără nicio descărcare. Dacă magazinul are deja produse, nu se schimbă nimic.
- *Sistem → Stare, copii și actualizare* arată numărul de produse și de imagini valide și are butonul **Treci situl pe live** (cu confirmare) și **Revino la modul de probă**. Comutatorul are prioritate față de `ARGENTO_STAGING` din `.env`.
- Pe live, dacă în `.env` nu sunt date SMTP, e-mailurile pleacă prin serviciul de e-mail al găzduirii (sendmail), cu expeditorul din datele firmei.

Verificat la 18.12.2026: actualizarea semnată 0.3.0 → 0.3.1 aplicată pe o instalare 0.3.0 cu baza goală și rețeaua tăiată: 9 secunde, 533 de produse, 723 de imagini valide (9 lipsă și pe situl vechi), produsul de probă 119MSTCLD160 se deschide; după comutarea pe live dispar banda de probă și `Disallow: /`.

Neverificat: livrarea reală a e-mailurilor prin sendmail pe găzduirea clientului (depinde de setările SPF/DKIM ale domeniului) și aplicarea actualizării pe cPanel-ul real.

## SMTP, asistent de chat, prospectare AI, email marketing, acces Portal B2B (0.4.0)

Ce s-a adăugat:

- **Acces Portal B2B**: buton în antet pe toate paginile, legătură în bara de categorii și o bandă pe prima pagină („Acces Portal B2B”). Un vizitator neautentificat ajunge la autentificare, apoi în portal.
- **Setări email (SMTP)**: pagină în panou (Sistem → Setări email). Gazdă, port, criptare, utilizator, parolă, expeditor, mărimea tranșei de campanie. Parola este criptată cu cheia aplicației, nu se afișează înapoi și nu intră în jurnal. Buton „Trimite email de probă”, care arată răspunsul serverului.
- **Asistent de chat pe site**: fereastră pe toate paginile magazinului. Răspunde prin Claude API, din date citite pe server: căutare în catalog, detalii de produs cu variante și prețuri de listă, paginile de informații, regulile de livrare și plată, datele firmei, cum se intră în Portalul B2B. Nu are unelte pentru comenzi, facturi, credit sau condiții B2B. Plafon zilnic de mesaje, limită pe minut, jurnal al conversațiilor în panou (Sistem → Asistent AI).
- **Prospectare B2B cu AI** (Teren și Radar → Radar — prospectare AI): AI caută pe web firme dintr-un raion și un sector și le salvează în Radar. Se poate porni pentru toată țara: 36 de raioane și municipii (fără regiunea transnistreană, care se poate alege separat) × sectoarele bifate. Căutările rulează din cron, câte una la 5 minute. Serverul acceptă o firmă doar cu denumire și cu adresa paginii-sursă; refuză duplicatele (denumire în raion, telefon, adresă, IDNO). Firmele intră ca neverificate și au buton „Verificat” și „Sursa”.
- **Email marketing pe segmente** (grupul Marketing): contacte cu segment (retail, firme de construcții, acoperișuri, magazine și feronerii, ateliere și producători, instalații, altele), temei și sursă; abonare din subsolul site-ului cu confirmare prin email; import CSV; adăugarea clienților din magazin; adăugarea unui prospect din Radar de către un om, cu temeiul ales. Campanii pe segmente, cu probă, pornire, pauză și trimitere în tranșe din cron. Fiecare email are datele firmei, motivul pentru care a fost primit și legătură de dezabonare (și antet `List-Unsubscribe`); un dezabonat nu mai poate fi readăugat prin import.
- Reparat: limitele de cereri pe minut ale rutelor publice foloseau un singur contor pe adresă IP, așa că tastarea în căutare consuma și limita de autentificare. Fiecare rută are acum contorul ei.

Verificat la 18.12.2026:

- 97 de teste automate trec (10 noi). Testele noi acoperă: butonul de portal, aplicarea setărilor SMTP și criptarea parolei, abonarea cu confirmare și dezabonarea, campania care pleacă doar către contactele active din segmentele alese și deloc în staging, chatul cu unealtă executată pe server, eșecul API și plafonul zilnic, prospectarea (firmă fără sursă respinsă, duplicat respins, nimic trimis), accesul la paginile din panou.
- În browser, la 1366 px și 390 px: prima pagină, banda de portal, formularul de abonare, fereastra de chat (deschidere, trimitere, închidere cu Esc, fără erori JavaScript, fără derulare orizontală). Un răspuns care conține HTML este afișat ca text; devin legături doar adresele interne.
- În panou, cu utilizatorul administrator: cele cinci pagini noi se deschid; salvarea SMTP și AI; punerea în coadă a 36 de căutări pentru toată țara.
- Cererile către Claude API ajung la serverul Anthropic din mediul de lucru: cu o cheie falsă răspunsul a fost „401 invalid x-api-key”, tratat corect (chatul afișează mesajul de rezervă cu telefonul, căutarea rămâne în coadă cu eroarea afișată).

Neverificat, din lipsa datelor reale:

- **Niciun răspuns real al asistentului și nicio căutare reală de prospecți.** Nu există o cheie Claude API în mediul de lucru. Răspunsurile din teste sunt simulate. Calitatea răspunsurilor, a firmelor găsite și costul pe conversație și pe căutare se pot măsura doar după ce se salvează o cheie reală.
- **Nicio livrare reală de email prin SMTP.** Setările se aplică, dar nu a fost trimis niciun mesaj printr-un server SMTP real; proba se face din panou, pe găzduire.
- Limita de emailuri pe oră a găzduirii nu este cunoscută; tranșa implicită este 40 la 5 minute.

Limite cunoscute:

- Chatul nu afișează răspunsul cuvânt cu cuvânt; răspunsul apare întreg după câteva secunde.
- Chatul nu vede stocul și nu vede comenzile; pentru ele îndrumă către telefon sau cont.
- Prospectarea depinde de ce este publicat pe web. Pentru raioane mici poate găsi puține firme sau niciuna. Datele pot fi vechi: de aceea intră ca neverificate.
- Întrebările scrise în chat sunt trimise către Anthropic pentru a primi răspunsul și sunt păstrate 90 de zile în jurnalul din panou. Politica de confidențialitate a site-ului trebuie completată cu această mențiune înainte de activarea chatului.
- Campaniile nu măsoară deschideri și clicuri. Se văd doar trimise și eșuate.
- Adresele respinse de serverul destinatarului (bounce) nu sunt marcate automat; se dezabonează manual.
- Temeiul „adresă publică de firmă” pentru primul contact B2B este o alegere a operatorului. Înainte de prima campanie către firme care nu sunt clienți, conformitatea cu legislația din Republica Moldova privind comunicările comerciale și datele personale trebuie confirmată de un jurist; aplicația doar înregistrează temeiul și asigură dezabonarea.

## Vizibilitate în toată Moldova: SEO local și asistenți AI (0.5.0)

Cererea a fost înțeleasă ca SEO local (să fim găsiți din orice raion) plus vizibilitate în asistenții AI (ChatGPT, Claude, Perplexity, Google AI), pentru persoane fizice și pentru firme.

Construit și verificat (teste automate + browser la 1366 și 390 px):

- 35 de pagini de livrare, câte una pentru municipiile Chișinău și Bălți, cele 32 de raioane și UTA Găgăuzia, fiecare în română (`/livrare/{raion}/`) și în rusă (`/ru/dostavka/{raion}/`), legate între ele prin `hreflang`.
- Pagina centrală `/livrare-in-moldova/` și `/ru/dostavka/`, cu legătură din subsol și din pagina „Livrare și plată”.
- Condițiile de livrare de pe fiecare pagină vin din regulile reale ale magazinului: tarif fix numai unde raionul are localități într-o zonă de livrare; în rest „ofertă de transport”. Un test verifică faptul că un raion fără zonă nu afișează niciun tarif.
- Fiecare pagină are un bloc pentru persoane fizice și unul pentru firme (parteneriat, Portal B2B), categorii, produse, întrebări frecvente.
- Date structurate: `FAQPage` și `Service` cu `areaServed` pe paginile locale; `areaServed: Moldova` pe prima pagină.
- `sitemap-livrare.xml` inclus în harta site-ului; `robots.txt` numește explicit roboții asistenților AI (GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, PerplexityBot, Google-Extended), cu aceleași zone private interzise.
- `/llms.txt`: rezumat în text simplu pentru asistenții AI (cine suntem, livrare, contact, categorii), generat din setări.
- Panou → Marketing → „SEO local și AI”: codurile de verificare Google Search Console și Bing, notă proprie și publicare/ascundere pe fiecare raion, lista pașilor din afara site-ului.

### Limite reale

- Nimeni nu poate garanta o poziție în Google sau apariția într-un răspuns AI. Paginile noi sunt indexate de obicei în câteva săptămâni, iar efectul se vede în luni.
- În staging totul este blocat în `robots.txt`; nimic din toate acestea nu este vizibil motoarelor de căutare până la punerea în producție.
- Nu s-a verificat nimic cu Google Search Console, Bing sau un asistent AI real: cer site-ul live și conturile firmei.
- Profilul de companie Google (Google Maps), cel mai important factor pentru căutările „lângă mine”, se creează de către firmă; nu se poate face din aplicație.
- Lista orașelor din fiecare raion vine din geografia generală, nu dintr-o listă de localități confirmată de Argento. Textele rusești nu au fost revăzute de un vorbitor nativ.
- Bender și localitățile din stânga Nistrului nu au pagini: nu există o confirmare că se livrează acolo.
- Textul paginilor este același șablon pentru toate raioanele; fără note proprii (zile de livrare, agent local), Google le poate considera prea asemănătoare și poate indexa doar o parte.

## Contact rapid, cereri de ofertă, pagina „Calitate”, tablou de vânzări (0.6.0)

Construit și verificat (teste automate + browser la 1366 și 390 px):

- **Contact rapid**: buton fix în colțul paginii, cu „Solicită o ofertă”, WhatsApp (+373 61206767), telefon și, când sunt setate, Facebook, Instagram și asistentul de chat. Un canal fără adresă confirmată nu apare.
- **Solicită o ofertă**: formular scurt (produse și cantități, nume, telefon; opțional firmă și email), din buton, din pagina `/solicita-oferta/` și din pagina fiecărui produs. Tip „ofertă de preț” sau „mostre pentru firmă”. Cererile ajung în Panou → Comenzi → Cereri de ofertă, cu stare, responsabil și notă; echipa primește email (în staging emailul este doar înregistrat).
- **Pagina „Calitate”** (`/calitate/`): argumentele firmei plus un ghid „cum verificați singuri un conector”. Este ciornă, vizibilă doar administratorului, și nu poate fi publicată cât timp mai conține texte marcate „[de completat”.
- **Tablou de vânzări** (Panou → Comenzi): vânzări și comenzi pe 7/30/90/365 de zile, comparație cu perioada anterioară, firme față de persoane fizice, pe raioane, pe agent (firme, vizite, comenzi luate, vânzări), cele mai vândute produse și firmele aprobate care nu au mai comandat de peste 30 de zile.
- **Portal B2B**: „Comandați de obicei” (produsele comandate cel mai des de firma respectivă) și un anunț când a trecut intervalul obișnuit dintre comenzi.

### Limite reale

- **Facebook și Instagram nu apar încă**: nu am adresele exacte ale paginilor „Argento Moldova” și nu le-am ghicit. Se lipesc în Panou → Marketing → Contact rapid.
- **Pagina „Calitate” nu este publică.** Grosimea tablei, tipul zincării, gamele fabricate în România și denumirea certificatului trebuie completate de firmă. „EUR.1” este un certificat vamal de origine, nu unul de calitate: îl puteți invoca pentru origine, dar pentru calitate trebuie numit documentul corect (de exemplu declarația de performanță).
- Pagina nu compară cu un concurent numit. Reclama comparativă trebuie să poată fi dovedită; de aceea pagina arată clientului ce să măsoare singur.
- **Marja pe produs lipsește** din tablou: aplicația nu are prețuri de achiziție (pot veni din 1C).
- **Nu se trimit emailuri automate de reamintire** către firme; lista „nu au mai comandat” este pentru agent și patron, iar anunțul apare doar în portal.
- **Programul de fidelitate cu reduceri la volum nu este pornit**: pragurile 20.000 / 50.000 / 100.000 MDL există, dar procentele sunt o decizie comercială încă nedată.
- Campaniile de email despre calitate nu sunt scrise: au nevoie de fotografii reale și de datele confirmate de mai sus.
- Legătura dintre butonul de contact și asistentul de chat nu a fost probată în browser, pentru că asistentul cere o cheie AI reală. WhatsApp a fost verificat doar ca legătură corectă, nu printr-un mesaj real.
- Cifrele din tablou vin din comenzile plasate pe site, în portal și de agent. Vânzările făcute numai în 1C nu apar.

## Starea cron-ului în panou (0.6.1)

Panou → Sistem arată acum când a rulat ultima dată cron-ul, de unde (cPanel sau buton), câte sarcini și ce erori au fost, plus comanda completă pentru cPanel, cu calea către PHP și cu jurnal în `storage/logs/cron.log`. Butonul „Rulează sarcinile acum” execută o dată aceleași sarcini. Înainte, panoul afișa doar „nicio rulare în curs”, din care nu se putea ști dacă sarcina din cPanel pornește.

Limită: calea către PHP din comanda afișată este cea a PHP-ului care servește site-ul; pe unele găzduiri varianta pentru linia de comandă are altă cale. Nu a fost verificat pe serverul real.

## Asortiment după lista de stoc din Republica Moldova (0.6.2)

Lista de stoc primită pe 22.12.2026 are 1.227 de coduri. Comparată cu site-ul (533 de produse, 2.011 variante):

- 933 de coduri există pe site: 828 cu același cod, 105 prin codul pentru Moldova (373 în locul primelor trei cifre, de exemplu 373946 000 = 103946 000);
- 1.077 de variante de pe site nu sunt în listă: 305 produse întregi și variante din alte 84 de produse;
- 294 de coduri din stoc nu au pagină pe site.

Panou → Catalog → „Asortiment din stoc” arată comparația și, la „Aplică lista pe site”, scoate tot ce nu este în listă. Se poate încărca o listă nouă (Excel sau CSV) oricând.

Verificat pe copia locală: după aplicare rămân 228 de produse publicate cu 934 de variante; produsele scoase dau 404, nu apar în căutare, în harta site-ului și nu pot fi puse în coș; 9 categorii rămase goale sunt ascunse; anularea readuce exact ce s-a scos.

### Limite reale

- **Nimic nu este șters fizic.** Variantele sunt dezactivate și produsele arhivate, ca să rămână întregi comenzile vechi și ca operația să poată fi anulată. Pentru vizitator efectul este același cu ștergerea.
- Pe serverul firmei lista **nu este aplicată încă**: se aplică din panou, după instalarea actualizării.
- Cele 294 de coduri fără pagină nu au fost adăugate: lista nu conține prețuri, descrieri sau fotografii.
- 35 de coduri cu 373 nu au un corespondent unic pe site (de exemplu 373180 025Z/1.5) și sunt între cele 294.
- Cantitățile din listă nu au fost încărcate ca stoc: stocul vine din 1C.
- Codul afișat pe site rămâne cel vechi (103…), nu cel cu 373. Căutarea după codul cu 373 deschide articolul corect.

## Lista de stoc aplicată automat și pagini legale pentru Argento Metal SRL (0.6.3)

- **Lista de stoc se aplică singură la instalarea actualizării**, o singură dată: pe site rămân doar articolele din lista din 22.12.2026. Dacă lista nu se potrivește cu magazinul (sub 10% din variante), nu se schimbă nimic. Se poate anula din Catalog → Asortiment din stoc.
- **Termeni și condiții, Politica de confidențialitate, Politica de cookie** au fost rescrise pentru Argento Metal SRL și Republica Moldova. Textele vechi erau ale site-ului maistor.ro (SC Euro Narcis SRL, legislația din România). Denumirea, IDNO-ul, adresa, telefonul și emailul se completează din Setări → Firmă.
- Politica de cookie descrie exact cookie-urile pe care le pune site-ul (coș, sesiune, protecția formularelor, „ține-mă minte”). Site-ul nu are cookie-uri de analiză sau de publicitate.
- Pagina „Formularele de colectare de date” (o notă internă a vechiului site) și articolele de blog care vorbesc în numele „Maistor” sunt ascunse până la rescriere. Pe copia locală asta înseamnă 7 din 8 articole.
- La o instalare nouă, importul catalogului folosește de la început textele Argento.

### Limite reale

- **Textele legale nu au fost verificate de un jurist.** Sunt marcate „de revizuit” în panou. Trebuie confirmate în special: termenul și costul returnării, garanția, durata de păstrare a datelor și temeiul pentru emailurile către firme.
- **IDNO-ul lipsește** din Setări → Firmă, deci nu apare în texte. Nu apar nici contul bancar și programul de lucru.
- Adresa din texte este cea a depozitului din setări; dacă sediul juridic este altul, trebuie corectat în Setări → Firmă.
- Paginile „Despre noi” și „Suport clienți” rămân nepublicate (aveau text comercial vechi); site-ul folosește paginile proprii construite în platformă.

## Adresa de email a clientului în aplicația agentului (0.6.4)

- **Client nou**: câmp „Adresă de email” (opțional) în formularul de prospect.
- **Client existent**: pe pagina clientului, câmp cu buton „Salvează”; agentul poate nota, corecta sau șterge adresa numai la clienții din portofoliul său.
- **Vizită**: câmp „Adresa de email a clientului”, precompletat cu adresa cunoscută; o adresă nouă se salvează la client sau la prospect, iar câmpul gol nu șterge nimic.
- Fiecare schimbare se înregistrează în jurnalul de audit. Adresa notată de agent nu abonează clientul la emailuri comerciale.

## Imagini la toate categoriile (0.6.5)

- O categorie sau subcategorie fără imagine (ori cu imaginea nedescărcată) primește fotografia unui produs publicat din ea sau din subcategoriile ei. Se preferă o fotografie nefolosită de altă categorie.
- Se aplică la instalarea actualizării și apoi la fiecare rulare a sarcinilor programate, deci și categoriile noi se completează singure.
- O imagine bună, pusă de administrator, nu se schimbă. O categorie fără niciun produs publicat cu fotografie rămâne cu desenul implicit.

## Mănuși GEBOL din stoc, preluate de pe maistor.ro (0.6.6)

- Adăugate **19 produse cu 50 de coduri**: mănușile GEBOL care sunt în lista de stoc din 22.12.2026, dar nu aveau pagină pe argento.md. Denumirea, descrierea și fotografiile (57, livrate cu actualizarea și copiate la instalare în public/media/ro) sunt cele de pe maistor.ro din 22.12.2026.
- **Preț = prețul de pe maistor.ro în lei românești × 4**, în MDL (ex.: 21,90 lei → 87,60 MDL). Cantitatea minimă și multiplul sunt cele de pe maistor.ro (de regulă 12 perechi).
- Sunt incluse numai mărimile din lista de stoc. Tabelul tehnic arată mărimea, codul, acoperirea și ambalarea.
- Se adaugă o singură dată, la instalare; după aceea prețurile și textele se administrează din panou și nu mai sunt suprascrise.
- Corecturi de denumire față de sursă, după lista de stoc: „un fit comfort” → Uni Fit Comfort, „upcycled gip” → Upcycled Grip, „microrelax” → Microflex.

### Limite reale

- **4 coduri GEBOL din stoc nu există pe maistor.ro** și nu au fost adăugate: 709243G_SB și 709244G_SB (Nanoflex gri), 729513_09 și 729513_10 (Wet Guard albastru).
- Prețurile sunt o conversie fixă ×4, nu un curs valutar; nu se actualizează singure când se schimbă prețul pe maistor.ro.
- Cantitățile din stoc nu sunt încărcate: produsele apar „în stoc”, fără număr de bucăți.
- Legătura „Fișă tehnică” din descriere duce la PDF-ul găzduit pe maistor.ro.

## Limita de încărcare a actualizărilor (0.6.6 și 0.6.7)

- Pagina Sistem refuza arhivele de peste 12 MB („validation max file”): era limita implicită a componentei de încărcare. A fost ridicată la 200 MB. Rămâne valabilă limita de încărcare a serverului (PHP), dacă este mai mică.
- Din acest motiv actualizarea GEBOL a fost livrată în două fișiere sub 12 MB: 0.6.6 (produsele și o parte din fotografii) și 0.6.7 (restul fotografiilor).

## Resetarea autentificării în doi pași (0.6.8)

- În **Utilizatori**, administratorul are butonul „Resetează 2FA” (în listă și în pagina de editare), vizibil doar la utilizatorii care au 2FA configurat. Șterge cheia și codurile de rezervă; la următoarea intrare în panou utilizatorul scanează un cod QR nou. Parola nu se schimbă. Acțiunea apare în jurnalul de audit.
- Limită: un administrator care și-a pierdut el însuși telefonul are nevoie de alt administrator ca să i-o reseteze.

## Panoul de control (0.6.9)

- Prima pagină a panoului era goală (doar titlul). Acum arată: ce este de rezolvat acum (comenzi noi, oferte de transport, aprobări B2B, contabilitate, cereri de ofertă și de parteneriat, firme în așteptare, emailuri eșuate), vânzările de azi, din ultimele 7 și 30 de zile, ultimele 8 comenzi și, pentru administrator, starea sistemului (versiune, mod de probă sau live, ultima rulare a sarcinilor programate).
- Vânzările sunt valoarea mărfii, fără transport și fără comenzile anulate sau refuzate, la fel ca în Tabloul de vânzări.
