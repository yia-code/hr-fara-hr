@extends('acte.layout')
@section('continut')
<p>Se acordă salariatului <strong>{{ $a->numeComplet() }}</strong>, {{ $a->functie }}, {{ ['anual' => 'concediu anual plătit', 'medical' => 'concediu medical', 'neplatit' => 'concediu neplătit'][$concediu->tip] }} de la {{ $concediu->inceput->format('d.m.Y') }} până la {{ $concediu->sfarsit->format('d.m.Y') }} inclusiv, în total {{ $concediu->zile }} zile calendaristice, fără zilele de sărbătoare.</p>
@if ($termenPlata)<p>Indemnizația de concediu se plătește până la {{ $termenPlata->format('d.m.Y') }}, dacă părțile nu au convenit altă dată (Codul muncii, {{ $r->articol('indemnizatie_zile_inainte') }}).</p>@endif
<div class="semnaturi"><div>Director</div><div>Am luat cunoștință: {{ $a->numeComplet() }}</div></div>
@endsection
