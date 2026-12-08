// The animated conversations on the /salla page. Plain DOM work: the bubbles are short-lived
// decoration, so keeping them out of Vue's reactivity keeps the page light.
import { PANEL } from './content';

const CHECK = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const make = (cls, html) => { const n = document.createElement('div'); n.className = cls; n.innerHTML = html; return n; };
const bottle = (c) => `<svg viewBox="0 0 40 56"><rect x="15" y="2" width="10" height="9" rx="2" fill="${c}" opacity=".9"/><rect x="12" y="10" width="16" height="5" rx="1.5" fill="#fff" opacity=".7"/><rect x="5" y="15" width="30" height="39" rx="8" fill="${c}"/><rect x="11" y="27" width="18" height="12" rx="3" fill="#fff" opacity=".55"/></svg>`;

/**
 * @param {object} o
 * @param {HTMLElement} o.device the mock browser frame
 * @param {object} o.copy SCENES[lang]
 * @param {(i:number)=>void} o.onScene called when a scene starts
 * @param {(i:number, share:number)=>void} o.onProgress share of the scene played
 */
export function createChatDemo({ device, copy, onScene, onProgress }) {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const q = (sel) => device.querySelector(sel);
    const body = q('[data-chat-body]');
    let run = 0;
    let paused = false;
    let visible = true;
    let cartCount = 0;

    // A clock that only runs while the demo is on screen, the tab is visible and it isn't paused.
    const wait = (ms, id) => new Promise((resolve) => {
        let left = ms;
        let last = Date.now();
        const tick = () => {
            if (id !== run) return resolve(false);
            const now = Date.now();
            if (!paused && visible && !document.hidden) left -= now - last;
            last = now;
            if (left <= 0) resolve(true); else setTimeout(tick, 60);
        };
        setTimeout(tick, 60);
    });

    // The body grows upward, so overflow hides above the top edge: drop the oldest bubbles that no longer fit.
    const add = (node) => {
        body.appendChild(node);
        const fits = () => { let h = 0; for (const n of body.children) h += n.offsetHeight + 8; return h <= body.clientHeight - 20; };
        while (body.children.length > 1 && !fits()) body.removeChild(body.firstElementChild);
        return node;
    };

    const header = (panel) => {
        device.classList.toggle('is-panel', panel);
        q('[data-url]').textContent = panel ? 's.salla.sa/apps/botzo' : 'your-store.com';
        q('[data-title]').textContent = panel ? copy.panelTitle : copy.title;
        const sub = q('[data-sub]');
        sub.textContent = panel ? copy.paused : copy.online;
        sub.classList.toggle('off', panel);
        q('[data-ph]').textContent = panel ? copy.panelPh : copy.ph;
    };

    const bumpCart = () => {
        cartCount += 1;
        const n = q('[data-cart-n]');
        n.textContent = cartCount;
        n.classList.add('on');
        const cart = q('[data-cart]');
        cart.classList.remove('bump');
        void cart.offsetWidth;
        cart.classList.add('bump');
    };

    const products = () => {
        const row = make('products', '');
        copy.products.forEach(([name, price, old, c, bg]) => {
            const pct = old ? Math.round((1 - price / old) * 100) : 0;
            row.appendChild(make('prod', `<div class="img" style="background:${bg}">${bottle(c)}</div><b>${esc(name)}</b><div class="pr"><strong>${price} ${copy.sar}</strong>${old ? `<s>${old}</s>` : ''}</div>${pct ? `<span class="off">${pct}% ${copy.off}</span>` : ''}`));
        });
        return row;
    };

    async function step(s, id, instant) {
        const [type, a, b, c, d] = s;
        const pause = (ms) => (instant ? Promise.resolve(true) : wait(ms, id));

        if (type === 'c') {
            const who = device.classList.contains('is-panel') ? `<span class="who">${esc(copy.customer)}</span>` : '';
            add(make('msg c', who + esc(a)));
            return pause(1500);
        }
        if (type === 'm' || type === 'you') {
            if (!instant && type === 'm') {
                const typing = add(make('typing', '<i></i><i></i><i></i>'));
                if (!(await wait(1100, id))) return false;
                typing.remove();
            }
            if (!(await pause(type === 'you' ? 700 : 0))) return false;
            add(make('msg ' + type, (type === 'you' ? `<span class="who">${esc(copy.you)}</span>` : '') + esc(a)));
            return pause(1700);
        }
        if (type === 'products') {
            const row = add(products());
            if (!(await pause(1800))) return false;
            row.firstChild.classList.add('pick');
            return pause(900);
        }
        if (type === 'chips') {
            const row = add(make('chips-row', a.map((x) => `<span>${esc(x)}</span>`).join('')));
            if (!(await pause(1100))) return false;
            row.children[b].classList.add('on');
            return pause(900);
        }
        if (type === 'added') {
            const box = add(make('added', `<div class="row">${CHECK}<span>${esc(a)}</span></div><span class="go">${esc(b)}</span>`));
            bumpCart();
            if (!(await pause(1500))) return false;
            box.querySelector('.go').classList.add('press');
            return pause(1800);
        }
        if (type === 'track') {
            const box = add(make('track', `<b>${esc(a)}<span>${esc(b)}</span></b><div class="steps-line">${c.map(() => '<i></i>').join('')}</div><div class="steps-txt">${c.map((x) => `<span>${esc(x)}</span>`).join('')}</div>`));
            const bars = box.querySelectorAll('.steps-line i');
            for (let i = 0; i < d; i += 1) {
                if (!(await pause(380))) return false;
                bars[i].classList.add('on');
            }
            return pause(1500);
        }
        if (type === 'panel') {
            if (!(await pause(600))) return false;
            header(true);
            return pause(1100);
        }
        if (type === 'note') {
            add(make('note', esc(a)));
            return pause(1500);
        }
        if (type === 'resume') {
            const btn = add(make('resume', esc(a)));
            if (!(await pause(1200))) return false;
            btn.classList.add('press');
            const sub = q('[data-sub]');
            sub.textContent = copy.online;
            sub.classList.remove('off');
            return pause(1600);
        }
        return true;
    }

    async function play(i) {
        run += 1;
        const id = run;
        onScene(i);
        body.innerHTML = '';
        header(false);
        if (i === 0) {
            cartCount = 0;
            q('[data-cart-n]').classList.remove('on');
        }
        const steps = copy.scenes[i];
        if (reduce) {
            for (const s of steps) await step(s, id, true);
            onProgress(i, 1);
            return;
        }
        if (!(await wait(500, id))) return;
        for (let k = 0; k < steps.length; k += 1) {
            if (!(await step(steps[k], id, false))) return;
            onProgress(i, (k + 1) / steps.length);
        }
        if (await wait(2600, id)) play((i + 1) % copy.scenes.length);
    }

    const observer = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; }, { threshold: 0.2 });
    observer.observe(device);

    return {
        play,
        reduce,
        setPaused(value) { paused = value; },
        destroy() { run += 1; observer.disconnect(); },
    };
}

/** Cycles the panel mock through Salla's language and theme, as the real panel follows them. */
export function createPanelCycle({ mock, inner, mochi, startLang, onState }) {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const states = [['ar', 'light'], ['ar', 'dark'], ['en', 'dark'], ['en', 'light']];
    let index = startLang === 'ar' ? 0 : 3;
    let visible = false;

    const draw = ([lang, theme]) => {
        const x = PANEL[lang];
        mock.dir = lang === 'ar' ? 'rtl' : 'ltr';
        mock.lang = lang;
        mock.dataset.mode = theme;
        inner.innerHTML = `<div class="ptabs">${x.tabs.map((t) => `<span>${t}</span>`).join('')}</div>
            <div class="pbox"><div class="prow"><span class="mo">${mochi}</span><div><strong>${x.on}</strong><small>${x.sub}</small></div><span class="switch"></span></div></div>
            <div class="pbox"><small class="pm">${x.left}</small><div class="meter"><i></i></div><small class="pm">${x.of}</small></div>
            <div class="pstats"><div class="pbox"><b>38</b><small class="pm">${x.today}</small></div><div class="pbox"><b>12</b><small class="pm">${x.sales}</small></div></div>
            <div class="pbox pconvs"><small class="pm">${x.recent}</small>${x.convs.map(([n, m, w]) => `<div class="pconv"><i></i><span>${n}<small>${m}</small></span><em>${w}</em></div>`).join('')}</div>`;
        onState(lang, theme);
    };

    draw(states[index]);
    if (reduce) return { destroy() {} };

    const observer = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; }, { threshold: 0.3 });
    observer.observe(mock);
    const timer = setInterval(() => {
        if (!visible || document.hidden) return;
        index = (index + 1) % states.length;
        inner.classList.add('hide');
        setTimeout(() => { draw(states[index]); inner.classList.remove('hide'); }, 300);
    }, 3200);

    return { destroy() { clearInterval(timer); observer.disconnect(); } };
}
