<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyTerms;
use App\Models\Order;
use App\Models\StockReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aprobări distincte: client (firmă), condiții comerciale, livrare excepțională, comandă B2B.
 * Fiecare decizie păstrează inițiatorul, decidentul, motivul, data și instantaneul văzut la decizie.
 */
class ApprovalService
{
    public function requestOrderApproval(Order $order, ?User $by): Approval
    {
        return Approval::query()->create([
            'type' => 'order', 'subject_type' => Order::class, 'subject_id' => $order->id,
            'status' => 'pending', 'requested_by' => $by?->id,
            'snapshot' => $this->orderSnapshot($order),
        ]);
    }

    public function orderSnapshot(Order $order): array
    {
        $company = $order->company;
        $terms = $company?->activeTerms();

        return [
            'total_minor' => $order->total_minor, 'goods_total_minor' => $order->goods_total_minor,
            'payment_method' => $order->payment_method, 'payment_term_days' => $order->payment_term_days,
            'terms_version' => $order->terms_version, 'active_terms_version' => $terms?->version,
            'exposure' => $company?->exposure(),
        ];
    }

    public function decideOrder(Order $order, User $admin, string $decision, ?string $reason): void
    {
        $this->assertAdmin($admin);
        if ($decision !== 'approved' && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Refuzul sau cererea de corecții trebuie motivate.']);
        }
        if (! in_array($order->approval_status, ['pending', 'recheck'], true)) {
            throw ValidationException::withMessages(['order' => 'Comanda nu are o aprobare în așteptare.']);
        }
        if ($decision === 'approved' && $order->shipping_status !== 'priced' && $order->shipping_status !== 'quote_accepted') {
            throw ValidationException::withMessages(['order' => 'Costul transportului nu a fost încă acceptat de client.']);
        }
        DB::transaction(function () use ($order, $admin, $decision, $reason) {
            $ap = Approval::query()->where('type', 'order')->where('subject_type', Order::class)->where('subject_id', $order->id)->whereIn('status', ['pending'])->latest('id')->first()
                ?? $this->requestOrderApproval($order, null);
            $ap->update(['status' => $decision, 'decided_by' => $admin->id, 'decided_at' => now(), 'reason' => $reason, 'snapshot' => $this->orderSnapshot($order)]);
            $from = $order->status;
            if ($decision === 'approved') {
                $order->update(['approval_status' => 'approved', 'status' => 'confirmed', 'accounting_status' => 'approved']);
                $order->logEvent('approval', $from, 'confirmed', 'Comandă aprobată.', true);
                app(Mailer::class)->orderStatus($order);
            } else {
                $order->update(['approval_status' => 'rejected', 'status' => 'rejected']);
                StockReservation::query()->where('order_id', $order->id)->where('status', 'active')->update(['status' => 'released']);
                $order->logEvent('approval', $from, 'rejected', 'Comandă refuzată: '.$reason, true);
                app(Mailer::class)->orderStatus($order);
            }
            AuditLog::record('order.approval.'.$decision, $order, null, ['reason' => $reason]);
        });
    }

    /** Agentul (sau administratorul) trimite un set de condiții spre aprobare. */
    public function submitTerms(CompanyTerms $terms, User $by): Approval
    {
        if (! in_array($terms->status, ['draft', 'changes_requested'], true)) {
            throw ValidationException::withMessages(['terms' => 'Numai un draft poate fi trimis spre aprobare.']);
        }
        if ($terms->payment_term_days === CompanyTerms::TERM_DAYS_EXCEPTION && ! $terms->term_exception) {
            throw ValidationException::withMessages(['payment_term_days' => 'Termenul de 90 de zile se cere numai ca excepție, marcată explicit.']);
        }
        if (! in_array($terms->payment_term_days, [...CompanyTerms::TERM_DAYS, CompanyTerms::TERM_DAYS_EXCEPTION], true)) {
            throw ValidationException::withMessages(['payment_term_days' => 'Termen de plată nepermis.']);
        }
        $terms->update(['status' => 'pending', 'proposed_by' => $terms->proposed_by ?? $by->id]);
        AuditLog::record('terms.submitted', $terms);

        return Approval::query()->create([
            'type' => 'terms', 'subject_type' => CompanyTerms::class, 'subject_id' => $terms->id, 'status' => 'pending',
            'requested_by' => $by->id, 'justification' => $terms->justification, 'snapshot' => $this->termsSnapshot($terms),
        ]);
    }

    /** Ce vede administratorul: condiții actuale vs. cerute, expunere, comenzi afectate. */
    public function termsSnapshot(CompanyTerms $terms): array
    {
        $company = $terms->company;
        $current = $company->activeTerms();
        $fmt = fn (?CompanyTerms $t) => $t ? [
            'version' => $t->version, 'payment_term_days' => $t->payment_term_days, 'term_exception' => $t->term_exception,
            'pickup_only' => $t->pickup_only, 'valid_from' => $t->valid_from?->toDateString(), 'valid_to' => $t->valid_to?->toDateString(),
            'discounts' => $t->discounts()->with('category:id,name')->get()->map(fn ($d) => ['category' => $d->category?->name, 'category_id' => $d->category_id, 'bp' => $d->percent_bp])->all(),
            'items' => $t->itemExceptions()->with('variant:id,sku')->get()->map(fn ($i) => ['sku' => $i->variant?->sku, 'type' => $i->type, 'value' => $i->value])->all(),
        ] : null;

        return [
            'current' => $fmt($current), 'requested' => $fmt($terms), 'exposure' => $company->exposure(),
            'affected_orders' => $company->orders()->whereIn('status', ['awaiting_approval', 'awaiting_quote', 'confirmed', 'processing'])
                ->get(['id', 'number', 'status', 'total_minor', 'terms_version'])->toArray(),
        ];
    }

    public function decideTerms(CompanyTerms $terms, User $admin, string $decision, ?string $reason): void
    {
        $this->assertAdmin($admin);
        if (! in_array($decision, ['approved', 'rejected', 'changes_requested'], true)) {
            throw ValidationException::withMessages(['decision' => 'Decizie necunoscută.']);
        }
        if ($decision !== 'approved' && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Refuzul sau cererea de modificare trebuie motivate.']);
        }
        if ($terms->status !== 'pending') {
            throw ValidationException::withMessages(['terms' => 'Condițiile nu sunt în așteptare.']);
        }
        if ($decision === 'approved' && $terms->payment_term_days === CompanyTerms::TERM_DAYS_EXCEPTION && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Aprobarea excepției de 90 de zile trebuie motivată explicit.']);
        }
        DB::transaction(function () use ($terms, $admin, $decision, $reason) {
            $snapshot = $this->termsSnapshot($terms);
            if ($decision === 'approved') {
                // versiunile aprobate anterior care se suprapun devin „superseded”
                CompanyTerms::query()->where('company_id', $terms->company_id)->where('status', 'approved')->where('id', '!=', $terms->id)->update(['status' => 'superseded']);
            }
            $terms->update(['status' => $decision, 'decided_by' => $admin->id, 'decided_at' => now(), 'decision_reason' => $reason]);
            Approval::query()->where('type', 'terms')->where('subject_type', CompanyTerms::class)->where('subject_id', $terms->id)->where('status', 'pending')
                ->update(['status' => $decision, 'decided_by' => $admin->id, 'decided_at' => now(), 'reason' => $reason, 'snapshot' => json_encode($snapshot)]);
            AuditLog::record('terms.'.$decision, $terms, null, ['reason' => $reason, 'version' => $terms->version]);

            if ($decision === 'approved') {
                // schimbare relevantă înainte de expediere => reverificarea comenzilor neexpediate
                foreach ($terms->company->orders()->whereIn('status', ['confirmed', 'processing'])->where('approval_status', 'approved')->whereNull('onec_ref')->get() as $o) {
                    $o->update(['approval_status' => 'recheck', 'status' => 'awaiting_approval', 'accounting_status' => null]);
                    $o->logEvent('approval', 'confirmed', 'awaiting_approval', "Condițiile comerciale s-au schimbat (versiunea {$terms->version}); comanda trebuie reverificată.", false);
                }
            }
        });
    }

    public function decideCompany(Company $company, User $admin, string $decision, ?string $reason): void
    {
        $this->assertAdmin($admin);
        if ($decision !== 'approved' && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Refuzul trebuie motivat.']);
        }
        $before = ['status' => $company->status];
        $company->update(['status' => $decision, 'approved_by' => $admin->id, 'approved_at' => now(), 'decision_reason' => $reason]);
        Approval::query()->create(['type' => 'company', 'subject_type' => Company::class, 'subject_id' => $company->id, 'status' => $decision, 'decided_by' => $admin->id, 'decided_at' => now(), 'reason' => $reason]);
        AuditLog::record('company.'.$decision, $company, $before, ['status' => $decision, 'reason' => $reason]);
    }

    private function assertAdmin(User $u): void
    {
        abort_unless($u->isAdmin(), 403, 'Numai administratorul Argento poate decide aprobări.');
    }
}
