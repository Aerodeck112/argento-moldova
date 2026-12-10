<?php

namespace App\Domain\Onec;

/**
 * Contractul de schimb cu 1C, independent de transport (HTTP, fișiere, OData). Adaptorul real se scrie
 * după ce versiunea și accesul la instanța 1C sunt confirmate; până atunci rulează adaptorul simulat.
 * Sumele circulă ca zecimale cu punct („123.90”), cantitățile ca numere, datele ISO 8601.
 */
interface OnecAdapter
{
    public function name(): string;

    /** @return list<array{sku: ?string, onec_id: ?string, warehouse: string, qty: float|int|string, as_of: string}> */
    public function fetchStock(): array;

    /**
     * @return list<array{ref: string, number: string, partner_id: ?string, idno: ?string, order_key: ?string, issued_on: string, due_on: ?string,
     *     total: string, status?: string, lines: list<array{sku: ?string, name: string, qty: float|int|string, price: string, total: string}>}>
     */
    public function fetchInvoices(?string $cursor): array;

    /** @return list<array{ref: string, invoice_ref: ?string, partner_id: ?string, paid_on: string, amount: string}> */
    public function fetchPayments(?string $cursor): array;

    /**
     * Trimite comanda. Trebuie să fie idempotent pe $idempotencyKey.
     *
     * @return array{ref: string} referința documentului din 1C
     *
     * @throws OnecTimeout rezultat necunoscut: se reconciliază cu findOrder() înainte de retrimitere
     * @throws OnecMappingError articol/partener negăsit: nu se reîncearcă automat
     * @throws OnecUnavailable 1C nu răspunde: se reîncearcă
     */
    public function pushOrder(array $document, string $idempotencyKey): array;

    /** @return ?array{ref: string} documentul existent în 1C pentru cheia dată, dacă există */
    public function findOrder(string $idempotencyKey): ?array;
}
