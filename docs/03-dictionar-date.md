# Dicționar de date

Generat din schema reală (migrări), versiunea 0.2.0. Sumele sunt întregi în bani (`*_minor`, 1 MDL = 100), procentele în sutimi de procent (`*_bp`, 700 = 7%).


## addresses
Adrese salvate de clienți

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| user_id | bigint(20) unsigned | nu | index |
| label | varchar(64) | da | ex. „125x2x22.23mm” |
| contact_name | varchar(255) | nu |  |
| phone | varchar(32) | nu |  |
| locality_id | bigint(20) unsigned | da |  |
| district | varchar(120) | da | raion / municipiu |
| locality_name | varchar(160) | da |  |
| street | varchar(255) | nu |  |
| is_default | tinyint(1) | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## approvals
Decizii: client, condiții, comandă, cu instantaneu

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| type | varchar(24) | nu | index; hero/categories/own_brand/brands/partner_cta/text |
| subject_type | varchar(255) | nu | index |
| subject_id | bigint(20) unsigned | nu |  |
| status | varchar(16) | nu | active/taken_by_1c/released |
| requested_by | bigint(20) unsigned | da |  |
| justification | text | da |  |
| decided_by | bigint(20) unsigned | da |  |
| decided_at | timestamp | da |  |
| reason | varchar(1000) | da |  |
| snapshot | longtext | da | ce s-a văzut la decizie: condiții actuale/cerute, expunere, comenzi afectate |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## audit_logs
Jurnalul modificărilor: cine, ce, înainte/după, IP

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| user_id | bigint(20) unsigned | da | index |
| action | varchar(64) | nu | index; created/updated/unchanged/skipped/error |
| entity_type | varchar(64) | da | index |
| entity_id | varchar(64) | da |  |
| before | longtext | da |  |
| after | longtext | da |  |
| ip | varchar(45) | da |  |
| note | varchar(500) | da |  |
| created_at | timestamp | nu | index |

## brands
Mărci

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| wc_id | bigint(20) unsigned | da | unic |
| name | varchar(255) | nu |  |
| slug | varchar(191) | nu | unic |
| is_own_range | tinyint(1) | nu | gamă proprie Argento (ex. Maistor) — setat de administrator |
| logo_media_id | bigint(20) unsigned | da |  |
| description | text | da |  |
| seo_title | varchar(255) | da |  |
| seo_description | varchar(500) | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## carts
Coșuri

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| token | varchar(64) | nu | unic |
| user_id | bigint(20) unsigned | da | index |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## cart_items
Linii de coș

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| cart_id | bigint(20) unsigned | nu | index |
| variant_id | bigint(20) unsigned | nu | index |
| qty | int(10) unsigned | nu | în unitatea 1C a articolului |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## categories
Categorii ierarhice

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| wc_id | bigint(20) unsigned | da | unic |
| parent_id | bigint(20) unsigned | da | index |
| name | varchar(255) | nu |  |
| slug | varchar(191) | nu |  |
| path | varchar(500) | nu | unic; relativ la public/media |
| depth | int(10) unsigned | nu |  |
| position | int(10) unsigned | nu |  |
| description | text | da |  |
| image_media_id | bigint(20) unsigned | da |  |
| seo_title | varchar(255) | da |  |
| seo_description | varchar(500) | da |  |
| is_active | tinyint(1) | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## category_product
Legătura produs–categorii

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| category_id | bigint(20) unsigned | nu | cheie primară |
| product_id | bigint(20) unsigned | nu | cheie primară |

## companies
Firme B2B (un IDNO = o firmă)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| idno | varchar(13) | nu | unic |
| name | varchar(255) | nu |  |
| legal_form | varchar(32) | da |  |
| onec_partner_id | varchar(64) | da | unic |
| status | varchar(16) | nu | active/taken_by_1c/released |
| agent_id | bigint(20) unsigned | da | index |
| pickup_wholesale | tinyint(1) | nu | angro cu ridicare din depozit |
| credit_limit_minor | bigint(20) unsigned | da |  |
| billing_address | varchar(500) | da |  |
| contact_phone | varchar(32) | da |  |
| contact_email | varchar(255) | da |  |
| approved_by | bigint(20) unsigned | da |  |
| approved_at | timestamp | da |  |
| decision_reason | varchar(1000) | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## company_terms
Versiuni de condiții comerciale

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| company_id | bigint(20) unsigned | nu | index |
| version | int(10) unsigned | nu |  |
| status | varchar(24) | nu | active/taken_by_1c/released |
| payment_term_days | smallint(5) unsigned | nu | 0 = plată la comandă/livrare |
| term_exception | tinyint(1) | nu | 90 de zile: excepție aprobată explicit |
| pickup_only | tinyint(1) | nu | condiție de ridicare |
| valid_from | date | da |  |
| valid_to | date | da |  |
| proposed_by | bigint(20) unsigned | da |  |
| justification | text | da |  |
| decided_by | bigint(20) unsigned | da |  |
| decided_at | timestamp | da |  |
| decision_reason | varchar(1000) | da |  |
| contract_id | bigint(20) unsigned | da |  |
| visit_id | bigint(20) unsigned | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## company_term_discounts
Discount pe categorie, pe versiune

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| company_terms_id | bigint(20) unsigned | nu | index |
| category_id | bigint(20) unsigned | nu |  |
| percent_bp | int(10) unsigned | nu |  |

## company_term_items
Excepții pe articol, pe versiune

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| company_terms_id | bigint(20) unsigned | nu | index |
| variant_id | bigint(20) unsigned | nu |  |
| type | varchar(8) | nu | hero/categories/own_brand/brands/partner_cta/text |
| value | bigint(20) unsigned | nu | bani sau sutimi de procent |
| threshold_eligible | tinyint(1) | nu |  |

## cron_runs
Rulări logice ale sarcinilor periodice

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| task | varchar(64) | nu | index |
| period_key | varchar(64) | nu | ex. car-photos:2026-W50:fri — o singură rulare logică pe perioadă |
| status | varchar(16) | nu | active/taken_by_1c/released |
| ran_at | timestamp | nu |  |

## exchange_log
Jurnalul schimbului cu 1C (idempotență, încercări, responsabil)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| direction | varchar(8) | nu | out/in |
| entity | varchar(32) | nu | order/stock/price/invoice/payment/partner |
| external_key | varchar(96) | da | index |
| idempotency_key | varchar(96) | da | unic; dublu clic / reluare => aceeași comandă |
| status | varchar(16) | nu | active/taken_by_1c/released |
| attempts | smallint(5) unsigned | nu |  |
| next_attempt_at | timestamp | da | index |
| payload | longtext | da |  |
| response | longtext | da |  |
| error | varchar(1000) | da |  |
| owner | varchar(32) | da | responsabilul erorii: accounting/admin/1c_specialist |
| related_type | varchar(255) | da | index |
| related_id | bigint(20) unsigned | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## home_blocks
Blocuri de pe prima pagină

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| type | varchar(32) | nu | hero/categories/own_brand/brands/partner_cta/text |
| title | varchar(255) | da |  |
| data | longtext | da |  |
| position | int(10) unsigned | nu |  |
| is_active | tinyint(1) | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## import_items
Rezultatul pe fiecare element importat, cu diferențe

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| import_run_id | bigint(20) unsigned | nu | index |
| entity | varchar(24) | nu | order/stock/price/invoice/payment/partner |
| external_id | varchar(64) | da |  |
| sku | varchar(64) | da |  |
| action | varchar(16) | nu | created/updated/unchanged/skipped/error |
| level | varchar(8) | nu | info/warn/error |
| diff | longtext | da | înainte/după pe câmp |
| message | varchar(1000) | da |  |

## import_runs
Rulări de import (reale sau simulări)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| source | varchar(64) | nu | manual/migration |
| dry_run | tinyint(1) | nu |  |
| status | varchar(16) | nu | active/taken_by_1c/released |
| summary | longtext | da |  |
| started_at | timestamp | da |  |
| finished_at | timestamp | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## invoices
Facturi din 1C

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| onec_ref | varchar(64) | nu | unic |
| number | varchar(64) | nu |  |
| company_id | bigint(20) unsigned | da | index |
| order_id | bigint(20) unsigned | da | index |
| issued_on | date | nu |  |
| due_on | date | da | scadența contabilă finală vine din 1C |
| total_minor | bigint(20) | nu |  |
| paid_minor | bigint(20) | nu |  |
| balance_minor | bigint(20) | nu |  |
| status | varchar(16) | nu | active/taken_by_1c/released |
| synced_at | timestamp | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## invoice_lines
Linii de factură, legate de liniile de comandă

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| invoice_id | bigint(20) unsigned | nu | index |
| order_item_id | bigint(20) unsigned | da | index |
| sku | varchar(64) | da |  |
| name | varchar(255) | nu |  |
| qty | decimal(14,3) | nu | în unitatea 1C a articolului |
| unit_minor | bigint(20) | nu |  |
| line_total_minor | bigint(20) | nu |  |

## localities
Localități; fiecare aparține cel mult unei zone

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| district | varchar(120) | nu | raion / municipiu |
| name | varchar(160) | nu |  |
| key | varchar(191) | nu | unic; cheie normalizată: o localitate => o singură zonă |
| shipping_zone_id | bigint(20) unsigned | da | index; NULL = ofertă de transport |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## media
Fișiere media copiate local, cu sumă de control și stare

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| wc_id | bigint(20) unsigned | da | unic |
| source_url | varchar(700) | da |  |
| source_hash | varchar(64) | da | unic; sha256(source_url) |
| path | varchar(500) | da | relativ la public/media |
| mime | varchar(64) | da |  |
| bytes | int(10) unsigned | da |  |
| width | int(10) unsigned | da |  |
| height | int(10) unsigned | da |  |
| sha256 | varchar(64) | da | index |
| alt | varchar(500) | da |  |
| renditions | longtext | da | {"600": {"path":..., "source_url":..., "status":...}} dimensiuni generate de WooCommerce, copiate ca atare |
| status | varchar(16) | nu | active/taken_by_1c/released |
| error | varchar(500) | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## menu_items
Meniuri

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| menu | varchar(32) | nu | index; header/footer |
| label | varchar(255) | nu | ex. „125x2x22.23mm” |
| url | varchar(500) | nu |  |
| position | int(10) unsigned | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## notification_templates
Șabloane de e-mail

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| key | varchar(64) | nu | index; cheie normalizată: o localitate => o singură zonă |
| locale | varchar(5) | nu |  |
| subject | varchar(255) | nu |  |
| body | longtext | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## orders
Comenzi, cu detalierea transportului, versiunea regulilor și a condițiilor

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| number | varchar(24) | nu | unic |
| public_token | varchar(64) | nu | unic; pentru pagina de urmărire fără cont |
| idempotency_key | varchar(64) | nu | unic; dublu clic / reluare => aceeași comandă |
| channel | varchar(16) | nu | web/portal/agent/ai |
| user_id | bigint(20) unsigned | da | index |
| company_id | bigint(20) unsigned | da | index |
| outlet_id | bigint(20) unsigned | da | index |
| created_by | bigint(20) unsigned | da | cine a introdus comanda (agent, AI în numele utilizatorului) |
| status | varchar(24) | nu | index; active/taken_by_1c/released |
| payment_method | varchar(16) | nu | cod/bank_transfer/term |
| payment_term_days | smallint(5) unsigned | da | 0 = plată la comandă/livrare |
| delivery_method | varchar(16) | nu | delivery/pickup |
| customer_name | varchar(255) | nu |  |
| customer_email | varchar(255) | da |  |
| customer_phone | varchar(32) | nu |  |
| locality_id | bigint(20) unsigned | da |  |
| district | varchar(120) | da | raion / municipiu |
| locality_name | varchar(160) | da |  |
| street | varchar(255) | da |  |
| customer_note | text | da |  |
| list_total_minor | bigint(20) unsigned | nu |  |
| discount_total_minor | bigint(20) unsigned | nu |  |
| goods_total_minor | bigint(20) unsigned | nu | marfă după reduceri = baza de transport |
| shipping_minor | bigint(20) unsigned | da | NULL = ofertă de transport neacceptată încă |
| total_minor | bigint(20) unsigned | da |  |
| shipping_status | varchar(24) | nu | priced/quote_required/quote_sent/quote_accepted |
| shipping_breakdown | longtext | da |  |
| shipping_rule_version | int(10) unsigned | da |  |
| pricing_snapshot | longtext | da | explicația motorului de preț la momentul acceptării |
| terms_version | int(10) unsigned | da |  |
| approval_status | varchar(24) | nu | not_required/pending/approved/rejected/recheck |
| accounting_status | varchar(24) | da | index |
| accountant_id | bigint(20) unsigned | da |  |
| onec_ref | varchar(64) | da | index |
| internal_note | text | da |  |
| locale | varchar(5) | nu |  |
| placed_at | timestamp | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## order_events
Istoricul comenzii

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| order_id | bigint(20) unsigned | nu | index |
| user_id | bigint(20) unsigned | da |  |
| type | varchar(32) | nu | hero/categories/own_brand/brands/partner_cta/text |
| from | varchar(32) | da |  |
| to | varchar(32) | da |  |
| message | varchar(1000) | da |  |
| is_public | tinyint(1) | nu | vizibil clientului pe pagina de urmărire |
| created_at | timestamp | nu |  |

## order_items
Linii de comandă cu prețul acceptat și explicația

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| order_id | bigint(20) unsigned | nu | index |
| variant_id | bigint(20) unsigned | da |  |
| sku | varchar(64) | da |  |
| onec_id | varchar(64) | da | cheia externă din nomenclatorul 1C |
| name | varchar(255) | nu |  |
| variant_label | varchar(255) | da |  |
| unit | varchar(16) | nu | unitatea comandată |
| qty | int(10) unsigned | nu | în unitatea 1C a articolului |
| list_unit_minor | bigint(20) unsigned | nu |  |
| unit_minor | bigint(20) unsigned | nu |  |
| line_total_minor | bigint(20) unsigned | nu |  |
| explanation | longtext | da |  |
| qty_delivered | int(10) unsigned | nu |  |
| qty_invoiced | int(10) unsigned | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## outbox_emails
E-mailuri generate (în staging: reținute)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| to | varchar(255) | nu |  |
| subject | varchar(255) | nu |  |
| body | longtext | nu |  |
| template | varchar(64) | da |  |
| status | varchar(16) | nu | active/taken_by_1c/released |
| attempts | tinyint(3) unsigned | nu |  |
| error | varchar(500) | da |  |
| related_type | varchar(255) | da | index |
| related_id | bigint(20) unsigned | da |  |
| sent_at | timestamp | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## outlets
Puncte de vânzare ale firmei

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| company_id | bigint(20) unsigned | nu | index |
| name | varchar(255) | nu |  |
| onec_address_id | varchar(64) | da |  |
| locality_id | bigint(20) unsigned | da |  |
| district | varchar(120) | da | raion / municipiu |
| locality_name | varchar(160) | da |  |
| street | varchar(255) | da |  |
| contact_name | varchar(255) | da |  |
| contact_phone | varchar(32) | da |  |
| lat | decimal(10,7) | da |  |
| lng | decimal(10,7) | da |  |
| is_active | tinyint(1) | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## outlet_user
Ce utilizator are drept pe ce punct

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| outlet_id | bigint(20) unsigned | nu | cheie primară |
| user_id | bigint(20) unsigned | nu | cheie primară |

## pages
Pagini de conținut și articole (blog/…)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| slug | varchar(191) | nu | unic |
| locale | varchar(5) | nu |  |
| title | varchar(255) | nu |  |
| body | longtext | da |  |
| seo_title | varchar(255) | da |  |
| seo_description | varchar(500) | da |  |
| is_published | tinyint(1) | nu |  |
| needs_review | tinyint(1) | nu | text comercial importat, de verificat înainte de lansare |
| wc_id | bigint(20) unsigned | da | unic |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## partner_requests
Cereri din formularul „Devino partener”

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| reference | varchar(24) | nu | unic |
| locale | varchar(5) | nu |  |
| business_type | varchar(32) | nu |  |
| company_name | varchar(255) | nu |  |
| legal_form | varchar(32) | da |  |
| fiscal_code | varchar(20) | da | index |
| years_active | varchar(32) | da |  |
| district | varchar(120) | nu | raion / municipiu |
| locality | varchar(160) | nu |  |
| address | varchar(255) | da |  |
| stores_count | smallint(5) unsigned | da |  |
| website | varchar(255) | da |  |
| sales_channels | longtext | da |  |
| product_interests | longtext | da |  |
| partnership_type | varchar(64) | nu |  |
| monthly_volume | varchar(64) | da |  |
| needs_display | tinyint(1) | nu |  |
| current_suppliers | varchar(255) | da |  |
| contact_name | varchar(255) | nu |  |
| contact_role | varchar(255) | da |  |
| phone | varchar(32) | nu |  |
| email | varchar(255) | nu |  |
| message | text | da |  |
| source | varchar(64) | da | manual/migration |
| consent_at | timestamp | nu |  |
| status | varchar(16) | nu | active/taken_by_1c/released |
| company_id | bigint(20) unsigned | da |  |
| assigned_to | bigint(20) unsigned | da |  |
| internal_note | text | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## payments
Plăți și stornări din 1C

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| onec_ref | varchar(64) | nu | unic |
| invoice_id | bigint(20) unsigned | da | index |
| company_id | bigint(20) unsigned | da | index |
| paid_on | date | nu |  |
| amount_minor | bigint(20) | nu | negativ = stornare |
| synced_at | timestamp | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## products
Produse (simple sau variabile)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| wc_id | bigint(20) unsigned | da | unic |
| type | varchar(16) | nu | hero/categories/own_brand/brands/partner_cta/text |
| name | varchar(255) | nu |  |
| slug | varchar(191) | nu | unic |
| brand_id | bigint(20) unsigned | da | index |
| primary_category_id | bigint(20) unsigned | da | index |
| description | longtext | da |  |
| short_description | text | da |  |
| spec_table | longtext | da | tabelul tehnic extras din descriere (antet + rânduri) |
| keywords | text | da | etichete/sinonime pentru căutare |
| search_text | text | da | denumire + coduri + dimensiuni + etichete, normalizat fără diacritice |
| origin_country | varchar(2) | da | completat numai din informație confirmată |
| origin_confirmed | tinyint(1) | nu |  |
| status | varchar(16) | nu | index; active/taken_by_1c/released |
| min_price_minor | bigint(20) unsigned | da |  |
| max_price_minor | bigint(20) unsigned | da |  |
| seo_title | varchar(255) | da |  |
| seo_description | varchar(500) | da |  |
| wc_modified_at | timestamp | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## product_media
Galeria produsului, în ordine

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| product_id | bigint(20) unsigned | nu | cheie primară |
| media_id | bigint(20) unsigned | nu | cheie primară |
| position | int(10) unsigned | nu |  |

## promotions
Rezervat pentru promoții (neaplicat încă în preț)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| name | varchar(255) | nu |  |
| scope | varchar(16) | nu | category/brand/variant |
| scope_id | bigint(20) unsigned | nu |  |
| percent_bp | int(10) unsigned | nu |  |
| starts_at | timestamp | da |  |
| ends_at | timestamp | da |  |
| is_active | tinyint(1) | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## redirects
Redirecționări 301 individuale

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| from_path | varchar(500) | nu |  |
| from_hash | varchar(64) | nu | unic |
| to_path | varchar(500) | nu |  |
| code | smallint(5) unsigned | nu |  |
| source | varchar(32) | nu | manual/migration |
| hits | bigint(20) unsigned | nu |  |
| last_hit_at | timestamp | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## settings
Setări comerciale (cheie → JSON): firmă, bancă, livrare, praguri angro, stoc

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| key | varchar(120) | nu | cheie primară; cheie normalizată: o localitate => o singură zonă |
| value | longtext | da | bani sau sutimi de procent |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## shipping_rule_versions
Versiuni imutabile ale regulilor de livrare

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| version | int(10) unsigned | nu | unic |
| rules | longtext | nu |  |
| created_by | bigint(20) unsigned | da | cine a introdus comanda (agent, AI în numele utilizatorului) |
| note | varchar(500) | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## shipping_zones
Zone de livrare și tarife

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| code | varchar(32) | nu | unic |
| name | varchar(255) | nu |  |
| fee_minor | bigint(20) unsigned | nu |  |
| free_eligible | tinyint(1) | nu |  |
| is_active | tinyint(1) | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## stock_levels
Stoc din 1C pe depozit, cu momentul lui

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| variant_id | bigint(20) unsigned | nu | index |
| warehouse_id | bigint(20) unsigned | nu | index |
| qty | decimal(14,3) | nu | în unitatea 1C a articolului |
| as_of | timestamp | nu | momentul stocului în 1C |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## stock_reservations
Rezervări ale platformei până la preluarea în 1C

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| variant_id | bigint(20) unsigned | nu | index |
| order_id | bigint(20) unsigned | nu | index |
| order_item_id | bigint(20) unsigned | da |  |
| qty | int(10) unsigned | nu | în unitatea 1C a articolului |
| status | varchar(16) | nu | active/taken_by_1c/released |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## sync_states
Starea fiecărui flux de sincronizare

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| stream | varchar(32) | nu | cheie primară; stock/prices/invoices/payments/partners |
| last_success_at | timestamp | da |  |
| last_attempt_at | timestamp | da |  |
| last_error | varchar(1000) | da |  |
| cursor | varchar(191) | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## translations
Rezervat pentru traduceri administrabile (nefolosit încă)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| locale | varchar(5) | nu | index |
| key | varchar(191) | nu | cheie normalizată: o localitate => o singură zonă |
| value | text | nu | bani sau sutimi de procent |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## users
Conturi (clienți, B2B, agenți, contabilitate, administratori); rolul și firma nu se pot schimba din formulare publice

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| name | varchar(255) | nu |  |
| email | varchar(255) | nu | unic |
| email_verified_at | timestamp | da |  |
| password | varchar(255) | nu |  |
| remember_token | varchar(100) | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |
| phone | varchar(32) | da |  |
| role | varchar(24) | nu | index; customer/b2b_buyer/b2b_admin/agent/accountant/admin |
| company_id | bigint(20) unsigned | da | index |
| locale | varchar(5) | nu |  |
| is_active | tinyint(1) | nu |  |
| app_authentication_secret | text | da | MFA (TOTP), criptat |
| app_authentication_recovery_codes | text | da | MFA, criptat |
| last_login_at | timestamp | da |  |

## variants
Articole vandabile: cod, unitate, preț, cantitate minimă, pas; un produs simplu are exact o variantă

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| product_id | bigint(20) unsigned | nu | index |
| wc_id | bigint(20) unsigned | da | unic |
| sku | varchar(64) | da | unic |
| label | varchar(255) | da | ex. „125x2x22.23mm” |
| attributes | longtext | da | {"Dimensiune":"125x2x22.23mm", ...} |
| unit | varchar(16) | nu | unitatea comandată |
| packaging | varchar(255) | da | „mod ambalare” din sursă, text |
| pack_qty | int(10) unsigned | da | bucăți pe ambalaj, dacă sursa îl dă numeric |
| min_qty | int(10) unsigned | nu |  |
| qty_step | int(10) unsigned | nu |  |
| price_minor | bigint(20) unsigned | da | preț curent (bani); NULL = preț lipsă, nevandabil |
| regular_price_minor | bigint(20) unsigned | da |  |
| sale_price_minor | bigint(20) unsigned | da |  |
| image_media_id | bigint(20) unsigned | da |  |
| position | int(10) unsigned | nu |  |
| is_active | tinyint(1) | nu |  |
| stock_status | varchar(16) | nu | in_stock/out_of_stock/unknown — până la sincronizarea 1C vine din WooCommerce |
| onec_id | varchar(64) | da | unic; cheia externă din nomenclatorul 1C |
| onec_unit | varchar(32) | da |  |
| price_synced_at | timestamp | da |  |
| stock_synced_at | timestamp | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## variant_attributes
Atribute pe variantă (pentru filtre)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| variant_id | bigint(20) unsigned | nu | index |
| product_id | bigint(20) unsigned | nu | index |
| name | varchar(120) | nu | index |
| value | varchar(191) | nu | bani sau sutimi de procent |
| value_key | varchar(191) | nu | normalizat pentru filtre și căutare (40×40 -> 40x40) |

## warehouses
Depozite

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| code | varchar(32) | nu | unic |
| onec_id | varchar(64) | da | unic; cheia externă din nomenclatorul 1C |
| name | varchar(255) | nu |  |
| is_pickup_point | tinyint(1) | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## prospects
Prospecți (Radar și „Client nou” al agentului)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| name | varchar(255) | nu |  |
| idno | varchar(13) | da | index |
| sector | varchar(32) | da | index |
| activity | varchar(255) | da |  |
| district | varchar(120) | da | index |
| locality_name | varchar(160) | da | index |
| address | varchar(255) | da |  |
| address_key | varchar(190) | da | index; adresă normalizată, pentru punctul fizic |
| phone | varchar(32) | da |  |
| phone_key | varchar(20) | da | index; telefon normalizat, pentru duplicate |
| email | varchar(255) | da |  |
| website | varchar(255) | da |  |
| contact_name | varchar(255) | da |  |
| source | varchar(120) | nu |  |
| verified_on | date | da | data verificării la sursă |
| has_outlet | tinyint(1) | da | punct comercial: da / nu / necunoscut |
| confirmed | longtext | da | câmpurile confirmate pe teren; restul sunt neverificate |
| potential | varchar(8) | da |  |
| space_available | tinyint(1) | da |  |
| discussed_terms | text | da |  |
| next_action | varchar(255) | da |  |
| next_on | date | da |  |
| status | varchar(16) | nu | index |
| agent_id | bigint(20) unsigned | da | index |
| company_id | bigint(20) unsigned | da | index |
| outlet_id | bigint(20) unsigned | da |  |
| created_by | bigint(20) unsigned | da |  |
| approved_by | bigint(20) unsigned | da |  |
| approved_at | timestamp | da |  |
| reject_reason | varchar(500) | da |  |
| import_batch_id | bigint(20) unsigned | da | index |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## prospect_imports
Importuri de fișiere în Radar, cu sursa și dreptul de reutilizare

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| filename | varchar(255) | nu |  |
| source | varchar(120) | nu |  |
| license_note | varchar(500) | nu | dreptul de reutilizare declarat la import |
| verified_on | date | da | data verificării la sursă |
| rows_total | int(10) unsigned | nu |  |
| rows_created | int(10) unsigned | nu |  |
| rows_duplicate | int(10) unsigned | nu |  |
| rows_invalid | int(10) unsigned | nu |  |
| report | longtext | da |  |
| user_id | bigint(20) unsigned | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## visits
Vizite ale agenților

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| client_uuid | char(36) | nu | unic; generat pe telefon; retrimiterea nu creează duplicate |
| agent_id | bigint(20) unsigned | nu | index |
| company_id | bigint(20) unsigned | da | index |
| outlet_id | bigint(20) unsigned | da | index |
| prospect_id | bigint(20) unsigned | da | index |
| visited_at | timestamp | nu |  |
| received_at | timestamp | da |  |
| geo_status | varchar(12) | nu | ok = coordonate GPS; declared = locație declarată cu motiv |
| lat | decimal(10,7) | da |  |
| lng | decimal(10,7) | da |  |
| accuracy_m | int(10) unsigned | da |  |
| declared_location | varchar(255) | da |  |
| geo_reason | varchar(32) | da |  |
| notes | text | da |  |
| interests | varchar(1000) | da |  |
| objections | varchar(1000) | da |  |
| contact | varchar(255) | da |  |
| payment_promise_on | date | da |  |
| payment_promise_minor | bigint(20) unsigned | da |  |
| return_on | date | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## field_files
Fișiere private de teren (poze, contracte)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| owner_type | varchar(16) | nu | index |
| owner_id | bigint(20) unsigned | nu | index |
| uploaded_by | bigint(20) unsigned | nu |  |
| path | varchar(255) | nu | în storage/app/private, fără acces public |
| mime | varchar(64) | nu |  |
| size | int(10) unsigned | nu |  |
| sha256 | char(64) | nu | suma de control a fișierului |
| page | smallint(5) unsigned | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## contracts
Contracte încărcate, pe versiuni

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| company_id | bigint(20) unsigned | nu | index |
| outlet_id | bigint(20) unsigned | da |  |
| number | varchar(64) | da |  |
| version | smallint(5) unsigned | nu |  |
| signed_on | date | da |  |
| expires_on | date | da |  |
| note | varchar(1000) | da |  |
| uploaded_by | bigint(20) unsigned | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## stand_models
Catalogul modelelor de stand

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| name | varchar(255) | nu |  |
| dimensions | varchar(255) | da |  |
| capacity | varchar(255) | da |  |
| photo_path | varchar(255) | da |  |
| description | text | da |  |
| is_active | tinyint(1) | nu |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## stands
Standuri fizice

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| code | varchar(24) | nu | unic; identificatorul fizic de pe stand |
| stand_model_id | bigint(20) unsigned | da |  |
| owner | varchar(16) | nu |  |
| company_id | bigint(20) unsigned | nu | index |
| outlet_id | bigint(20) unsigned | da | index |
| status | varchar(16) | nu | index |
| installed_on | date | da |  |
| responsible_id | bigint(20) unsigned | da |  |
| assortment | text | da |  |
| goods_status | varchar(16) | da | expusă / livrată / facturată / custodie |
| last_checked_on | date | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## stand_events
Istoricul fiecărui stand

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| stand_id | bigint(20) unsigned | nu | index |
| type | varchar(16) | nu |  |
| user_id | bigint(20) unsigned | nu |  |
| outlet_id | bigint(20) unsigned | da |  |
| note | varchar(1000) | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## agent_tasks
Sarcini ale agenților (apeluri de scadență, vizite, sarcini de la administrator, poze mașină)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| agent_id | bigint(20) unsigned | nu | index |
| type | varchar(16) | nu | index |
| title | varchar(255) | nu |  |
| details | varchar(1000) | da |  |
| company_id | bigint(20) unsigned | da | index |
| prospect_id | bigint(20) unsigned | da |  |
| invoice_id | bigint(20) unsigned | da | index |
| due_on | date | da | index |
| status | varchar(12) | nu | index |
| result | varchar(16) | da |  |
| result_note | varchar(1000) | da |  |
| closed_at | timestamp | da |  |
| dedup_key | varchar(80) | da | unic; regulile automate nu creează aceeași sarcină de două ori |
| created_by | bigint(20) unsigned | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## call_logs
Apeluri inițiate din aplicație și rezultatul ales de agent

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| agent_task_id | bigint(20) unsigned | da | index |
| agent_id | bigint(20) unsigned | nu | index |
| company_id | bigint(20) unsigned | da | index |
| invoice_id | bigint(20) unsigned | da |  |
| phone | varchar(32) | nu |  |
| initiated_at | timestamp | nu | ora apăsării butonului; conectarea și durata nu sunt confirmate |
| result | varchar(16) | da |  |
| promise_on | date | da |  |
| callback_on | date | da |  |
| note | varchar(1000) | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## car_reports
Raportul săptămânal cu pozele mașinii de firmă

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| id | bigint(20) unsigned | nu | cheie primară |
| agent_id | bigint(20) unsigned | nu | index |
| week | varchar(8) | nu | săptămâna ISO în Europe/Chisinau |
| car_plate | varchar(16) | da |  |
| status | varchar(12) | nu | index |
| is_late | tinyint(1) | nu | lipseau pozele luni la 09:00 |
| submitted_at | timestamp | da |  |
| reviewed_by | bigint(20) unsigned | da |  |
| reviewed_at | timestamp | da |  |
| reject_reason | varchar(500) | da |  |
| reminded_at | timestamp | da |  |
| late_notified_at | timestamp | da |  |
| created_at | timestamp | da |  |
| updated_at | timestamp | da |  |

## users (adăugat în 0.2.0)

| Coloană | Tip | Gol permis | Observații |
|---|---|---|---|
| car_plate | varchar(16) | da | mașina de firmă a agentului; gol = fără regula săptămânală |
