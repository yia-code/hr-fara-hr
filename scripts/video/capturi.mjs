// Снимки экранов для README: те же действия, что в видео, но кадры во всю высоту страницы.
// Запуск на чистых демо-данных: node scripts/video/capturi.mjs [путь к msedge.exe]
// Результат: docs/screenshots/01-azi.png ... 08-ancheta.png
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const RADACINA = path.resolve(import.meta.dirname, '../..');
const SITE = process.env.SITE ?? 'http://127.0.0.1:8000';
const EDGE = process.argv[2] ?? 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const PORT = 9334;
const LATIME = 1366;
const lucru = fs.mkdtempSync(path.join(os.tmpdir(), 'hr-capturi-'));
const iesire = path.join(RADACINA, 'docs/screenshots');
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const edge = spawn(EDGE, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run',
    `--remote-debugging-port=${PORT}`, `--user-data-dir=${path.join(lucru, 'profil')}`, 'about:blank'], { stdio: 'ignore' });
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
    } else if (m.method) ascultatori.forEach((f) => f(m));
});
const cdp = (method, params = {}) => new Promise((ok, err) => {
    asteapta.set(++id, [ok, err]);
    ws.send(JSON.stringify({ id, method, params }));
});
async function js(cod) {
    const r = await cdp('Runtime.evaluate', { expression: `(async () => { ${cod} })()`, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description ?? r.exceptionDetails.text);
    return r.result.value;
}
async function deschide(url) {
    const incarcat = new Promise((r) => ascultatori.push((m) => m.method === 'Page.loadEventFired' && r()));
    await cdp('Page.navigate', { url: url.startsWith('http') ? url : SITE + url });
    await incarcat;
    await sleep(500);
}
// Кадр во всю высоту; курсор и титры видео прячем.
async function captura(nume) {
    await js(`V.titlu(''); document.getElementById('v-cursor').style.display = 'none'; window.scrollTo(0, 0); await V.sleep(400)`);
    const inaltime = await js('return document.documentElement.scrollHeight');
    await cdp('Emulation.setDeviceMetricsOverride', { width: LATIME, height: Math.min(inaltime, 2600), deviceScaleFactor: 1, mobile: false });
    await sleep(500);
    const { data } = await cdp('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(iesire, `${nume}.png`), Buffer.from(data, 'base64'));
    await cdp('Emulation.setDeviceMetricsOverride', { width: LATIME, height: 800, deviceScaleFactor: 1, mobile: false });
    console.log(nume, inaltime);
}

try {
    await cdp('Page.enable');
    await cdp('Runtime.enable');
    await cdp('Page.setBypassCSP', { enabled: true });
    await cdp('Emulation.setDeviceMetricsOverride', { width: LATIME, height: 800, deviceScaleFactor: 1, mobile: false });
    await cdp('Page.addScriptToEvaluateOnNewDocument', { source: fs.readFileSync(path.join(import.meta.dirname, 'pagina.js'), 'utf8') });

    // Отпуск с конфликтом: вывод приложения у сотрудника и у руководителя.
    await deschide('/concedii');
    await js(`await V.rol('Ion'); await V.scrie('#text', 'Vreau concediu de pe 21 până pe 30 decembrie', 0); await V.buton('Completează'); await V.sleep(800)`);
    await captura('03-concedii');
    await js(`await V.buton('Trimite cererea'); await V.rol('Elena'); await V.sleep(1200)`);
    await captura('03b-concedii-decizie');

    // Найм: дело ждёт анкету, сама анкета.
    await js(`await V.rol('Victor'); await V.meniu('/angajari');
        await V.scrie('#text', 'Angajăm pe Ana Sandu, manager de vânzări în Vânzări, 16 000 lei, din 16 decembrie, probă 3 luni', 0);
        await V.buton('Completează din text'); await V.buton('Confirm și creez dosarul'); await V.sleep(800)`);
    const link = await js(`return (await V.gaseste('ancheta candidatului', null, 'a')).getAttribute('href')`);
    await captura('02-angajari');
    await deschide(link);
    await captura('08-ancheta');

    // Увольнение: расчёт, документы, задачи.
    await deschide('/plecari');
    await js(`await V.rol('Vlad'); await V.buton('Înregistrează cererea'); await V.buton('Da, înregistrează'); await V.rol('Victor'); await V.sleep(800)`);
    await captura('04-plecari');

    await deschide('/azi');
    await captura('01-azi');
    await deschide('/oameni');
    await js(`(await V.gaseste('Ion Rusu', null, 'tr')).click(); await V.sleep(500)`);
    await captura('05-oameni');
    await deschide('/mesaje');
    await captura('06-mesaje');
    await deschide('/reguli');
    await captura('07-reguli');
} finally {
    ws.close();
    edge.kill();
    await sleep(1000); // Edge отпускает профиль не сразу
    fs.rmSync(lucru, { recursive: true, force: true, maxRetries: 5, retryDelay: 300 });
}
