# Video demo: scenariu

Fișier: `docs/video/demo.mp4`, 1280×720, 1:40, fără sunet, cu titluri în română.
Video-ul se înregistrează automat, din interfața reală a aplicației (vezi „Cum se reînregistrează”).

## Titluri și ce se vede

| Timp | Ce se vede | Titlu |
|---|---|---|
| 0:00 | Ecran de titlu | **HR fără HR.** Specialista HR pleacă în concediu de maternitate. Firma nu angajează pe altcineva. Rutina o face aplicația. Deciziile și semnăturile rămân oamenilor. |
| 0:04 | Ecranul „Azi” al directorului, legenda AUTOMAT / OM | Fiecare pas are o etichetă: AUTOMAT face aplicația, OM decide un om. |
| 0:08 | Directorul scrie un mesaj liber pe „Angajări” | Angajare: directorul scrie liber, ca într-un mesaj. |
| 0:13 | Formularul se completează din text | Aplicația completează formularul. Directorul verifică și confirmă. |
| 0:17 | Linkul către anchetă | Candidatul primește un link și își completează singur datele. |
| 0:21 | Ana completează ancheta | IDNP și IBAN se verifică după cifrele de control. |
| 0:26 | Sarcina de semnare a contractului | Contractul și datele pentru IRM19 sunt deja pregătite. Directorul doar semnează. |
| 0:28 | Contractul generat | Contractul e completat din datele anchetei: nimic nu se tastează de două ori. |
| 0:32 | Directorul semnează | Directorul semnează. Restul vine singur. |
| 0:35 | „Ziua următoare” de două ori | Ordinul, echipamentul și IRM19 devin sarcini cu termen. „Ziua următoare” arată ce face aplicația singură. |
| 0:41 | Dosarul Anei: „Activ” | În prima zi de muncă Ana devine salariat activ. |
| 0:44 | Olga scrie „Aș vrea liber pe 17 și 18 decembrie” | Concediu: Olga cere două zile. |
| 0:51 | Analiza: 2 zile, fără conflict | Fără conflicte: se aprobă automat, fără să deranjeze pe nimeni. |
| 0:54 | Ion scrie „Vreau concediu de pe 21 până pe 30 decembrie” | Ion cere 21–30 decembrie. |
| 1:00 | Analiza: 9 zile, Crăciunul nu se scade, doi colegi lipsesc | Sărbătorile nu se scad. Doi colegi lipsesc deja: conflict în departament. |
| 1:03 | Date alternative, Ion trimite totuși cererea | Aplicația propune date fără conflict. Ion insistă, deci decide șefa. |
| 1:08 | Elena vede concluzia și aprobă | Elena primește concluzia gata făcută și decide ea. |
| 1:12 | Vlad își înregistrează demisia | Plecare: Vlad își depune demisia. |
| 1:18 | Ultima zi, concediu nefolosit, compensație | Ultima zi, concediul nefolosit și compensația se calculează singure. |
| 1:21 | 4 documente și 8 sarcini | 4 documente și 8 sarcini: fiecare știe ce are de făcut și până când. |
| 1:24 | Sarcinile sunt făcute (tăietură), ultima zi, dosarul „Închis” | Șeful, IT și contabilul își fac partea. După ultima zi, dosarul se închide singur. |
| 1:32 | Ecran final: AUTOMAT / OM | **Cine ce face.** AUTOMAT: calcule, contracte și ordine, verificări, mesaje și amintiri. OM: decizii, semnături, bani, predarea lucrurilor. Toate normele sunt pe ecranul „Reguli”. Înainte de folosire reală le verifică un jurist. |

Timpii sunt aproximativi: reînregistrarea îi poate muta cu o secundă-două.

## Text pentru voce (opțional)

Dacă vreți să adăugați voce, textul de mai jos se citește liniștit în aproximativ un minut și jumătate.

> Specialista noastră de HR pleacă în concediu de maternitate, iar firma nu angajează pe altcineva. Așa că am împărțit munca: rutina o face aplicația, deciziile și semnăturile rămân oamenilor. Fiecare pas e marcat: AUTOMAT sau OM.
>
> Angajarea. Directorul scrie, ca într-un mesaj, pe cine angajează. Aplicația completează formularul, el verifică și confirmă. Candidatul primește un link și își introduce singur datele; IDNP-ul și IBAN-ul se verifică pe loc. Contractul și datele pentru IRM19 sunt gata, directorul doar semnează. În prima zi de muncă omul devine salariat activ, iar ordinul, echipamentul și IRM19 sunt sarcini cu termen pentru cine trebuie.
>
> Concediul. Olga cere două zile: nu e niciun conflict, așa că cererea se aprobă singură. Ion cere zece zile de sărbători. Aplicația nu scade Crăciunul din concediu, vede că doi colegi lipsesc deja și propune alte date. Ion insistă, deci decide șefa, care primește concluzia gata făcută.
>
> Plecarea. Vlad își depune demisia. Ultima zi, concediul nefolosit și compensația se calculează singure, apar patru documente și opt sarcini, fiecare cu responsabil și termen. După ultima zi, dosarul se închide singur.
>
> Pe scurt: aplicația face calculele, actele, verificările și amintirile. Oamenii decid, semnează și plătesc.

## Cum se reînregistrează

```bash
php artisan migrate:fresh --seed     # date demo curate, „azi” = 14.12.2026
php artisan serve                    # http://127.0.0.1:8000
node scripts/video/inregistreaza.mjs "C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe" ffmpeg
```

Scriptul pornește Microsoft Edge fără fereastră și apasă butoanele reale ale aplicației.
Cursorul și titlurile sunt desenate peste pagină, iar ffmpeg lipește cadrele în `docs/video/demo.mp4`.
Sarcinile de la sfârșitul plecării se fac în afara cadrului, ca să încapă în două minute.
După înregistrare, baza rămâne la 30.12.2026: rulați din nou `php artisan migrate:fresh --seed`.
