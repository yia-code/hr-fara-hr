<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="utf-8">
<title>{{ $titlu }}: {{ $a->numeComplet() }}</title>
<style>
@page { size: A4; margin: 20mm }
body { font: 12pt/1.5 Georgia, 'Times New Roman', serif; color: #111; max-width: 170mm; margin: 10mm auto }
h1 { font-size: 16pt; text-align: center; margin: 12mm 0 2mm }
h2 { font-size: 12pt; margin: 6mm 0 1mm }
p { margin: 2mm 0 }
table { width: 100%; border-collapse: collapse; margin: 4mm 0 }
th, td { border: 1px solid #999; padding: 2mm 3mm; text-align: left; vertical-align: top }
.centru { text-align: center }
.semnaturi { display: flex; justify-content: space-between; gap: 20mm; margin-top: 16mm; break-inside: avoid }
.semnaturi div { flex: 1; border-top: 1px solid #111; padding-top: 2mm }
footer { margin-top: 12mm; font-size: 9pt; color: #555 }
@media print { body { margin: 0; max-width: none } }
</style>
</head>
<body>
<header><strong>{{ $r->firma('nume') }}</strong><br>IDNO {{ $r->firma('idno') }}<br>{{ $r->firma('adresa') }}</header>
<h1>{{ $titlu }}</h1>
<p class="centru">nr. ______ din {{ $data->format('d.m.Y') }}</p>
@yield('continut')
<footer>Proiect pregătit automat. Se verifică de un om înainte de semnare.</footer>
</body>
</html>
