<?php

namespace App\Services;

use App\Models\AgentTask;
use App\Models\CarReport;
use App\Models\Invoice;
use App\Models\OutboxEmail;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Reguli deterministe pentru agenți, rulate din cron. Sunt idempotente: o rulare ratată se recuperează
 * la următoarea, iar aceeași sarcină / notificare nu se creează de două ori (dedup_key, reminded_at, late_notified_at).
 */
class FieldRules
{
    public const TZ = 'Europe/Chisinau';

    /** Cu două zile înainte de scadență: sarcină de apel pentru agentul firmei, dacă soldul din 1C este pozitiv. */
    public function dueCalls(?Carbon $now = null): array
    {
        $today = ($now ?? now())->copy()->setTimezone(self::TZ)->startOfDay();
        $created = 0;
        $invoices = Invoice::query()->whereIn('status', ['open', 'partial'])->where('balance_minor', '>', 0)
            ->whereBetween('due_on', [$today->toDateString(), $today->copy()->addDays(2)->toDateString()]) // include zilele ratate de cron
            ->whereHas('company', fn ($q) => $q->whereNotNull('agent_id'))->with('company')->get();
        foreach ($invoices as $inv) {
            $task = AgentTask::query()->firstOrCreate(['dedup_key' => 'due:'.$inv->id], [
                'agent_id' => $inv->company->agent_id, 'type' => 'due_call', 'company_id' => $inv->company_id, 'invoice_id' => $inv->id,
                'title' => 'Apel de scadență: '.$inv->company->name, 'due_on' => $inv->due_on->copy()->subDays(2)->max($today)->toDateString(),
            ]);
            $created += $task->wasRecentlyCreated ? 1 : 0;
        }

        // Încasarea sau stornarea din 1C închide sarcina; plata parțială o lasă deschisă, cu soldul la zi (citit din factură la afișare).
        $closed = 0;
        foreach (AgentTask::query()->where('type', 'due_call')->where('status', 'open')->with('invoice')->get() as $t) {
            $inv = $t->invoice;
            if (! $inv || $inv->status === 'storno') {
                $t->update(['status' => 'done', 'result' => 'reversed', 'closed_at' => now(), 'result_note' => 'Factura a fost stornată în 1C.']);
                $closed++;
            } elseif ($inv->status === 'paid' || $inv->balance_minor <= 0) {
                $t->update(['status' => 'done', 'result' => 'paid', 'closed_at' => now(), 'result_note' => 'Factura apare achitată în 1C.']);
                $closed++;
            }
        }

        return ['created' => $created, 'closed' => $closed];
    }

    /**
     * Pozele mașinii de firmă. Vineri 17:00: dacă lipsesc pozele săptămânii, agentul este notificat.
     * Luni 09:00: dacă tot lipsesc, raportul devine „întârziat” și este notificat responsabilul (administratorii).
     */
    public function carPhotos(?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy()->setTimezone(self::TZ);
        $out = ['reminded' => 0, 'late' => 0];
        $agents = User::query()->where('role', 'agent')->where('is_active', true)->whereNotNull('car_plate')->where('car_plate', '!=', '')->get();
        if ($agents->isEmpty()) {
            return $out;
        }

        $monday = $now->copy()->startOfWeek(Carbon::MONDAY);
        // Regula se aplică din săptămâna în care a rulat prima dată: săptămânile dinainte nu sunt marcate retroactiv ca întârziate.
        $since = \App\Models\Setting::get('car_rule_since');
        if (! $since) {
            \App\Models\Setting::put('car_rule_since', $since = CarReport::weekOf($now));
        }
        $fridayCut = $monday->copy()->addDays(4)->setTime(17, 0);
        if ($now->gte($fridayCut)) {
            $week = CarReport::weekOf($now);
            foreach ($agents as $a) {
                $r = CarReport::query()->firstOrCreate(['agent_id' => $a->id, 'week' => $week], ['car_plate' => $a->car_plate, 'status' => 'missing']);
                if ($r->status === 'missing' && $r->reminded_at === null) {
                    AgentTask::query()->firstOrCreate(['dedup_key' => "car:{$a->id}:{$week}"], [
                        'agent_id' => $a->id, 'type' => 'car_photo', 'title' => "Poze mașină {$a->car_plate}, săptămâna {$week}",
                        'details' => 'Termen: luni, ora 09:00.', 'due_on' => $monday->copy()->addWeek()->toDateString(),
                    ]);
                    $this->mail($a->email, "Poze mașină — săptămâna {$week}", "Lipsesc pozele mașinii {$a->car_plate} pentru săptămâna {$week}. Termen: luni, ora 09:00. Le puteți trimite din aplicația de agent, secțiunea „Mașină”.", $r);
                    $r->update(['reminded_at' => now()]);
                    $out['reminded']++;
                }
            }
        }

        // Termenul săptămânii trecute: luni 09:00 din săptămâna curentă.
        if ($now->gte($monday->copy()->setTime(9, 0))) {
            $prev = CarReport::weekOf($monday->copy()->subDay());
            foreach ($prev >= $since ? $agents : [] as $a) {
                if ($a->created_at && $a->created_at->gt($monday)) {
                    continue; // agent adăugat după săptămâna respectivă
                }
                $r = CarReport::query()->firstOrCreate(['agent_id' => $a->id, 'week' => $prev], ['car_plate' => $a->car_plate, 'status' => 'missing']);
                if ($r->status === 'missing' && $r->late_notified_at === null) {
                    $r->update(['is_late' => true, 'late_notified_at' => now()]);
                    foreach (User::query()->where('role', 'admin')->where('is_active', true)->pluck('email') as $to) {
                        $this->mail($to, "Poze mașină întârziate — {$a->name}, {$prev}", "Agentul {$a->name} nu a trimis pozele mașinii {$a->car_plate} pentru săptămâna {$prev} până luni la 09:00.", $r);
                    }
                    $out['late']++;
                }
            }
        }

        return $out;
    }

    private function mail(string $to, string $subject, string $text, CarReport $r): void
    {
        OutboxEmail::query()->create(['to' => $to, 'subject' => $subject, 'body' => '<p>'.e($text).'</p>', 'template' => 'car_photo',
            'related_type' => CarReport::class, 'related_id' => $r->id]); // cron o expediază; în staging rămâne reținută
    }
}
