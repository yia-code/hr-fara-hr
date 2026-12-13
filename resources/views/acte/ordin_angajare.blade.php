@extends('acte.layout')
@section('continut')
<p>În baza contractului individual de muncă, <strong>{{ $a->numeComplet() }}</strong> se angajează în funcția de {{ $a->functie }} din {{ $a->data_angajare->format('d.m.Y') }}, cu salariul lunar de {{ number_format($a->salariu, 0, ',', ' ') }} lei.</p>
@if ($a->sfarsit_proba)<p>Perioada de probă: până la {{ $a->sfarsit_proba->format('d.m.Y') }} inclusiv.</p>@endif
<p>Ordinul se aduce la cunoștința salariatului până la {{ $termen->format('d.m.Y') }} (Codul muncii, {{ $r->articol('ordin_angajare_zile') }}).</p>
<div class="semnaturi"><div>Director</div><div>Am luat cunoștință: {{ $a->numeComplet() }}</div></div>
@endsection
