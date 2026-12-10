# Stare reală la versiunea 0.1.1 (10.12.2026)

## Unde s-a testat

Totul a fost testat **numai local** (container Linux, PHP 8.3, MariaDB 10.11, serverul de dezvoltare PHP). **Nimic nu a fost testat pe găzduirea cPanel reală**, pentru că nu am acces la ea.
Schimbul cu 1C a fost testat numai cu adaptorul simulat. Niciun e-mail real nu a fost trimis.

## Teste automate: 62, toate trec (`php artisan test`)

| Suită | Ce demonstrează |
|---|---|
| `ShippingCalculatorTest` | Chișinău 100 MDL, zona adiacentă 250 MDL, 30.000,00 plătește / 30.000,01 gratuit / un ban sub, altă localitate = ofertă, ridicare, o localitate = un tarif |
| `PricingEngineTest` | Praguri la limită și cu un ban sub, fără recalcul circular, ridicare → transport anulează pragul, procente goale = inactiv, categoria cea mai specifică, excepție pe articol, cumulat vs. cel mai avantajos, rotunjire |
| `CheckoutTest` | Comandă cu numerar, dublu clic = o comandă, transfer bancar blocat până la date complete apoi afișat în checkout/confirmare/e-mail, ofertă de transport cu accept, cantitate minimă, ultimul exemplar, stoc vechi |
| `B2bApprovalTest` | Comandă la termen → aprobare → coada contabilei; refuz cu motiv; numai administratorul aprobă; schimbarea condițiilor → reverificare cu prețurile păstrate; 90 de zile ca excepție motivată; stările contabilei; export cu coduri exacte; IBAN; limită de expunere |
| `PortalIsolationTest` | Două firme cu condiții diferite; o firmă nu vede nimic din cealaltă; două puncte sub același IDNO; responsabilul nu poate comanda pentru alt punct nici cu identificator modificat |
| `OnecExchangeTest` | Idempotență, timeout cu reconciliere, reîncercări, eroare de mapare, stoc fără dublă scădere, facturare parțială, plată, stornare |
| `UpdaterTest` | Semnătură, fișier alterat, căi interzise, revenire automată, restaurare |

Verificat manual în browser: paginile magazinului (desktop și telefon), toate ecranele panoului pentru administrator și contabilă, aprobarea condițiilor din interfață, setările (refuzul activării transferului fără date, IBAN greșit), portalul B2B pe telefon, instalarea din arhivă și actualizarea 0.1.0 → 0.1.1 cu restaurare.

## Gata și testabil

Magazin și checkout · importator reluabil cu simulare și raport · panou de administrare · livrare și preț printr-un singur serviciu de calcul · portal B2B · aprobări · coada contabilei cu export ·
contract 1C + adaptor simulat + jurnal · instalator · arhivă instalabilă · actualizare semnată cu revenire · cron unic.

## Parțial (există, dar nu este complet)

- **Căutare:** cod, denumire cu/fără diacritice, dimensiuni; filtre numai după marcă și preț, pentru că sursa nu are atribute pe variații.
- **Traduceri:** numai formularul de parteneriat (RO/RU); traducerile administrabile ale catalogului nu există.
- **2FA:** obligatoriu la panou (TOTP), neverificat cu un telefon real în această sesiune.
- **Copii de siguranță:** la cerere și la actualizare; fără programare automată și fără trimitere în afara serverului.
- **Acces temporar la documente private și validarea fișierelor încărcate:** platforma nu primește încă documente (contracte, poze); vin cu etapa 3.

## Neînceput

Aplicația de agent (vizite, client nou, comandă din teren, offline, GPS, standuri, contracte, sarcini de scadență, poza săptămânală a mașinii) · Radar · asistentul AI ·
promoții · adaptorul 1C real · migrarea clienților și a comenzilor vechi · manualul agentului.

Scenariul de recepție din cerință este acoperit de la „administratorul aprobă condițiile” până la „partenerul vede comanda, factura și soldul în portal” (cu 1C simulat).
Începutul (Radar → agent → vizită → propunere din teren) și sfârșitul (sarcina de apel cu 2 zile înainte de scadență) **nu sunt construite**.

## Date de probă

`php artisan argento:demo --password=<parolă>` (numai în staging) creează: administrator, contabilă, agent, client retail, două firme fictive cu două puncte fiecare
(una cu condiții aprobate, una cu cerere în așteptare) și trei comenzi (una nouă, una cu ofertă de transport, una de aprobat).
