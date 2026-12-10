# Contract preliminar de schimb cu 1C

Stare: **proiect**. Nu presupune un API standard. Conectarea reală se consideră verificată numai după un schimb complet
(comandă → document 1C → factură → plată → sold în portal) validat de contabilă pe instanța desemnată; până atunci panoul afișează
„conectarea la 1C real NU este verificată”.

## 1. Ce avem nevoie de la specialistul 1C

1. Configurația și versiunea (ex. „1C:Întreprindere 8.3, Contabilitate pentru Moldova x.y”), platformă server sau fișier.
2. Cum poate fi accesată din afară: serviciu HTTP propriu, OData, schimb de fișiere (XML/JSON pe FTP/SFTP) sau numai export manual.
3. Identificatorii stabili: cod articol (este același cu SKU-ul din site?), cod partener, cod depozit, cod adresă de livrare.
4. Cum reprezintă: comanda clientului, factura, livrarea parțială, stornarea, plata, scadența.
5. Fereastra în care 1C este disponibil și cine răspunde de erori.

## 2. Cine este autoritatea pentru fiecare dată

| Dată | Autoritate | Direcție | Observații |
|---|---|---|---|
| Nomenclator: cod articol, unitate | 1C | 1C → site | Site-ul nu inventează coduri |
| Denumire comercială, descriere, imagini, SEO | Site | – | Nu se suprascriu din 1C |
| Preț de listă | Site acum; 1C dacă se activează sincronizarea de preț | 1C → site | Câmpul arată „controlat de 1C” + ora ultimei sincronizări |
| Stoc pe depozit | 1C | 1C → site | Disponibil = stoc 1C − rezervările active ale site-ului |
| Partener (IDNO, cod 1C) | 1C pentru cod; site pentru cererea inițială | ambele | Codul de partener îl completează contabilitatea |
| Condiții comerciale (discount, termen) | Site (aprobate de administrator) | site → 1C ca informație pe comandă | 1C nu recalculează prețul comenzii |
| Comanda clientului | Site | site → 1C | Idempotentă pe `ARG-ORD-<număr>` |
| Factură, scadență, livrare, plată, sold | 1C | 1C → site | Site-ul nu emite facturi |

## 3. Mesaje (formatul folosit de adaptorul simulat și de exportul manual)

**Comandă (site → 1C)** — identic cu „Export JSON pentru 1C” din ecranul comenzii:

```json
{
  "document": "comanda_client",
  "cheie_idempotenta": "ARG-ORD-ARG-2612-00003",
  "numar_site": "ARG-2612-00003",
  "data": "2026-12-10 10:42:00",
  "moneda": "MDL",
  "partener": {"id_1c": "P-DEMO-001", "idno": "1000000000017", "denumire": "Demo Construct SRL", "persoana_fizica": false, "telefon": "…", "email": "…"},
  "punct_livrare": {"id_1c": null, "denumire": "Magazin Botanica", "raion": "Chișinău", "localitate": "Chișinău", "strada": "bd. Dacia 1"},
  "livrare": {"metoda": "transport", "cost": "100.00", "versiune_reguli": 1},
  "plata": {"metoda": "term", "termen_zile": 45, "versiune_conditii": 1},
  "linii": [{"cod_articol": "119MSTCLD160", "id_1c": null, "denumire": "Clește cu tăiere laterală 160mm", "um": "buc", "cantitate": 24, "pret_lista": "123.90", "pret": "115.23", "valoare": "2765.52"}],
  "total_marfa": "2765.52", "total": "2865.52", "observatii": null
}
```
Răspuns așteptat: `{"ref": "<număr document 1C>"}`. Aceeași cheie trimisă a doua oară trebuie să întoarcă același document.

**Stoc (1C → site):** `[{"sku": "119MSTCLD160", "onec_id": null, "warehouse": "DEP-CHISINAU", "qty": 120, "as_of": "2026-12-10T08:00:00+02:00"}]`

**Facturi (1C → site):** `[{"ref": "F-1", "number": "AAA0001", "partner_id": "P-DEMO-001", "idno": null, "order_key": "ARG-ORD-ARG-2612-00003", "issued_on": "2026-12-10", "due_on": "2027-01-24", "total": "600.00", "status": null, "lines": [{"sku": "119MSTCLD160", "name": "…", "qty": 6, "price": "100.00", "total": "600.00"}]}]`

**Plăți (1C → site):** `[{"ref": "P-1", "invoice_ref": "F-1", "partner_id": "P-DEMO-001", "paid_on": "2026-12-15", "amount": "250.00"}]` — stornarea este o plată cu sumă negativă.

## 4. Reguli de comportament (implementate și testate cu adaptorul simulat)

| Situație | Comportament | Test |
|---|---|---|
| Retrimiterea aceleiași comenzi | Un singur document; se întoarce referința existentă | `test_comanda_trimisa_primeste_referinta_iar_retrimiterea_nu_creeaza_dublura` |
| Timeout după ce 1C a primit comanda | Starea rămâne „trimisă”; la reluare se întreabă întâi 1C după cheie, apoi se confirmă fără al doilea document | `test_timeout_dupa_acceptare_se_reconciliaza_fara_al_doilea_document` |
| 1C indisponibil | Reîncercări la 2, 10, 30, 120, 360 de minute; după 6 încercări trece la „eșuat”, responsabil: administrator | `test_1c_indisponibil_reincearca_cu_pauze_si_apoi_cere_interventie` |
| Articol sau partener necunoscut | „Eroare de mapare”, responsabil: contabilitate; nu se reîncearcă singur | `test_articol_necunoscut_in_1c_devine_eroare_de_mapare_cu_responsabil` |
| Ultimul exemplar, doi clienți | Al doilea este refuzat; după preluarea în 1C rezervarea nu se mai scade a doua oară | `test_stocul_din_1c_nu_se_scade_de_doua_ori_si_ultimul_exemplar_nu_se_vinde_dublu` |
| 1C nu răspunde la stoc / articol lipsă din răspuns | Stocul existent rămâne, cu data lui; se notează eroarea; catalogul nu devine „stoc zero” | `test_lipsa_raspunsului_1c_nu_pune_stocul_pe_zero` |
| Facturare parțială, apoi integrală, plată, stornare | Cantitate facturată pe fiecare linie; sold recalculat din plăți; reluarea nu dublează | `test_facturare_partiala_pe_linii_apoi_integrala_cu_plata_si_stornare` |

Definiția disponibilului: **stoc 1C (cu momentul lui) − rezervările active ale site-ului**. O rezervare este activă de la plasarea comenzii până când 1C confirmă
documentul (atunci stocul 1C o include deja) sau până la anulare/refuz.

## 5. Fără conectare automată

Fluxul funcționează și manual: contabila preia comanda, descarcă exportul CSV/JSON, o introduce în 1C, apasă „Marchează trimisă manual”, apoi „Confirmă nr. document 1C”
și actualizează starea de facturare. Facturile și soldurile din portal rămân însă goale până există un import din 1C (automat sau din fișier).

## 6. Adaptorul simulat

`ARGENTO_ONEC_DRIVER=simulated`, fișiere în `storage/app/onec-sim/`: `stock.json`, `invoices.json`, `payments.json`, `orders/` (ce „a primit” 1C),
`catalog.json` (opțional, provoacă erori de mapare), `mode.json` (`{"push": "timeout_after_accept"}` etc.). Comenzi: `php artisan argento:onec stock|invoices|push <număr>|retry`.
Adaptorul real se scrie ca o clasă care implementează `App\Domain\Onec\OnecAdapter`; restul sistemului nu se schimbă.
