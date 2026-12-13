@extends('acte.layout')
@section('continut')
<p>Salariat: <strong>{{ $a->numeComplet() }}</strong>, {{ $a->functie }}. Ultima zi: {{ $plecare->ultima_zi->format('d.m.Y') }}.</p>
<table>
<tr><th>Denumire</th><th>Serie</th><th>Predat la angajare</th><th>Returnat</th></tr>
@forelse ($echipamente as $e)
<tr><td>{{ $e->denumire }}</td><td>{{ $e->serie ?? '-' }}</td><td>{{ $e->predat_la?->format('d.m.Y') ?? '-' }}</td><td>☐</td></tr>
@empty
<tr><td colspan="4">Nu are echipamente de returnat.</td></tr>
@endforelse
<tr><td colspan="3">Accese închise (e-mail, sisteme)</td><td>☐</td></tr>
<tr><td colspan="3">Lucrările predate șefului de departament</td><td>☐</td></tr>
</table>
<div class="semnaturi"><div>A predat: {{ $a->numeComplet() }}</div><div>A primit</div></div>
@endsection
