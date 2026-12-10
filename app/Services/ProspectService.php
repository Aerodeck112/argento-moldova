<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Outlet;
use App\Models\Prospect;

class ProspectService
{
    /**
     * Posibile duplicate. Firma se recunoaște după IDNO; punctul fizic după telefon sau adresă.
     * Același IDNO la altă adresă este o sucursală distinctă, nu un duplicat.
     *
     * @return list<array{kind: string, why: string, label: string, id: int}>
     */
    public function duplicates(array $in, ?int $ignoreId = null): array
    {
        $phone = Prospect::phoneKey($in['phone'] ?? null);
        $addr = Prospect::addressKey($in['district'] ?? null, $in['locality_name'] ?? null, $in['address'] ?? null);
        $idno = ($in['idno'] ?? '') !== '' ? $in['idno'] : null;
        $out = [];

        $q = Prospect::query()->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->where('status', '!=', 'rejected')
            ->where(function ($q) use ($phone, $addr, $idno) {
                $q->whereRaw('0 = 1');
                if ($phone) {
                    $q->orWhere('phone_key', $phone);
                }
                if ($addr) {
                    $q->orWhere('address_key', $addr);
                }
                if ($idno) {
                    $q->orWhere('idno', $idno);
                }
            });
        foreach ($q->limit(20)->get() as $p) {
            $samePlace = ($addr && $p->address_key === $addr) || ($phone && $p->phone_key === $phone);
            if (! $samePlace && $idno && $p->idno === $idno && $addr && $p->address_key && $p->address_key !== $addr) {
                $out[] = ['kind' => 'branch', 'why' => 'același IDNO, altă adresă (sucursală)', 'label' => $p->name.' — '.$p->locality_name.', '.$p->address, 'id' => $p->id];

                continue;
            }
            $why = $addr && $p->address_key === $addr ? 'aceeași adresă' : ($phone && $p->phone_key === $phone ? 'același telefon' : 'același IDNO');
            $out[] = ['kind' => 'duplicate', 'why' => $why, 'label' => $p->name.' — '.$p->locality_name.($p->address ? ', '.$p->address : ''), 'id' => $p->id];
        }

        if ($idno && ($c = Company::query()->where('idno', $idno)->first())) {
            $sameOutlet = $addr && Outlet::query()->where('company_id', $c->id)->get()->contains(fn ($o) => Prospect::addressKey($o->district, $o->locality_name, $o->street) === $addr);
            $out[] = ['kind' => $sameOutlet || ! $addr ? 'client' : 'branch', 'why' => $sameOutlet || ! $addr ? 'este deja client (același IDNO)' : 'client existent, punct nou', 'label' => $c->name, 'id' => $c->id];
        }

        return $out;
    }

    public function hasBlockingDuplicate(array $in, ?int $ignoreId = null): bool
    {
        return collect($this->duplicates($in, $ignoreId))->contains(fn ($d) => $d['kind'] !== 'branch');
    }
}
