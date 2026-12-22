# Manualul agentului (versiunea 0.2.0)

Aplicația se deschide în browserul telefonului, la adresa `/agent/`, după autentificarea din „Contul meu”. Vedeți numai firmele alocate dvs. și prospecții alocați sau adăugați de dvs.

Jos sunt cele cinci acțiuni: **Astăzi · Vizită · Client nou · Comandă · Clienți**.

## Astăzi
- **Următoarea vizită** și butonul „Înregistrează vizita”.
- **Apeluri de scadență**: apar automat cu două zile înainte de scadența unei facturi cu sold.
- **Traseu propus**: vizitele scadente grupate pe raion și localitate. Ordinea o alegeți dvs. (nu există hartă și nu se calculează distanțe).
- **Sarcini** de la administrator și poza săptămânală a mașinii.

## Vizită
1. Alegeți clientul și punctul (sau prospectul).
2. Apăsați **„Înregistrează vizita (ora și locul)”**. Telefonul citește locația o singură dată, în acel moment. Aplicația nu vă urmărește între vizite.
3. Dacă GPS-ul este refuzat sau semnalul e slab, completați „Locația declarată” și motivul. Vizita se salvează și așa, marcată „loc declarat”.
4. Completați discuția, produsele de interes, obiecțiile, persoana, promisiunea de plată și data de revenire (creează singură o sarcină de vizită).
5. Adăugați poze (până la 8) și apăsați „Salvează vizita”.

**Fără semnal:** vizita rămâne pe telefon; sus apare „1 înregistrare netrimisă”. Se trimite singură când revine conexiunea, fără duplicate. Pozele nu se păstrează fără semnal: le adăugați din pagina vizitei, după trimitere. Nu ștergeți datele browserului până nu dispare mesajul.

## Client nou și scanare de zonă
- „Scanare de zonă” (din Astăzi): alegeți raionul și localitatea și vedeți prospecții și clienții dvs. de acolo.
- „Client nou”: denumire, tip, raion, localitate, adresă, telefon, sursă, potențial, spațiu pentru stand, condiții discutate, următoarea acțiune.
- Dacă magazinul pare să existe deja (același telefon, aceeași adresă sau același IDNO), aplicația vă arată potrivirea și cere confirmare. Același IDNO la altă adresă se salvează ca sucursală.

## Comandă
1. Alegeți firma, punctul și livrarea (la punct sau ridicare din depozit).
2. Căutați după cod sau denumire (scanerul telefonului poate scrie în câmp). Vedeți prețul permis firmei și stocul cunoscut.
3. „Trimite spre aprobare”. Comanda merge la administrator, apoi în coada contabilei. Nu ajunge direct în contabilitate.

Prețul, condițiile și stocul se verifică din nou pe server în momentul trimiterii. Dacă ați trimis fără semnal și între timp s-a schimbat ceva (stoc, articol dezactivat), comanda nu se înregistrează: rămâne în lista de netrimise cu motivul, și o refaceți.

## Apel de scadență
Pagina arată factura, soldul, plata parțială și când au venit datele din contabilitate. Dacă datele sunt vechi, apare un avertisment înainte de apel.
- „Sună” notează ora și deschide apelul. Durata și dacă s-a răspuns **nu** se înregistrează automat.
- Alegeți rezultatul: a răspuns, fără răspuns, promisiune de plată (cu dată), revenire (cu dată).
- Când factura apare achitată sau stornată în contabilitate, sarcina se închide singură.

## Fișa clientului
Condiții și expunere, facturi deschise, puncte, ultimele vizite și comenzi, standuri, contracte.
- **Contract:** fotografiați paginile în ordine sau încărcați PDF. Fișierele sunt private. Același număr încărcat din nou devine versiunea următoare.
- **Propune condiții:** termen 15–60 de zile (90 numai ca excepție bifată), justificare, vizita și contractul care o susțin. Cererea merge la administrator; nimic nu se aplică până la aprobare.

## Standuri
- „Propune un stand” pentru un punct; administratorul aprobă.
- După aprobare: **Instalare** (cu fotografie obligatorie), apoi Verificare, Completare, Relocare (la alt punct al aceleiași firme) sau Retragere. Fiecare pas rămâne în istoric.
- Căutați un stand după codul de pe etichetă (ex. `ST-00012`).

## Mașina de firmă
Trimiteți săptămânal pozele mașinii. Vineri la 17:00 primiți o notificare dacă lipsesc; termenul este luni la 09:00, după care raportul apare „întârziat” la administrator. Dacă pozele sunt refuzate, vedeți motivul și trimiteți altele.

## Adresa de email a clientului

O puteți nota în trei locuri: la **Client nou**, pe pagina unui client din **Clienți** (câmpul de sus, apoi „Salvează”) și în formularul de **Vizită**. La vizită, dacă lăsați câmpul gol, adresa deja salvată rămâne.
