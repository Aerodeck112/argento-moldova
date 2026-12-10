# Manual scurt · Contabilitate

Intrare: `/admin`. Vedeți comenzile, firmele, datele bancare și e-mailurile; nu puteți aproba comenzi sau schimba prețuri.

**Coada.** *Comenzi → Coada contabilei* conține comenzile ferme (aprobate, cu transportul stabilit).
1. Deschideți comanda. Verificați clientul (IDNO, ID partener 1C), punctul de livrare, termenul de plată și articolele: **codul de articol** este cel exact, cu cantitate, unitate, preț și valoare.
2. *Preiau comanda* → starea devine „De preluat”, pe numele dvs.
3. Fie *Trimite în 1C* (când conectarea este activă), fie *Mai multe → Export CSV / JSON pentru 1C*, introduceți documentul în 1C și apăsați *Marchează trimisă manual*.
4. *Confirmă nr. document 1C*: scrieți numărul documentului. Din acest moment stocul rezervat de site se consideră preluat de 1C.
5. *Facturare*: „Facturată parțial” / „Facturată integral”. Când facturile vin automat din 1C, starea și cantitatea facturată pe fiecare linie se actualizează singure.

**Când ceva nu se potrivește.**
- Articol fără cod sau firmă fără ID de partener: comanda nu poate fi trimisă; mesajul roșu de sus spune ce lipsește. Completați ID-ul în *Firme* sau cereți codul.
- *Mai multe → Eroare de mapare*: descrieți ce nu există în 1C; comanda trece în fila *Erori de mapare*.
- *Mai multe → Cere corecții*: nota rămâne în istoricul comenzii, vizibilă administratorului.

**Date bancare.** *Livrare și plată → Setări comerciale → Transfer bancar*: beneficiar, IDNO, bancă, IBAN (se verifică formatul și cifra de control), bifa de confirmare, apoi activarea.
Până atunci clienții nu pot alege transferul bancar. Dacă modificați datele, confirmarea trebuie bifată din nou.

Facturile, scadențele și plățile rămân în 1C; platforma doar le afișează clientului.
