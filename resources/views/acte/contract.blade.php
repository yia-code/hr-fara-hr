@extends('acte.layout')
@section('continut')
<p><strong>{{ $r->firma('nume') }}</strong>, în calitate de angajator, și <strong>{{ $a->numeComplet() }}</strong>, IDNP {{ $a->idnp }}, domiciliu: {{ $a->adresa }}, în calitate de salariat, au încheiat prezentul contract.</p>
<h2>1. Funcția și locul de muncă</h2>
<p>Salariatul este angajat în funcția de {{ $a->functie }}@if ($a->departament), departamentul {{ $a->departament->nume }}@endif. Locul de muncă: {{ $r->firma('adresa') }}.</p>
<h2>2. Durata</h2>
<p>Contractul se încheie pe durată nedeterminată. Prima zi de muncă: {{ $a->data_angajare->format('d.m.Y') }}.</p>
<h2>3. Perioada de probă</h2>
<p>@if ($a->sfarsit_proba)Perioada de probă durează până la {{ $a->sfarsit_proba->format('d.m.Y') }} inclusiv (Codul muncii, {{ $r->articol('proba_luni_max') }}).@else Fără perioadă de probă.@endif</p>
<h2>4. Salariul</h2>
<p>Salariul lunar este de {{ number_format($a->salariu, 0, ',', ' ') }} lei și se plătește în contul {{ $a->iban }}.</p>
<h2>5. Concediul anual</h2>
<p>Salariatul are dreptul la {{ $r->norma('concediu_zile_an') }} zile calendaristice de concediu anual plătit, fără zilele de sărbătoare nelucrătoare (Codul muncii, {{ $r->articol('concediu_zile_an') }}).</p>
<h2>6. Demisia</h2>
<p>Salariatul anunță demisia cu {{ $a->conducere ? $r->norma('preaviz_conducere_luni').' lună' : $r->norma('preaviz_zile').' zile calendaristice' }} înainte (Codul muncii, {{ $r->articol('preaviz_zile') }}).</p>
<p>Contractul este întocmit în două exemplare, câte unul pentru fiecare parte.</p>
<div class="semnaturi"><div>Angajator</div><div>Salariat: {{ $a->numeComplet() }}</div></div>
@endsection
