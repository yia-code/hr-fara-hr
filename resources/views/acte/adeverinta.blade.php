@extends('acte.layout')
@section('continut')
<p>Prin prezenta se confirmă că <strong>{{ $a->numeComplet() }}</strong>@if ($a->idnp), IDNP {{ $a->idnp }},@endif a lucrat la {{ $r->firma('nume') }} în funcția de {{ $a->functie }} de la {{ $a->data_angajare->format('d.m.Y') }} până la {{ $plecare->ultima_zi->format('d.m.Y') }}.</p>
<p>Adeverința se eliberează pentru a fi prezentată la cerere.</p>
<div class="semnaturi"><div>Director</div><div>L.Ș.</div></div>
@endsection
