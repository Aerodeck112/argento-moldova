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
