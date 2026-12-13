@extends('acte.layout')
@section('continut')
<p>Datele se transcriu de contabil în formularul IRM19. Aplicația nu depune formularul.</p>
<table>
<tr><th>Eveniment</th><td>{{ $eveniment }}</td></tr>
<tr><th>Data evenimentului</th><td>{{ $dataEveniment->format('d.m.Y') }}</td></tr>
<tr><th>Termen de depunere</th><td><strong>{{ $termen->format('d.m.Y') }}</strong> ({{ $r->norma('irm19_zile') }} zile lucrătoare, {{ $r->articol('irm19_zile') }})</td></tr>
<tr><th>Angajator</th><td>{{ $r->firma('nume') }}, IDNO {{ $r->firma('idno') }}</td></tr>
<tr><th>Nume, prenume</th><td>{{ $a->nume }} {{ $a->prenume }}</td></tr>
<tr><th>IDNP</th><td>{{ $a->idnp }}</td></tr>
<tr><th>Funcția</th><td>{{ $a->functie }}</td></tr>
</table>
@endsection
