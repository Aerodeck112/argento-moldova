# Harta ecranelor pe roluri și matricea de permisiuni

## Ecrane existente (funcționale, testate local)

**Vizitator / client B2C** — `/` acasă · `/magazin/` catalog · `/categorie-produs/…` · `/brand/…` · `/produs/…` (variante, cod, unitate, cantitate minimă, preț) · `/cautare/` (cod, denumire cu/fără diacritice, dimensiuni 40x40 / 40×40) · `/cos/` · `/finalizare/` (livrare sau ridicare, calcul transport, plată) · `/comanda/{cod}` (confirmare, urmărire, accept ofertă transport) · `/urmarire-comanda/` · `/contul-meu/` (istoric, repetă comanda, adrese) · `/plata-si-livrare/` · `/contact/` · `/despre-noi/` · `/parteneriat/` și `/parteneriat/ru/` (cerere B2B în română și rusă).

**Client B2B** (`/portal/`) — sumar (condiții active, sold, următoarea scadență) · catalog cu prețurile proprii · comandă pentru un punct de vânzare · comenzi · detaliu comandă (prețuri acceptate, facturat pe linie) · facturi și scadențe.

**Contabilă** (`/admin`) — comenzi cu filele *Coada contabilei*, *Erori de mapare*, *Trimise / în 1C*, *Facturate integral* · detaliu comandă (coduri exacte, export CSV/JSON, preluare, trimitere în 1C, confirmare număr document, cerere de corecții) · firme (ID partener 1C) · date bancare · e-mailuri.

**Administrator Argento** (`/admin`) — tot ce vede contabila, plus: aprobare/refuz comenzi, ofertă de transport, schimbare stare · firme: aprobare client, puncte de vânzare, versiuni de condiții cu ecran „actual vs. cerut + expunere + comenzi afectate” · produse și variante (cu marcaj „controlat de 1C” și ora sincronizării) · categorii, mărci · pagini, meniuri, blocuri homepage, redirecționări, șabloane de notificări · zone, localități, setări comerciale · utilizatori · jurnal de modificări · importuri · stare sistem, copii de siguranță, actualizare.

## Ecrane planificate (etapa 3 — neconstruite)

**Agent (telefon)** — Azi · Vizită · Client nou · Comandă · Apel · Poză · zona mea · standuri · contracte · sarcini de scadență · poza săptămânală a mașinii.
**Administrator** — Radar (prospecți, import, scor), repartizare agenți, rapoarte.
**Toți** — asistent AI.

## Matricea de permisiuni (aplicată pe server)

| Acțiune | Vizitator | Client B2C | Cumpărător B2B (magazin) | Admin firmă B2B | Agent | Contabilitate | Admin Argento |
|---|---|---|---|---|---|---|---|
| Vede catalog și preț de listă | da | da | da | da | da | da | da |
| Vede prețul de contract | – | – | al firmei sale | al firmei sale | etapa 3: clienții săi | – | toate |
| Comandă cu numerar / transfer | da | da | da | da | – | – | – |
| Comandă cu plată la termen | – | – | pentru punctele sale, dacă firma are termen aprobat | toate punctele firmei | etapa 3 | – | – |
| Vede comenzi | după cod | ale sale | ale punctelor sale | ale firmei | etapa 3 | toate | toate |
| Vede facturi, sold, scadențe | – | – | ale comenzilor punctelor sale | ale firmei | etapa 3 | toate | toate |
| Propune condiții comerciale | – | – | – | – | etapa 3 | – | da |
| Aprobă client / condiții / comandă | – | – | – | – | – | – | **numai el** |
| Coada contabilă, export, nr. 1C | – | – | – | – | – | da | da |
| Date bancare | – | – | – | – | – | da | da |
| Produse, prețuri, pagini, livrare, setări | – | – | – | – | – | – | da |
| Utilizatori și roluri | – | – | – | – | – | – | da |
| Jurnal, copii, actualizare | – | – | – | – | – | – | da |

Reguli care nu depind de interfață: identificatorii primiți din browser se caută numai în interiorul firmei și al punctelor utilizatorului (testat cu identificatori modificați); rolul și firma unui utilizator nu pot fi schimbate prin formulare publice; rolurile interne cer cod din aplicația de autentificare (2FA) la intrarea în panou; autentificarea și comanda au limită de încercări.
