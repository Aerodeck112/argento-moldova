# Etapa 1 · Inventar verificat, dependențe lipsă și decizii comerciale

Data verificării: 10.12.2026. Sursa: interfața publică a magazinului actual (WooCommerce Store API, paginile publice).
Nu am avut acces la exportul privat, la baza de date, la panoul WordPress, la 1C sau la găzduire; tot ce depinde de ele este marcat ca atare.

## 1. Ce există acum pe argento.md (verificat)

| Element | Constatare |
|---|---|
| Platformă | WordPress 7.2, WooCommerce 11.3.1, temă Woodmart, Elementor, „advanced dynamic pricing”, formularul propriu „argento-partner-form” |
| Produse | **533** (252 simple, 281 variabile) |
| Variații | **1.759**; în total **2.011 articole vandabile** (produse simple + variații) |
| Categorii / mărci / etichete | 50 de categorii (8 rădăcină) · 13 mărci · 439 de etichete |
| Mărci (nr. produse) | Euro Narcis 248, FLUX 69, Index 54, MAISTOR 41, KRONUS 34, Comunello 27, PILANA 21, TOX 11, ABUS 8, WKRET-MET 8, SPAX 6, BOHRCRAFT 1, DIAGER 1 |
| Pagini / articole | 20 de pagini, 8 articole de blog |
| Imagini de produs | 671 unice (toate AVIF), 719 fișiere cu tot cu imaginile de categorie |
| Monedă, prețuri | MDL; niciun preț promoțional; toate produsele „în stoc” (stocul nu este gestionat în site) |
| Livrare (pagina veche) | „gratuit peste 4.000 MDL”, card la livrare, livrare expres: **în conflict cu regulile noi**, pagina nu a fost preluată ca publicată |

### Probleme de date găsite în sursă (nu au fost „reparate” prin presupuneri)

| Problemă | Număr | Ce am făcut |
|---|---|---|
| Variațiile nu au atribute WooCommerce; dimensiunea și ambalarea există doar în tabelele din descriere | toate cele 1.759 | Am extras eticheta, cantitatea minimă și ambalarea din tabel, după codul articolului. **93 de variații** nu se regăsesc în niciun tabel: rămân cu codul ca etichetă și apar în raport |
| Articole fără cod (SKU) | 9 produse simple | Importate, vizibile, dar contabilitatea nu le poate prelua în 1C până primesc cod (comanda se oprește la „eroare de mapare”) |
| Variații cu preț 0 | 3 (119MSTDSL060, 119MSTLSK2CR, 1811080140050) | Importate ca nevandabile („preț la cerere”), nu cu prețul altei variante |
| Produse fără marcă / fără categorie | 4 / 2 | Importate așa; în raport |
| Imagini care răspund 404 pe site-ul vechi | 9 fișiere | Listate în raport; produsele au celelalte imagini |
| Imagini în descrieri încărcate de pe maistor.ro | 539 (în tabele) + 14 produse cu imagini externe în text | Coloanele cu poze din tabele au fost eliminate; cele 14 sunt în raport |
| Tabelele din descrieri conțin coloane de preț în RON/EUR | mai multe produse | Coloanele de preț străin sunt ignorate; prețul vine numai din câmpul de preț MDL al variației |

Verificările cerute: **119MSTCLD160** = „Clește cu tăiere laterală”, 160 mm, 123,90 MDL, minimum 6 buc.
**„Disc diamantat segmentat beton”** = produs variabil cu 119MSTDDS125 (125×2×22,23 mm, 83,50 MDL, minimum 5, pas 5) și 119MSTDDS230 (230×2,5×22,23 mm, 272,10 MDL); fiecare variantă are prețul ei, nu intervalul din listare.

## 2. Dependențe care lipsesc (și ce blochează fiecare)

| Am nevoie de | De la cine | Ce blochează | Ce am făcut până atunci |
|---|---|---|---|
| ~~Export autorizat WooCommerce (produse, clienți, comenzi)~~ | Victor | **Închis la 10.12.2026:** beneficiarul a decis că lista de clienți și comenzile vechi nu sunt necesare și nu se păstrează o copie WordPress | Catalogul public este copiat integral. Rămâne neverificat doar dacă existau produse nepublicate (ciorne) pe situl vechi: acestea nu sunt vizibile din exterior |
| Date bancare validate (beneficiar, IDNO, bancă, IBAN) | Contabilitate | Plata prin transfer bancar | Metoda există și este **blocată** până la completare și confirmare |
| Lista localităților din „zona adiacentă” (250 MDL) și validarea listei municipiului | Victor | Tariful de 250 MDL nu se aplică nicăieri încă | Zona există cu tariful ei, fără localități; cele 19 localități ale municipiului sunt o propunere; restul primesc ofertă de transport |
| Procentele pragurilor angro 20.000 / 50.000 / 100.000 MDL | Victor | Discountul de prag | Motorul este implementat și testat; pragurile sunt **inactive** și nu pot fi activate cu procente goale |
| Versiunea 1C, modul de acces (HTTP/OData/fișiere), persoană de contact | Contabilitate / specialist 1C | Conectarea reală | Contractul de schimb + adaptor simulat + jurnal; vezi `04-contract-1c.md` |
| Acces la găzduirea cPanel (versiune PHP, limite, cron) | Victor | Testul pe găzduirea reală | Totul este testat local, pe PHP 8.3 + MariaDB 10.11; arhiva cere PHP ≥ 8.2 |
| Care mărci sunt gama proprie și ce origine are fiecare | Victor | Secțiunea „Gama proprie” și afișarea originii | Nicio marcă nu este bifată, nicio origine nu este afișată |
| Program de lucru, IDNO, coordonate | Victor | Datele structurate LocalBusiness complete | Se publică numai câmpurile completate |
| Cont SMTP | Victor | Expedierea e-mailurilor | În staging e-mailurile se păstrează în panou, marcate „reținut” |

## 3. Decizii comerciale: propunere, alternative, consecințe

Fiecare decizie este un parametru în panou (Setări comerciale), nu cod. Propunerea este cea activă acum.

**D1. Transport gratuit „peste 30.000 MDL”: pragul este strict sau inclusiv?**
- *Propus (activ):* strict. La 30.000,00 MDL se plătește tariful zonei; de la 30.000,01 MDL este gratuit.
- *Alternativă:* inclusiv (≥ 30.000,00).
- *Consecință:* diferența apare numai la suma exactă; contează ca textul de pe site să spună același lucru ca motorul. Ambele variante au teste la limită.

**D2. Baza pragului de transport**
- *Propus:* valoarea mărfii după toate reducerile, fără transport, **cu TVA** (prețurile din site sunt cele afișate clientului).
- *De confirmat cu contabilitatea:* dacă pragul trebuie judecat fără TVA, îl schimbăm într-un singur loc.

**D3. Localități din afara zonelor**
- *Propus:* comanda se înregistrează ca „așteaptă oferta de transport”; devine fermă numai după ce clientul acceptă costul. Nu există tarif implicit.
- *Alternativă:* blocarea comenzii. *Consecință:* se pierd comenzi din raioane; de aceea nu am ales-o.

**D4. Praguri angro la ridicare (20.000 / 50.000 / 100.000 MDL)**
- *Propus:* pe fiecare comandă; pragul inclusiv; se judecă pe valoarea eligibilă **înainte** de discountul de prag (fără recalcul circular); se aplică treapta cea mai mare atinsă; numai la ridicare din depozit și numai firmelor marcate „angro cu ridicare”. Dacă livrarea se schimbă din ridicare în transport, discountul de prag dispare la recalculare.
- *Relația cu discountul din contract:* „se adaugă peste” (activ) sau „cel mai avantajos dintre cele două”. Prima variantă costă marjă la clienții cu contract mare; a doua e mai simplu de explicat. **Decizia este a dvs.**
- *Alternativă separată:* volum cumulat pe perioadă (lună/trimestru). Cere perioadă, tratarea retururilor și o regularizare la sfârșit (notă de credit în 1C). Nu este implementată; o estimez separat dacă o alegeți.
- Procentele rămân necompletate; cu ele goale, pragurile nu pot fi activate.

**D5. Termene de plată** 15/20/30/45/60 de zile; 90 de zile numai ca excepție marcată și aprobată cu motivare. Aprobarea clientului, a condițiilor și a comenzii sunt trei decizii separate.

**D6. Comandă B2B cu plată la termen:** trece prin aprobarea administratorului înainte să ajungă la contabilă. *Alternativă:* aprobare automată sub o limită de expunere. Din versiunea 0.1.1 există limita de expunere pe firmă, care doar **avertizează**; aprobarea automată nu este activată.

**D7. Stoc vechi (1C nu a răspuns de peste 180 de minute):** comanda se acceptă și merge la verificare (*activ*) sau se blochează. Lipsa răspunsului nu înseamnă niciodată stoc zero.

**D8. Etichetele WooCommerce (439 de adrese `/eticheta-produs/…`):** redirecționare 301 către căutarea cu același cuvânt. *Alternativă:* pagini de etichetă indexabile; ar crea sute de pagini subțiri, de aceea nu am ales-o.

**D9. Unitatea de măsură:** site-ul vechi afișează „/ bucată” peste tot. Am păstrat „buc” și cantitatea minimă/pasul din WooCommerce. Unitatea reală (set, cutie, metru) trebuie să vină din 1C.

## 4. Fluxul comercial implementat (ce se întâmplă cu o comandă)

1. **Coș → calcul unic.** Magazinul, portalul B2B și e-mailurile folosesc același serviciu: preț (listă → contract: excepție pe articol > discount pe cea mai specifică categorie > listă → prag angro) și transport (zonă → tarif → prag de gratuitate). Fiecare linie păstrează explicația, iar comanda păstrează versiunea regulilor.
2. **Plasare.** Cheie de idempotență (dublu clic = o singură comandă), rezervare de stoc, e-mail de confirmare.
3. **Stări.** B2C în zonă cu tarif: *Primită → Confirmată → În pregătire → Expediată / Gata de ridicare → Finalizată*. Altă localitate: *Așteaptă oferta de transport → (accept client) → …*. B2B la termen: *Așteaptă aprobare → Confirmată* sau *Refuzată* (cu motiv, stoc eliberat).
4. **Coada contabilei.** *Aprobată → De preluat → Trimisă → Confirmată de 1C → Facturată parțial → Facturată integral*, cu ramura *Eroare de mapare*. Contabila vede codurile exacte, poate exporta CSV/JSON, poate cere corecții.
5. **1C.** Factura, scadența și plățile vin din 1C și apar în portal; platforma nu emite facturi.
6. **Schimbare de condiții înainte de expediere:** comenzile confirmate, neexpediate și fără document 1C trec la reverificare; prețurile acceptate rămân în istoric.

Partea de agent (vizită, propunere din teren, stand, sarcina de apel cu 2 zile înainte de scadență), Radar și asistentul AI sunt etapa 3 și **nu sunt construite încă**.
