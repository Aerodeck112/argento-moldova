<div style="font-size:14px">
  <p style="font-size:22px;font-weight:800;margin:0 0 8px">{{ $s['score'] }} / 100</p>
  <table style="width:100%;border-collapse:collapse">@foreach($s['parts'] as $part)<tr style="border-top:1px solid rgba(120,120,120,.3)"><td style="padding:6px 8px 6px 0">{{ $part['label'] }}</td><td style="padding:6px 8px;white-space:nowrap"><strong>{{ $part['points'] }}</strong> / {{ $part['max'] }}</td><td style="padding:6px 0">{{ $part['why'] }}</td></tr>@endforeach</table>
  <p style="margin:12px 0 0"><strong>Sursă:</strong> {{ $p->source }} · {{ $p->verified_on ? 'verificat la '.$p->verified_on->format('d.m.Y') : 'neverificat la sursă' }}</p>
  <p style="margin:4px 0 0"><strong>Confirmat pe teren:</strong> {{ $p->confirmed ? implode(', ', array_map(fn ($k) => ['name' => 'denumire', 'address' => 'adresă', 'phone' => 'telefon'][$k] ?? $k, $p->confirmed)) : 'nimic încă — datele provin din sursă și nu au fost verificate de un agent' }}</p>
  <p style="margin:12px 0 0;font-size:12px;opacity:.75">Scorul este o regulă fixă, nu o estimare a vânzărilor. Radar nu trimite nicio comunicare către firmă.</p>
</div>
