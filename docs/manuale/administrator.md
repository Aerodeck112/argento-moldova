# Manual scurt · Administrator Argento

Intrare: `/admin` (e-mail, parolă, cod din aplicația de autentificare).

**Comenzi.** Filele arată ce așteaptă o decizie: *De aprobat* (comenzi B2B la termen), *Ofertă transport* (localități fără tarif), *Noi*.
În comandă vedeți clientul, livrarea cu explicația tarifului, fiecare articol cu prețul de listă, prețul aplicat și motivul lui.
- *Aprobă comanda* / *Refuză* (refuzul cere motiv, pe care îl vede clientul; stocul rezervat se eliberează).
- *Trimite oferta de transport*: clientul primește costul și trebuie să îl accepte; abia apoi comanda devine fermă.
- *Schimbă starea*: sunt oferite numai trecerile permise. O comandă care are deja document în 1C nu se anulează din platformă.

**Firme.** O firmă = un IDNO; magazinele ei sunt *Puncte de vânzare*. Aprobarea clientului, a condițiilor și a comenzilor sunt decizii separate.
*Condiții comerciale*: *Propune condiții noi* (termen, valabilitate, discount pe categorii, excepții pe articol) → *Trimite spre aprobare* → *Aprobă / Cere modificări / Refuză*.
La decizie vedeți condițiile actuale lângă cele cerute, expunerea (facturi neîncasate + comenzi nefacturate), limita, justificarea și comenzile afectate.
90 de zile se aprobă numai cu motivare. Când aprobați condiții noi, comenzile confirmate și neexpediate ale firmei revin la *De aprobat*.

**Catalog.** *Produse* → variantele sunt articolele vândute (cod, unitate, preț, cantitate minimă, pas). Sub câmpurile de preț și stoc scrie dacă sunt controlate de 1C și când s-au sincronizat ultima dată.
*Previzualizare în magazin* deschide pagina publică. Importul: *Sistem → Importuri catalog* (întâi *Simulare*, apoi *Importă*; *Raport CSV* pentru diferențe și avertismente).

**Livrare și plată.** *Zone și tarife*, *Localități* (o localitate are o singură zonă, deci un singur tarif; fără zonă = ofertă de transport).
*Setări comerciale*: pragul de transport gratuit și regula la valoarea exactă, pragurile angro (nu pot fi activate cu procente goale), politica pentru stoc vechi, datele firmei.
Orice modificare de livrare publică o versiune nouă de reguli; comenzile vechi păstrează versiunea lor.

**Conținut.** Pagini, meniuri, blocuri homepage, redirecționări 301, șabloane de notificări.

**Sistem.** Utilizatori și roluri · *Jurnal de modificări* (cine, ce, valoare veche și nouă) · *E-mailuri trimise* · *Stare, copii și actualizare*.

Ce nu există încă în panou: promoții, traduceri administrabile, Radar, repartizarea agenților.

## Prima pagină: slider și configurator

Conținut → Blocuri homepage.

- **Slider cu imagini**: deschideți blocul și, la fiecare imagine, completați titlul, textul, textul și adresa butonului și eticheta scurtă din bara de jos. Imaginea recomandată are 1920×900 px și sub 400 KB (JPG, PNG sau WebP, maximum 2 MB). „Partea importantă a imaginii” spune ce rămâne vizibil pe telefon. Ordinea se schimbă trăgând de săgețile din stânga. Se acceptă între 1 și 8 imagini.
- **Configurator de dimensiuni**: se pot schimba titlul și textul. Lista de dimensiuni se construiește singură din variantele active cu preț.
- Poziția fiecărui bloc pe pagină se stabilește în câmpul „Poziție”; un bloc se ascunde cu „Activ”.

## Setări email (SMTP)

Sistem → **Setări email (SMTP)**.

1. Completați gazda, portul, criptarea, utilizatorul și parola contului de email. În cPanel le găsiți la Email Accounts → Connect Devices. De obicei: gazda `mail.domeniul-dvs.md`, portul 465, SSL/TLS.
2. Completați adresa și numele expeditorului. Folosiți o adresă a domeniului site-ului.
3. Apăsați **Salvează setările**, apoi **Trimite email de probă**. Dacă serverul refuză, mesajul lui apare în notificare.

Dacă lăsați gazda necompletată, emailurile pleacă prin serviciul de email al găzduirii. Cât timp site-ul este în staging, emailurile către clienți nu pleacă; doar proba de pe această pagină pleacă.

## Asistentul de chat și cheia AI

Sistem → **Asistent AI**.

1. Creați un cont în Claude Console (platform.claude.com), adăugați o metodă de plată și creați o cheie API. Consumul se plătește direct către Anthropic.
2. Lipiți cheia în câmpul „Cheie API” și salvați. Cheia nu se mai afișează după salvare.
3. Bifați „Chat activ pe site”. Fereastra apare în colțul din dreapta jos al magazinului.

„Limită de mesaje pe zi” este plafonul de cost: după atingerea lui, asistentul îndrumă vizitatorii către telefon. În josul paginii vedeți ultimele conversații și consumul din ultimele 30 de zile. Citiți-le din când în când: dacă asistentul răspunde greșit la o întrebare frecventă, completați informația în pagina de pe site din care ar trebui să o afle (Conținut → Pagini) sau în Setări comerciale.

Asistentul știe: produsele, variantele și prețurile de listă, categoriile și brandurile, regulile de livrare și plată, datele firmei, paginile de informații, cum se intră în Portalul B2B și cum se cere parteneriatul. Nu știe: stocul, comenzile, facturile, prețurile și condițiile firmelor partenere.

## Prospectare B2B cu AI

Teren și Radar → **Radar — prospectare AI**. Trebuie activată întâi în Sistem → Asistent AI.

1. Apăsați **Caută firme cu AI**.
2. Alegeți raioanele sau bifați „Toată Republica Moldova”, apoi bifați ce firme căutați (construcții, acoperișuri, magazine și altele).
3. Opțional, scrieți o indicație (de exemplu „doar firme cu depozit propriu”).
4. Apăsați **Pune în coadă**. Căutările rulează pe rând, câte una la 5 minute. Toată țara pentru un sector durează aproximativ 3 ore.

Rezultatele apar în **Radar — prospecți**, cu sursa „AI: căutare web” și starea „neverificat”. Pentru fiecare firmă:

- **Sursa** deschide pagina din care provin datele.
- **Verificat** se apasă după ce ați confruntat datele cu sursa.
- **Alocă agentului** creează sarcina de vizită, ca până acum.
- **În lista de email** adaugă firma în lista de marketing (vezi mai jos). Apare doar dacă firma are email.

Căutarea nu trimite nimic firmelor găsite. AI poate greși sau poate găsi date vechi; nu contactați o firmă înainte de verificare.

## Email marketing

Grupul **Marketing**.

**Contacte email.** Fiecare contact are un segment (retail, firme de construcții, acoperișuri, magazine și feronerii, ateliere și producători, instalații, altele), un temei și o sursă. Contactele intră în listă pe patru căi:

- vizitatorul se abonează din subsolul site-ului și confirmă din email;
- **Importă CSV** (coloane: email, nume, firma, telefon, raion), cu segmentul, temeiul și proveniența listei;
- **Adaugă clienții din magazin**, pentru segmentul retail;
- butonul **În lista de email** de la un prospect din Radar.

Pentru cineva care nu mai vrea emailuri folosiți **Dezabonează**, nu ștergerea: adresa rămâne blocată și nu mai poate fi readăugată prin import.

**Campanii email.**

1. **Campanie nouă**: denumire, subiect, segmentele cărora le trimiteți și mesajul. `{{nume}}` și `{{firma}}` se înlocuiesc cu datele contactului.
2. **Probă**: trimiteți-vă mesajul și citiți-l pe telefon și pe calculator.
3. **Trimite**: campania pleacă în tranșe, la fiecare 5 minute, către contactele active din segmentele alese. **Pauză** oprește tranșele următoare; mesajele deja plecate nu se pot retrage.

Datele firmei, motivul pentru care destinatarul primește mesajul și legătura de dezabonare se adaugă automat la sfârșit. În staging campaniile nu pot fi pornite.

Înainte de prima campanie către firme care nu sunt clienții dumneavoastră, cereți unui jurist să confirme că acest tip de mesaj este permis.

## SEO local și AI (vizibilitate în toată Moldova)

Marketing → **SEO local și AI**.

1. **Verificarea site-ului.** După punerea în producție, adăugați argento.md în Google Search Console și în Bing Webmaster Tools, alegeți verificarea prin „etichetă HTML/meta”, copiați doar codul din `content="…"` și lipiți-l în câmpul potrivit. Salvați, apoi apăsați „Verifică” în Google/Bing și trimiteți harta `https://argento.md/sitemap.xml`.
2. **Pagina unui raion.** Alegeți raionul, scrieți o notă în română și în rusă (de exemplu zilele în care ajunge mașina acolo) și salvați. Nota apare public pe pagina raionului. Scrieți numai lucruri adevărate. Dacă nu livrați într-un raion, debifați „Pagina este publicată”.
3. **Pașii din afara site-ului** sunt enumerați pe aceeași pagină: Profil de companie Google, date identice peste tot, recenzii reale.

Tarifele de pe paginile raioanelor nu se editează aici: vin din Setări → Livrare. Dacă adăugați o localitate într-o zonă cu tarif fix, pagina raionului ei afișează automat tariful.

Rezultatele nu sunt imediate și nu pot fi garantate: indexarea durează de obicei câteva săptămâni.

## Contact rapid și cereri de ofertă

**Marketing → Contact rapid**: numărul de WhatsApp și adresele paginilor de Facebook și Instagram. Lipiți adresa completă (începe cu `https://www.facebook.com/…`, respectiv `https://www.instagram.com/…`). Un câmp gol înseamnă că acel buton nu apare. Telefonul vine din Setări → Firmă.

**Comenzi → Cereri de ofertă**: fiecare cerere trimisă de pe site. Apăsați „Sună” ca să apelați clientul, apoi „Actualizează” ca să treceți starea (Nouă → În lucru → Rezolvată), cine se ocupă și ce s-a discutat. Numărul din meniu arată câte cereri noi așteaptă.

## Pagina „Calitate”

**Conținut → Pagina „Calitate”**. Înlocuiți fiecare text marcat „[de completat …]” cu informația reală, completați tabelul „Date despre produse”, apoi bifați „Pagina este publică”. Cât timp rămâne un marcaj „[de completat”, pagina se salvează doar ca ciornă. Scrieți cifre măsurate și denumirea exactă a documentelor; nu numiți alte firme.

## Tabloul de vânzări

**Comenzi → Tablou de vânzări**. Alegeți perioada sus. „Vânzări” înseamnă valoarea mărfii, fără transport și fără comenzile anulate sau refuzate. Lista „Firme care nu au mai comandat” este lista de sunat a săptămânii: sunt firme aprobate, ordonate după cât au cumpărat până acum.

## Asortiment din stoc

**Catalog → Asortiment din stoc** păstrează pe site doar produsele din lista de stoc.

1. Pagina arată comparația: câte coduri s-au găsit, câte variante și produse ar fi scoase, ce coduri din stoc nu au pagină pe site.
2. „Încarcă altă listă” primește un fișier Excel sau CSV cu „denumire, cod” în prima coloană (exportul din contabilitate) sau doar codul. Încărcarea nu schimbă nimic.
3. „Aplică lista pe site” scoate din magazin tot ce nu este în listă. Trebuie să scrieți APLICA.
4. „Anulează ultima aplicare” readuce exact ce s-a scos.

Codurile care încep cu 373 sunt recunoscute ca fiind același articol cu cel de pe site. Produsele scoase rămân în panou ca „Arhivat” și pot fi republicate individual din Catalog → Produse.

## Paginile legale

**Conținut → Pagini**: „Termeni și condiții”, „Politica de confidențialitate”, „Politica de cookie”. În text apar marcaje precum `[[identificare]]`, `[[contact]]`, `[[email]]`: ele sunt înlocuite la afișare cu datele din **Setări → Firmă**. Completați acolo IDNO-ul și adresa sediului și ele apar automat în toate cele trei pagini. Textele sunt marcate „de revizuit” până le confirmă un jurist.

## Resetarea autentificării în doi pași (2FA)

**Utilizatori** → la utilizatorul respectiv, **Resetează 2FA** → confirmați. Folosiți-o când cineva și-a schimbat sau pierdut telefonul ori nu a terminat configurarea. La următoarea intrare în panou i se cere să scaneze un cod QR nou cu aplicația de autentificare.
