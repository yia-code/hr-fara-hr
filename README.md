# HR fără HR

Mini-aplicație HR pentru o firmă mică din Republica Moldova, care rămâne fără specialist HR:
specialista pleacă în concediu de maternitate, iar firma nu angajează pe altcineva.

Munca ei se împarte așa:

- **rutina o face aplicația**: calcule, termene, contracte și ordine, verificări, mesaje, amintiri;
- **datele le introduce cine le are**: candidatul își completează singur ancheta, salariatul își cere singur concediul;
- **deciziile și semnăturile rămân oamenilor**: directorul, șeful de departament, contabilul, IT.

Pe fiecare pas se vede cine l-a făcut: eticheta **AUTOMAT** (aplicația) sau **OM** (un om).
Asta e răspunsul direct la întrebarea „ce face aplicația singură și ce rămâne omului”.

Firma (Nistru Demo SRL) și toți oamenii sunt fictivi.

## Demo online

**https://hr-fara-hr.onrender.com**: fără instalare, fără parolă. Rolul se alege din lista „Sunt” din colțul de sus.

Site-ul rulează pe un plan gratuit și este ținut treaz de [`.github/workflows/treaz.yml`](.github/workflows/treaz.yml), care îl deschide la fiecare 10 minute.
În fiecare noapte (03:00 UTC) și la fiecare repornire datele revin la starea demo inițială (14.12.2026), deci nu stricați nimic dacă apăsați orice.
Datele sunt comune pentru toți vizitatorii; rolul ales este al fiecăruia.
Demo-ul online folosește analizorul local, fără Claude.

## Video și capturi de ecran

- Video demo, 1:40, cu titluri: [`docs/video/demo.mp4`](docs/video/demo.mp4). Scenariul și textul pentru voce: [`docs/video/scenariu.md`](docs/video/scenariu.md).
- Capturi de ecran: [`docs/screenshots/`](docs/screenshots/), refăcute cu `node scripts/video/capturi.mjs` pe date demo curate.

| Ecran | Ce arată |
|---|---|
| ![Azi](docs/screenshots/01-azi.png) | **Azi**: ce am de făcut eu și ce a făcut aplicația singură |
| ![Concedii](docs/screenshots/03-concedii.png) | **Concedii**: cerere în text liber, calcul, conflicte, calendarul echipei |
| ![Decizia șefei](docs/screenshots/03b-concedii-decizie.png) | **Decizia șefei**: concluzia gata făcută, decizia e a omului |
| ![Plecări](docs/screenshots/04-plecari.png) | **Plecări**: ultima zi, compensația, documente și sarcini până la închiderea dosarului |
| ![Angajări](docs/screenshots/02-angajari.png) | **Angajări**: dosarul candidatului și pașii lui |
| ![Ancheta](docs/screenshots/08-ancheta.png) | **Ancheta** candidatului, fără cont și fără parolă |
| ![Reguli](docs/screenshots/07-reguli.png) | **Reguli**: toate normele, cu articolul din Codul muncii |

## Pornire

### 1. Ce trebuie instalat

| Program | Versiune | Verificare |
|---|---|---|
| PHP | 8.3 sau mai nou, cu extensiile `pdo_sqlite`, `sqlite3`, `mbstring`, `intl`, `fileinfo`, `openssl`, `curl`, `zip` | `php -v` și `php -m` |
| Composer | 2.x | `composer -V` |
| Node.js | 20 sau mai nou (cu npm) | `node -v` |
| Git | oricare (opțional, se poate descărca ZIP) | `git --version` |

Baza de date este SQLite, un fișier în proiect: nu trebuie instalat niciun server de baze de date.

**Windows** (PowerShell):

```powershell
winget install PHP.PHP.8.4
winget install OpenJS.NodeJS.LTS
winget install Git.Git
```

Apoi Composer de pe https://getcomposer.org/download/ (Composer-Setup.exe).
Dacă `php -m` nu arată `pdo_sqlite`, `intl`, `fileinfo` etc.: deschideți `php.ini` (calea o arată `php --ini`)
și scoateți `;` din fața rândurilor `extension=pdo_sqlite`, `extension=sqlite3`, `extension=intl`, `extension=fileinfo`,
`extension=mbstring`, `extension=openssl`, `extension=curl`, `extension=zip`.
Dacă lipsește `php.ini`, copiați `php.ini-development` în `php.ini`. Redeschideți terminalul după instalări.

**macOS**: `brew install php composer node`. **Ubuntu/Debian**: `sudo apt install php php-sqlite3 php-mbstring php-intl php-xml php-curl php-zip composer nodejs npm`.

### 2. Descărcare

```bash
git clone https://github.com/yia-code/hr-fara-hr.git hr-fara-hr
cd hr-fara-hr
```

Fără Git: pe pagina proiectului **Code → Download ZIP**, dezarhivați și deschideți terminalul în acel dosar.

### 3. Instalare (o singură dată, 1–3 minute)

```bash
composer setup
```

Comanda face totul: instalează dependențele PHP și JS, creează `.env` și cheia aplicației,
creează baza SQLite cu datele demo (9 oameni, 3 departamente, concedii deja aprobate) și construiește interfața.

### 4. Pornire

```bash
composer demo
```

Deschideți **http://127.0.0.1:8000**. Oprire: `Ctrl+C` în terminal.

Nu e nevoie de parolă. Rolul se alege din lista „Sunt” din colțul de sus.
Data demo este **luni, 14 decembrie 2026**. Butonul **„Ziua următoare →”** mută data cu o zi și rulează automatizările zilei.
În producție aceleași automatizări le rulează `php artisan hr:zilnic` în fiecare zi la 07:00 (scheduler-ul Laravel).

Pentru a reveni la datele demo inițiale: `php artisan migrate:fresh --seed`.

Opțional: pentru ca textul liber să-l citească Claude în loc de analizorul local, puneți cheia în `.env`: `ANTHROPIC_API_KEY=...`.

### Găzduire

Proiectul are `Dockerfile` și `render.yaml`. Pe [Render](https://render.com): **New → Blueprint**, alegeți acest repository, **Deploy**.
Orice alt hosting cu Docker merge la fel: containerul ascultă pe `PORT` (implicit 10000) și pornește cu date demo curate.

### Probleme frecvente

| Mesaj | Soluție |
|---|---|
| `could not find driver` | lipsește extensia `pdo_sqlite`: activați-o în `php.ini` (vezi pasul 1) |
| `ext-intl` / `ext-fileinfo` is missing | activați extensia în `php.ini` |
| `Vite manifest not found` | rulați `npm install` și `npm run build` |
| portul 8000 e ocupat | `php artisan serve --port=8080` și deschideți http://127.0.0.1:8080 |
| pagina arată date vechi | `php artisan migrate:fresh --seed` |

### Ce să încercați

1. **Concediu cu conflict.** Ca *Ion Rusu*, pe „Concedii”, scrieți `Vreau concediu de pe 21 până pe 30 decembrie`.
   Crăciunul nu se scade, doi colegi lipsesc deja, iar aplicația propune alte date. Apoi, ca *Elena Ciobanu*, decideți.
2. **Concediu scurt.** Ca *Olga Rotaru*, cereți 1–3 zile fără conflict: se aprobă automat.
3. **Angajare.** Ca *Victor Munteanu* (director), pe „Angajări”, scrieți de exemplu
   `Angajăm pe Ana Sandu, programator, 18 000 lei, din 16 decembrie, probă 3 luni`.
   Deschideți linkul anchetei și completați-o. IDNP de test: `2000000000428`, IBAN de test: `MD79XX000000000000000042`.
   Semnați contractul pe „Azi”, apoi apăsați „Ziua următoare” până la prima zi de muncă.
4. **Plecare.** Ca *Vlad Cebotari*, înregistrați demisia. Sarcinile apar la director, șef, IT și contabil.
   Dosarul se închide după ultima zi, când toate sunt făcute. Demisia se poate retrage în 7 zile:
   concediile anulate din cauza ei revin atunci la loc.

Ordinea contează pentru scenariul 1: conflictul există cât timp în departamentul Dezvoltare rămân mai puțin de 2 oameni.
Dacă angajați întâi pe cineva în Dezvoltare, conflictul dispare, și asta e corect.

## Cele trei procese

| Proces | AUTOMAT (aplicația) | OM (oamenii) |
|---|---|---|
| **Angajare** | citește textul directorului; trimite ancheta; verifică IDNP și IBAN; pregătește contractul, ordinul și datele pentru IRM19; calculează sfârșitul probei; face sarcini cu termen; activează salariatul în prima zi; amintește de sfârșitul probei | directorul decide și semnează; candidatul completează ancheta; IT pregătește echipamentul; contabilul depune IRM19 |
| **Concediu** | calculează zilele fără sărbători, inclusiv Paștele; verifică soldul, regula celor 14 zile și prezența minimă în departament; propune date fără conflict; aprobă singur concediile scurte fără conflict; trimite cererea la șef, iar după 2 zile fără răspuns la director; pregătește ordinul; pune termenul plății cu 3 zile înainte, mutat pe ziua lucrătoare anterioară | șeful sau directorul aprobă ori refuză (refuzul cere motiv); directorul semnează ordinul; contabilul plătește |
| **Plecare** (demisie) | calculează ultima zi (14 zile, o lună pentru conducere), concediul nefolosit și compensația estimată; anulează sau scurtează concediile de după ultima zi; pregătește ordinul de încetare, adeverința, lista de predare și datele pentru IRM19; face 8 sarcini; închide dosarul; trece salariatul la plecați; mută sarcinile rămase la director | directorul semnează; șeful preia lucrările; IT primește echipamentul și închide accesele; contabilul confirmă suma și achită |

Concedierea la inițiativa firmei **nu este automatizată**: riscul juridic e prea mare, iar aplicația spune asta direct.

## Regulile și juristul

Toate normele din Codul muncii al Republicii Moldova sunt într-un singur loc, pe ecranul **„Reguli”**, cu articolul și anul verificării.
Directorul le poate schimba fără programator, iar în bază se păstrează doar diferențele față de valorile implicite din `config/hr.php`.

**Înainte de folosire reală, normele trebuie verificate o dată de un jurist.** Am verificat sursele publice disponibile.
Câteva valori sunt marcate pe ecran ca **„neconfirmat”**:

- durata maximă a concediului neplătit (60 de zile);
- numărul mediu de zile calendaristice pe lună pentru compensație (29,4);
- regula „luna incompletă de la 15 zile se socotește întreagă”.

Formula cifrei de control IDNP a fost verificată pe un exemplu public de IDNO, nu pe un document oficial.
Compensația este o estimare: suma finală o confirmă contabilul, iar aplicația îi cere asta înainte de plată.

## Inteligența artificială

Textul liber (cererea de concediu, mesajul directorului despre angajare) îl citește un analizor local, fără rețea.
Dacă în `.env` se pune `ANTHROPIC_API_KEY`, textul îl citește Claude (`claude-opus-5-5`, configurabil prin `ANTHROPIC_MODEL`).
Dacă Claude nu răspunde, aplicația revine la analizorul local.

Claude doar completează formularul, pe care omul îl verifică. **Zilele, termenele, banii și regulile le calculează codul**, nu modelul.
Pe ecran scrie cine a citit textul. În jurnal se salvează doar tipul erorii, fără text personal.

## Structura

```
app/Hr/                 logica de domeniu, fără HTTP
  Reguli.php            normele din config/hr.php + modificările directorului
  Calendar.php          sărbători (Paștele ortodox, Paștele Blajinilor, hramul), zile lucrătoare
  Calcule.php           probă, termene, ultima zi, sold, concediu nefolosit, compensație
  Validari.php          IDNP, IBAN
  Acte.php              documentele (resources/views/acte)
  Procese/              ProcesAngajare, ProcesConcediu, ProcesPlecare, ProcesSarcini, Automatizari
  Analiza/              analizorul local și cel cu Claude
app/Http/Controllers/   ecranele: Azi, Angajări, Concedii, Plecări, Oameni, Mesaje, Reguli
resources/js/Pages/     Vue 3 + Inertia, Tailwind
scripts/video/          înregistrarea automată a video-ului
```

Stack: Laravel 13, Vue 3 (Inertia), Tailwind 4, Vite, SQLite.

## Teste

```bash
php artisan test
```

Sunt 83 de teste, care acoperă:

- calcule și calendar;
- cele trei procese de la început la sfârșit;
- drepturile pe roluri;
- ce date personale vede fiecare;
- ecranele;
- integrarea cu Claude, fără rețea.

În plus, toate trei procesele au fost parcurse în browser, cu fiecare rol.

## Ce nu este în această versiune

Lucrurile de mai jos sunt pașii următori, nu sunt ascunse:

- **autentificare cu parolă**: în demo rolul se alege dintr-o listă;
- **trimiterea reală a mesajelor**: e-mailurile se scriu în jurnal, pe ecranul „Mesaje”;
- **semnătura electronică**: semnarea se marchează manual;
- **depunerea automată a IRM19 la CNAS**: aplicația pregătește datele, contabilul le depune;
- **calculul salariului** și al indemnizațiilor exacte: aplicația dă termenul și o estimare, contabilul calculează;
- concedierea la inițiativa angajatorului, concediile de maternitate și de studii, cumulul de funcții, munca în ture.

## Drepturi de autor

© 2026 Greceanii Igor. Toate drepturile rezervate.

Codul este publicat doar pentru a fi văzut și evaluat. Fără acordul scris al autorului nu poate fi copiat, modificat, distribuit sau folosit, nici integral, nici parțial.
