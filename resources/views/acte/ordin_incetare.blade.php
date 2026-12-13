@extends('acte.layout')
@section('continut')
<p>În baza cererii de demisie din {{ $plecare->data_cerere->format('d.m.Y') }} (Codul muncii, {{ $r->articol('preaviz_zile') }}), contractul individual de muncă al salariatului <strong>{{ $a->numeComplet() }}</strong>, {{ $a->functie }}, încetează. Ultima zi de muncă: <strong>{{ $plecare->ultima_zi->format('d.m.Y') }}</strong>.</p>
@if ($plecare->zile_nefolosite >= 0)
<p>Concediu nefolosit: {{ number_format($plecare->zile_nefolosite, 2, ',', ' ') }} zile. Compensație estimată: {{ number_format($plecare->compensatie, 2, ',', ' ') }} lei. Suma finală o confirmă contabilul.</p>
@else
<p>Concediu folosit în avans: {{ number_format(abs($plecare->zile_nefolosite), 2, ',', ' ') }} zile. Decontarea o stabilește contabilul.</p>
@endif
<p>Achitarea deplină se face în ultima zi de muncă (Codul muncii, art. 143).</p>
<div class="semnaturi"><div>Director</div><div>Am luat cunoștință: {{ $a->numeComplet() }}</div></div>
@endsection
