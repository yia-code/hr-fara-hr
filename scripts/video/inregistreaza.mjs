// Записывает демо-видео: headless Edge + DevTools-протокол, кадры склеивает ffmpeg.
// Запуск: сервер на http://127.0.0.1:8000 с чистыми демо-данными (php artisan migrate:fresh --seed), затем
//   node scripts/video/inregistreaza.mjs [путь к msedge.exe] [путь к ffmpeg]
// Результат: docs/video/demo.mp4
import { spawn, execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const RADACINA = path.resolve(import.meta.dirname, '../..');
const SITE = process.env.SITE ?? 'http://127.0.0.1:8000';
const EDGE = process.argv[2] ?? 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const FFMPEG = process.argv[3] ?? 'ffmpeg';
const [LATIME, INALTIME] = [1366, 768];
const PORT = 9333;
const lucru = fs.mkdtempSync(path.join(os.tmpdir(), 'hr-video-'));
const cadre = path.join(lucru, 'cadre');
fs.mkdirSync(cadre);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

// --- браузер и протокол ---
const edge = spawn(EDGE, [
    '--headless=new', '--disable-gpu', '--hide-scrollbars', '--mute-audio', '--no-first-run',
    `--remote-debugging-port=${PORT}`, `--user-data-dir=${path.join(lucru, 'profil')}`,
    `--window-size=${LATIME},${INALTIME}`, 'about:blank',
], { stdio: 'ignore' });

let tinte;
for (let i = 0; i < 50 && !tinte; i++) {
    await sleep(200);
    tinte = await fetch(`http://127.0.0.1:${PORT}/json/list`).then((r) => r.json()).catch(() => null);
}
const ws = new WebSocket(tinte.find((t) => t.type === 'page').webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener('open', r));
let id = 0;
const asteapta = new Map();
const ascultatori = [];
ws.addEventListener('message', ({ data }) => {
    const m = JSON.parse(data);
    if (m.id && asteapta.has(m.id)) {
        const [ok, err] = asteapta.get(m.id);
        asteapta.delete(m.id);
        m.error ? err(new Error(m.error.message)) : ok(m.result);
    } else if (m.method) {
        ascultatori.forEach((f) => f(m));
    }
});
const cdp = (method, params = {}) => new Promise((ok, err) => {
    asteapta.set(++id, [ok, err]);
    ws.send(JSON.stringify({ id, method, params }));
});

// --- кадры: экран снимается только при изменениях, длительность кадра = время до следующего ---
const lista = [];
let filmam = true;
let taietura = false;
ascultatori.push(async (m) => {
    if (m.method !== 'Page.screencastFrame') return;
    const { data, metadata, sessionId } = m.params;
    cdp('Page.screencastFrameAck', { sessionId });
    if (!filmam) return;
    const fisier = path.join(cadre, `${String(lista.length).padStart(5, '0')}.jpg`);
    fs.writeFileSync(fisier, Buffer.from(data, 'base64'));
    lista.push({ fisier, t: metadata.timestamp, taietura });
    taietura = false;
});

await cdp('Page.enable');
await cdp('Runtime.enable');
await cdp('Page.setBypassCSP', { enabled: true }); // страницы документов со строгим CSP, иначе титры без стилей
await cdp('Emulation.setDeviceMetricsOverride', { width: LATIME, height: INALTIME, deviceScaleFactor: 1, mobile: false });
await cdp('Page.addScriptToEvaluateOnNewDocument', { source: fs.readFileSync(path.join(import.meta.dirname, 'pagina.js'), 'utf8') });

async function js(cod) {
    const r = await cdp('Runtime.evaluate', { expression: `(async () => { ${cod} })()`, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description ?? r.exceptionDetails.text);
    return r.result.value;
}
let titluCurent = '';
async function deschide(url) {
    const incarcat = new Promise((r) => ascultatori.push((m) => m.method === 'Page.loadEventFired' && r()));
    await cdp('Page.navigate', { url: SITE + url });
    await incarcat;
    if (titluCurent) await js(`V.titlu(${JSON.stringify(titluCurent)})`); // при полной загрузке титр теряется
    await sleep(500);
}
const start = Date.now();
let pauza = 0; // время за кадром не входит в хронометраж
async function titlu(text, ms = 0) {
    console.log(((Date.now() - start - pauza) / 1000).toFixed(1).padStart(6), text);
    titluCurent = text;
    await js(`V.titlu(${JSON.stringify(text)})`);
    await sleep(ms);
}
// Служебные действия, которые зритель не видит (склейка).
async function pesteCadru(fn) {
    const t0 = Date.now();
    filmam = false;
    await fn();
    await sleep(300);
    pauza += Date.now() - t0;
    filmam = true;
    taietura = true;
    await js(`V.titlu(${JSON.stringify(titluCurent)})`);
    await sleep(400);
}

// --- сценарий ---
async function scenariu() {
    await deschide('/azi');
    await js(`V.rol('Victor')`);
    await js(`V.card(\`<h1>HR fără HR</h1>
        <p>Specialista HR pleacă în concediu de maternitate. Firma nu angajează pe altcineva.</p>
        <p>Rutina o face aplicația. Deciziile și semnăturile rămân oamenilor.</p>
        <small>Nistru Demo SRL · firmă și oameni fictivi · Codul muncii al Republicii Moldova</small>\`)`);
    await cdp('Page.startScreencast', { format: 'jpeg', quality: 88, maxWidth: LATIME, maxHeight: INALTIME });
    await sleep(4300);
    await js('V.ascundeCard()');
    await titlu('Fiecare pas are o etichetă: AUTOMAT face aplicația, OM decide un om.', 600);
    await js(`await V.accent(document.querySelector('footer'), 2600)`);

    // Angajare
    await js(`await V.meniu('/angajari')`);
    await titlu('Angajare: directorul scrie liber, ca într-un mesaj.');
    await js(`await V.scrie('#text', 'Angajăm pe Ana Sandu, manager de vânzări în Vânzări, 16 000 lei, din 16 decembrie, probă 3 luni', 12)`);
    await js(`await V.buton('Completează din text')`);
    await titlu('Aplicația completează formularul. Directorul verifică și confirmă.', 1500);
    await js(`await V.buton('Confirm și creez dosarul')`);
    await sleep(1200);
    await titlu('Candidatul primește un link și își completează singur datele.', 1200);
    const link = await js(`const a = await V.gaseste('ancheta candidatului', null, 'a'); await V.arata(a); return a.getAttribute('href')`);
    await deschide(new URL(link).pathname);
    await js(`await V.scrie('#idnp', '2000000000428', 25); await V.seteaza('#adresa', 'or. Chișinău, str. Exemplu 1');
        await V.seteaza('#telefon', '+373 60 000 000'); await V.seteaza('#iban', 'MD79 XX00 0000 0000 0000 0042')`);
    await titlu('IDNP și IBAN se verifică după cifrele de control.', 300);
    await js(`await V.buton('Trimite datele')`);
    await sleep(1500);
    await deschide('/azi');
    await titlu('Contractul și datele pentru IRM19 sunt deja pregătite. Directorul doar semnează.', 900);
    const doc = await js(`const a = await V.gaseste('Vezi documentul', 'contractul cu Ana'); await V.arata(a); return a.getAttribute('href')`);
    await deschide(doc);
    await titlu('Contractul e completat din datele anchetei: nimic nu se tastează de două ori.', 2800);
    titluCurent = '';
    await deschide('/azi');
    await titlu('Directorul semnează. Restul vine singur.');
    await js(`await V.buton('Semnat de ambele părți', 'Ana Sandu')`);
    await titlu('Ordinul, echipamentul și IRM19 devin sarcini cu termen. „Ziua următoare” arată ce face aplicația singură.', 1200);
    await js(`await V.buton('Ziua următoare'); await V.buton('Ziua următoare')`);
    await js(`await V.meniu('/angajari')`);
    await titlu('În prima zi de muncă Ana devine salariat activ.');
    await js(`await V.accent(V.sectiune('Ana Sandu'), 2200)`);

    // Concediu
    await titlu('Concediu: Olga cere două zile.');
    await js(`await V.rol('Olga'); await V.meniu('/concedii')`);
    await js(`await V.scrie('#text', 'Aș vrea liber pe 17 și 18 decembrie', 22); await V.buton('Completează')`);
    await sleep(700);
    await titlu('Fără conflicte: se aprobă automat, fără să deranjeze pe nimeni.');
    await js(`await V.buton('Trimite cererea')`);
    await sleep(1200);
    await titlu('Ion cere 21–30 decembrie.');
    await js(`await V.rol('Ion'); await V.scrie('#text', 'Vreau concediu de pe 21 până pe 30 decembrie', 18); await V.buton('Completează')`);
    await sleep(600);
    await titlu('Sărbătorile nu se scad. Doi colegi lipsesc deja: conflict în departament.');
    await js(`await V.jos(330)`);
    await sleep(2400);
    await titlu('Aplicația propune date fără conflict. Ion insistă, deci decide șefa.', 300);
    await js(`await V.buton('Trimite cererea')`);
    await sleep(900);
    await js(`await V.rol('Elena'); await V.jos(380)`);
    await titlu('Elena primește concluzia gata făcută și decide ea.', 2000);
    await js(`await V.buton('Aprob', 'Ion Rusu')`);
    await sleep(900);

    // Plecare
    await titlu('Plecare: Vlad își depune demisia.');
    await js(`await V.rol('Vlad'); await V.meniu('/plecari'); await V.buton('Înregistrează cererea'); await V.buton('Da, înregistrează')`);
    await titlu('Ultima zi, concediul nefolosit și compensația se calculează singure.', 2400);
    await titlu('4 documente și 8 sarcini: fiecare știe ce are de făcut și până când.');
    await js(`await V.jos(320)`);
    await sleep(2200);
    await pesteCadru(async () => {
        const pasi = [
            ['Victor', [['Semnat', 'ordinul de încetare: Vlad'], ['Semnat', 'adeverința: Vlad']]],
            ['Elena', [['Gata', 'Preia lucrările: Vlad']]],
            ['Andrei', [['Gata', 'Primește echipamentul: Vlad'], ['Gata', 'Închide accesele: Vlad']]],
            ['Maria', [['Confirm suma', 'Vlad'], ['Achitat', 'Achită deplin: Vlad'], ['Gata', 'IRM19: încetare Vlad']]],
        ];
        await js(`V.rol('Victor')`);
        await sleep(1500);
        await deschide('/azi');
        for (const [cine, butoane] of pasi) {
            await js(`await V.rol(${JSON.stringify(cine)})`);
            for (const [text, unde] of butoane) await js(`(await V.gaseste(${JSON.stringify(text)}, ${JSON.stringify(unde)})).click(); await V.sleep(1500)`);
        }
        await js(`await V.rol('Victor')`);
        for (let i = 0; i < 13; i++) await js(`(await V.gaseste('Ziua următoare')).click(); await V.sleep(1200)`);
    });
    await titlu('Șeful, IT și contabilul își fac partea. După ultima zi, dosarul se închide singur.');
    await js(`await V.buton('Ziua următoare'); await V.meniu('/plecari')`);
    await js(`await V.accent(V.sectiune('Vlad Cebotari'), 2800)`);

    await titlu('');
    await js(`V.card(\`<h1>Cine ce face</h1>
        <div class="coloane">
          <div class="coloana"><b style="background:#ccfbf1;color:#134e4a">AUTOMAT</b><ul>
            <li>calcule: zile, termene, compensații</li><li>contracte, ordine, IRM19</li>
            <li>verificări: IDNP, IBAN, conflicte</li><li>mesaje, amintiri, escaladări</li></ul></div>
          <div class="coloana"><b style="background:#fef3c7;color:#78350f">OM</b><ul>
            <li>deciziile: angajare, concediu</li><li>semnăturile</li>
            <li>banii: plata, suma finală</li><li>predarea lucrurilor și accesele</li></ul></div>
        </div>
        <small>Toate normele sunt pe ecranul „Reguli”. Înainte de folosire reală le verifică un jurist.</small>\`)`);
    await sleep(5500);
    await cdp('Page.stopScreencast');
}

try {
    await scenariu();
} finally {
    ws.close();
    edge.kill();
}

// --- склейка ---
const sfarsit = lista.at(-1).t + 2;
const concat = lista.map((c, i) => {
    const urm = lista[i + 1];
    const durata = urm ? (urm.taietura ? 0.4 : urm.t - c.t) : sfarsit - c.t;
    return `file '${c.fisier.replaceAll('\\', '/')}'\nduration ${Math.max(durata, 0.001).toFixed(4)}`;
}).join('\n') + `\nfile '${lista.at(-1).fisier.replaceAll('\\', '/')}'\n`;
fs.writeFileSync(path.join(lucru, 'cadre.txt'), concat);
const iesire = path.join(RADACINA, 'docs/video/demo.mp4');
fs.mkdirSync(path.dirname(iesire), { recursive: true });
execFileSync(FFMPEG, ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', path.join(lucru, 'cadre.txt'),
    '-vf', 'scale=1280:720:flags=lanczos:out_range=tv,setsar=1,fps=30,format=yuv420p', '-color_range', 'tv', '-c:v', 'libx264', '-preset', 'slow', '-crf', '20', '-movflags', '+faststart', iesire]);
fs.rmSync(lucru, { recursive: true, force: true });
console.log(`${lista.length} cadre, ${(sfarsit - lista[0].t).toFixed(1)} s -> ${iesire}`);
