// Помощник внутри страницы для записи видео: курсор, титры, клики по настоящему интерфейсу.
// Подключается до загрузки каждой страницы (Page.addScriptToEvaluateOnNewDocument).
(() => {
    const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
    const css = `
        #v-cursor { position: fixed; z-index: 100000; width: 22px; height: 22px; margin: -4px 0 0 -4px; pointer-events: none;
            transition: left .55s cubic-bezier(.3,.7,.4,1), top .55s cubic-bezier(.3,.7,.4,1); left: 683px; top: 420px; }
        #v-cursor svg { filter: drop-shadow(0 1px 2px rgba(0,0,0,.35)); }
        #v-ripple { position: fixed; z-index: 99999; width: 34px; height: 34px; margin: -17px 0 0 -17px; border-radius: 50%;
            background: rgba(15,118,110,.35); pointer-events: none; transform: scale(0); opacity: 0; }
        #v-ripple.on { animation: v-ripple .45s ease-out; }
        @keyframes v-ripple { from { transform: scale(.3); opacity: 1 } to { transform: scale(1.6); opacity: 0 } }
        #v-caption { position: fixed; z-index: 100001; left: 50%; bottom: 26px; transform: translateX(-50%); max-width: 1100px;
            background: rgba(17,24,39,.9); color: #fff; font: 600 23px/1.35 'Segoe UI', system-ui, sans-serif; padding: 12px 24px;
            border-radius: 12px; text-align: center; box-shadow: 0 8px 30px rgba(0,0,0,.25); transition: opacity .3s; }
        #v-caption:empty { opacity: 0; padding: 0; }
        #v-card { position: fixed; inset: 0; z-index: 100002; background: #0f3d3a; color: #fff; display: flex; flex-direction: column;
            align-items: center; justify-content: center; text-align: center; font-family: 'Segoe UI', system-ui, sans-serif;
            transition: opacity .5s; padding: 60px; }
        #v-card.ascuns { opacity: 0; pointer-events: none; }
        #v-card h1 { font-size: 56px; font-weight: 700; margin: 0 0 22px; }
        #v-card p { font-size: 26px; line-height: 1.45; margin: 6px 0; max-width: 1000px; color: #d5ece9; }
        #v-card .coloane { display: flex; gap: 40px; margin-top: 26px; text-align: left; }
        #v-card .coloana { background: rgba(255,255,255,.08); border-radius: 16px; padding: 22px 30px; min-width: 400px; }
        #v-card .coloana b { display: inline-block; font-size: 18px; letter-spacing: .08em; padding: 3px 10px; border-radius: 6px; margin-bottom: 12px; }
        #v-card .coloana li { font-size: 23px; line-height: 1.6; color: #fff; }
        #v-card small { position: absolute; bottom: 34px; font-size: 18px; color: #a7cbc6; }
        .v-accent { outline: 3px solid #f59e0b !important; outline-offset: 3px; border-radius: 8px; transition: outline-color .3s; }
    `;

    function monteaza() {
        if (document.getElementById('v-cursor')) return;
        const stil = document.createElement('style');
        stil.textContent = css;
        document.head.append(stil);
        document.body.insertAdjacentHTML('beforeend', `
            <div id="v-ripple"></div>
            <div id="v-cursor"><svg width="22" height="26" viewBox="0 0 22 26"><path d="M2 2 L2 21 L7 16.5 L10.5 24 L14 22.5 L10.5 15 L17.5 15 Z"
                fill="#111" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg></div>
            <div id="v-caption"></div>
            <div id="v-card" class="ascuns"></div>`);
        const p = window.__vPozitie;
        if (p) Object.assign(document.getElementById('v-cursor').style, { transition: 'none', left: p[0] + 'px', top: p[1] + 'px' });
        document.getElementById('v-caption').textContent = window.__vTitlu ?? '';
    }
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', monteaza) : monteaza();

    const textDe = (e) => (e?.textContent ?? '').replace(/\s+/g, ' ').trim();

    window.V = {
        sleep,
        titlu(text) {
            window.__vTitlu = text;
            monteaza();
            document.getElementById('v-caption').textContent = text;
        },
        card(html) {
            monteaza();
            const c = document.getElementById('v-card');
            c.innerHTML = html;
            c.classList.remove('ascuns');
        },
        ascundeCard() {
            document.getElementById('v-card')?.classList.add('ascuns');
        },
        // Кнопка или ссылка по началу текста; inText сужает поиск до ближайшей строки списка или панели.
        // Ждёт до 5 с: после смены роли Inertia перерисовывает страницу не сразу.
        async gaseste(text, inText, selector = 'button, a') {
            for (let i = 0; i < 50; i++) {
                let el = [...document.querySelectorAll(selector)].filter((b) => textDe(b).startsWith(text) && b.offsetParent && !b.disabled);
                if (inText) el = el.filter((b) => textDe(b.closest('li') ?? b.closest('section')).includes(inText));
                if (el.length) return el[0];
                await sleep(100);
            }
            throw new Error(`Nu găsesc „${text}” ${inText ?? ''}`);
        },
        async arata(el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            await sleep(250);
            const r = el.getBoundingClientRect();
            const x = Math.round(r.left + Math.min(r.width / 2, 60)), y = Math.round(r.top + r.height / 2);
            window.__vPozitie = [x, y];
            const c = document.getElementById('v-cursor');
            c.style.transition = '';
            Object.assign(c.style, { left: x + 'px', top: y + 'px' });
            await sleep(420);
            return [x, y];
        },
        async apasa(el) {
            const [x, y] = await V.arata(el);
            const rip = document.getElementById('v-ripple');
            Object.assign(rip.style, { left: x + 'px', top: y + 'px' });
            rip.classList.remove('on');
            void rip.offsetWidth;
            rip.classList.add('on');
            await sleep(150);
            el.click();
            await sleep(800);
        },
        async buton(text, inText) {
            await V.apasa(await V.gaseste(text, inText));
        },
        async element(selector) {
            for (let i = 0; i < 50; i++) {
                const el = document.querySelector(selector);
                if (el) return el;
                await sleep(100);
            }
            throw new Error(`Nu găsesc ${selector}`);
        },
        async scrie(selector, text, pauza = 28) {
            const el = await V.element(selector);
            await V.apasa(el);
            el.focus();
            el.value = '';
            for (const ch of text) {
                el.value += ch;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                await sleep(pauza);
            }
            await sleep(300);
        },
        async seteaza(selector, valoare) {
            const el = await V.element(selector);
            await V.arata(el);
            el.value = valoare;
            el.dispatchEvent(new Event(el.tagName === 'SELECT' ? 'change' : 'input', { bubbles: true }));
            await sleep(500);
        },
        async rol(prenume) {
            const s = document.querySelector('header select');
            await V.arata(s);
            s.value = [...s.options].find((o) => o.text.startsWith(prenume)).value;
            s.dispatchEvent(new Event('change'));
            // Ждём ответа сервера: в селекторе новый человек, и переадресация (если была) закончилась.
            for (let i = 0; i < 60 && !document.querySelector('header select')?.selectedOptions[0]?.text.startsWith(prenume); i++) await sleep(100);
            await sleep(450);
        },
        async meniu(href) {
            await V.apasa(await V.element(`header a[href="${href}"]`));
            for (let i = 0; i < 40 && location.pathname !== href; i++) await sleep(100);
            await sleep(300);
        },
        async accent(el, ms = 1800) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.classList.add('v-accent');
            await sleep(ms);
            el.classList.remove('v-accent');
        },
        // Панель по заголовку: имя может встречаться и в выпадающих списках других панелей.
        sectiune: (text) => [...document.querySelectorAll('main section')].find((s) => textDe(s.querySelector('h2')).startsWith(text)),
        async sus() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            await sleep(500);
        },
        async jos(px) {
            window.scrollBy({ top: px, behavior: 'smooth' });
            await sleep(700);
        },
    };
})();
