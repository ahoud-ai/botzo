<template>
    <FrontendLayout :companyConfig="props.companyConfig" :pages="props.pages">
        <div class="sl" :dir="isAr ? 'rtl' : 'ltr'">
            <!-- Hero -->
            <section class="sl-hero" aria-labelledby="sl-hero-title">
                <div class="sl-wrap sl-hero-inner">
                    <span class="sl-badge" :class="{ soon: !props.listed }">
                        <b>{{ isAr ? 'سلة' : 'Salla' }}</b>{{ props.listed ? t.badge : t.badgeSoon }}<em v-if="!props.listed">{{ t.soon }}</em>
                    </span>
                    <h1 id="sl-hero-title">{{ t.h1a }}<br><span class="sl-accent">{{ t.h1b }}</span></h1>
                    <p class="sl-lead">{{ t.lead }}</p>
                    <div class="sl-ctas">
                        <a class="sl-btn sl-btn-primary" :href="props.installUrl" rel="noopener">{{ installLabel }}</a>
                        <a v-if="props.demoUrl" class="sl-btn sl-btn-ghost" href="#sl-try">{{ t.demoLabel }}</a>
                    </div>
                    <ul class="sl-chips">
                        <li v-for="chip in t.chips" :key="chip"><span class="sl-check" v-html="icon('check', 16)"></span>{{ chip }}</li>
                    </ul>
                </div>
            </section>

            <!-- The live store with the real Mochi -->
            <section v-if="props.demoUrl" id="sl-try" class="sl-try" aria-labelledby="sl-try-title">
                <div class="sl-wrap">
                    <div class="sl-try-head">
                        <div>
                            <p class="sl-label">{{ t.demoLabel }}</p>
                            <h2 id="sl-try-title" class="sl-h2">{{ t.demoTitle }}</h2>
                            <p class="sl-sub">{{ t.demoLead }}</p>
                        </div>
                        <div class="sl-prompts">
                            <button v-for="prompt in t.prompts" :key="prompt" type="button" @click="ask(prompt)">{{ prompt }}</button>
                        </div>
                    </div>
                    <div class="sl-browser">
                        <div class="sl-browser-bar" aria-hidden="true">
                            <span class="dots"><i></i><i></i><i></i></span>
                            <span class="url"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>demostore.salla.sa</span>
                        </div>
                        <iframe ref="demoFrame" :src="props.demoUrl" :title="t.demoFrame" loading="lazy"></iframe>
                    </div>
                    <p class="sl-try-note">{{ t.demoNote }}</p>
                </div>
            </section>

            <!-- Features -->
            <section id="sl-features" class="sl-section" aria-labelledby="sl-feat-title">
                <div class="sl-wrap sl-split">
                    <div class="sl-split-head">
                        <p class="sl-label">{{ t.featKicker }}</p>
                        <h2 id="sl-feat-title" class="sl-h2">{{ t.featTitle }}</h2>
                    </div>
                    <ol class="sl-list">
                        <li v-for="(f, i) in t.features" :key="f[1]">
                            <span class="n">{{ String(i + 1).padStart(2, '0') }}</span>
                            <div><h3>{{ f[1] }}</h3><p>{{ f[2] }}</p></div>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- Panel inside Salla -->
            <section class="sl-section sl-soft" aria-labelledby="sl-panel-title">
                <div class="sl-wrap sl-panel-grid">
                    <div>
                        <p class="sl-label">{{ t.panelKicker }}</p>
                        <h2 id="sl-panel-title" class="sl-h2">{{ t.panelTitle }}</h2>
                        <p class="sl-sub">{{ t.panelLead }}</p>
                        <ul class="sl-points">
                            <li v-for="p in t.panelPoints" :key="p"><span class="sl-check" v-html="icon('check', 18)"></span><span>{{ p }}</span></li>
                        </ul>
                        <div class="sl-switches">
                            <div class="sl-seg" role="group" :aria-label="isAr ? 'لغة سلة' : 'Salla language'">
                                <button type="button" :aria-pressed="panelLang === 'ar' ? 'true' : 'false'" @click="panelLang = 'ar'">عربي</button>
                                <button type="button" :aria-pressed="panelLang === 'en' ? 'true' : 'false'" @click="panelLang = 'en'">English</button>
                            </div>
                            <div class="sl-seg" role="group" :aria-label="isAr ? 'وضع سلة' : 'Salla mode'">
                                <button type="button" :aria-pressed="panelMode === 'light' ? 'true' : 'false'" @click="panelMode = 'light'">{{ t.light }}</button>
                                <button type="button" :aria-pressed="panelMode === 'dark' ? 'true' : 'false'" @click="panelMode = 'dark'">{{ t.dark }}</button>
                            </div>
                        </div>
                    </div>
                    <div class="sl-pmock" :data-mode="panelMode" :dir="panelLang === 'ar' ? 'rtl' : 'ltr'" :lang="panelLang" aria-hidden="true" v-html="panelHtml"></div>
                </div>
            </section>

            <!-- How it works -->
            <section class="sl-section" aria-labelledby="sl-how-title">
                <div class="sl-wrap">
                    <p class="sl-label">{{ t.howKicker }}</p>
                    <h2 id="sl-how-title" class="sl-h2">{{ t.howTitle }}</h2>
                    <ol class="sl-steps">
                        <li v-for="(s, i) in t.steps" :key="s[0]">
                            <span class="n">{{ i + 1 }}</span>
                            <h3>{{ s[0] }}</h3>
                            <p>{{ s[1] }}</p>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- Trust -->
            <section class="sl-section sl-soft" aria-labelledby="sl-trust-title">
                <div class="sl-wrap sl-split">
                    <div class="sl-split-head">
                        <p class="sl-label">{{ t.trustKicker }}</p>
                        <h2 id="sl-trust-title" class="sl-h2">{{ t.trustTitle }}</h2>
                    </div>
                    <div class="sl-trust">
                        <div v-for="f in t.trust" :key="f[1]">
                            <h3><span class="sl-check" v-html="icon('check', 18)"></span>{{ f[1] }}</h3>
                            <p>{{ f[2] }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Pricing -->
            <section id="sl-pricing" class="sl-section" aria-labelledby="sl-price-title">
                <div class="sl-wrap">
                    <div class="sl-price-head">
                        <div>
                            <p class="sl-label">{{ t.priceKicker }}</p>
                            <h2 id="sl-price-title" class="sl-h2">{{ t.priceTitle }}</h2>
                            <p class="sl-sub">{{ t.priceLead }}</p>
                        </div>
                        <div class="sl-seg" role="group" :aria-label="t.priceKicker">
                            <button type="button" :aria-pressed="period === 'month' ? 'true' : 'false'" @click="period = 'month'">{{ t.monthly }}</button>
                            <button type="button" :aria-pressed="period === 'year' ? 'true' : 'false'" @click="period = 'year'">{{ t.yearly }} <em>{{ t.save }}</em></button>
                        </div>
                    </div>
                    <div class="sl-plans">
                        <article v-for="plan in props.plans" :key="plan.key" class="sl-plan" :class="{ hot: plan.key === 'growth' }">
                            <div class="sl-plan-top">
                                <h3>{{ t.planNames[plan.key] }}</h3>
                                <span v-if="plan.key === 'growth'" class="tag">{{ t.popular }}</span>
                            </div>
                            <p class="for">{{ t.planFor[plan.key] }}</p>
                            <div class="price"><b>{{ num(period === 'month' ? plan.price : plan.yearly) }}</b><span class="unit">{{ period === 'month' ? t.perMonth : t.perYear }}</span></div>
                            <ul>
                                <li><strong>{{ num(plan.replies) }}</strong> {{ t.replies }}</li>
                                <li><strong>{{ num(plan.daily) }}</strong> {{ t.daily }}</li>
                                <li>{{ t.all }}</li>
                            </ul>
                            <a class="sl-btn" :class="plan.key === 'growth' ? 'sl-btn-primary' : 'sl-btn-ghost'" :href="props.installUrl" rel="noopener">{{ props.listed ? t.startTrial : t.installSoon }}</a>
                        </article>
                    </div>
                    <p class="sl-note">{{ t.priceNote }}</p>
                </div>
            </section>

            <!-- FAQ -->
            <section class="sl-section sl-soft" aria-labelledby="sl-faq-title">
                <div class="sl-wrap sl-split">
                    <div class="sl-split-head">
                        <p class="sl-label">{{ t.faqKicker }}</p>
                        <h2 id="sl-faq-title" class="sl-h2">{{ t.faqTitle }}</h2>
                    </div>
                    <div class="sl-faq">
                        <details v-for="(q, i) in t.faq" :key="q[0]" :open="i === 0">
                            <summary>{{ q[0] }}</summary>
                            <p>{{ q[1] }} <a v-if="i === t.faq.length - 1" :href="props.privacyUrl">{{ t.privacy }}</a></p>
                        </details>
                    </div>
                </div>
            </section>

            <!-- Closing call to action -->
            <section class="sl-cta">
                <div class="sl-wrap sl-cta-inner">
                    <div>
                        <h2>{{ t.ctaTitle }}</h2>
                        <p>{{ props.listed ? t.ctaLead : t.ctaSoonLead }}</p>
                    </div>
                    <div class="sl-cta-side">
                        <a class="sl-btn sl-btn-primary" :href="props.installUrl" rel="noopener">{{ installLabel }}</a>
                        <p>{{ t.support }} <a href="mailto:support@botzo.sa" dir="ltr">support@botzo.sa</a> · <a href="tel:+966535200404" dir="ltr">0535200404</a></p>
                    </div>
                </div>
            </section>
        </div>
    </FrontendLayout>
</template>

<script setup>
    import { computed, ref } from 'vue';
    import { usePage } from '@inertiajs/vue3';
    import FrontendLayout from './FrontendLayout.vue';
    import { CONTENT, ICONS, MOCHI_SVG } from '@/Components/SallaLanding/content';
    import { panelMarkup } from '@/Components/SallaLanding/demo';

    const props = defineProps(['companyConfig', 'pages', 'plans', 'installUrl', 'privacyUrl', 'listed', 'demoUrl']);

    const page = usePage();
    const isAr = computed(() => String(page.props.currentLanguage || 'ar').toLowerCase().startsWith('ar'));
    const t = computed(() => CONTENT[isAr.value ? 'ar' : 'en']);
    const installLabel = computed(() => (props.listed ? t.value.install : t.value.installSoon));

    const icon = (name, size) => `<svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name]}</svg>`;
    const num = (n) => Number(n).toLocaleString('en-US');

    const period = ref('month');
    const panelLang = ref(isAr.value ? 'ar' : 'en');
    const panelMode = ref('light');
    const panelHtml = computed(() => panelMarkup(panelLang.value, MOCHI_SVG));

    // The suggested questions go to the real Mochi inside the demo store.
    const demoFrame = ref(null);
    const ask = (text) => {
        const frame = demoFrame.value;
        if (!frame || !frame.contentWindow) return;
        frame.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        frame.contentWindow.postMessage({ type: 'botzo-demo-ask', text }, window.location.origin);
    };
</script>

<style>
/* Unscoped and namespaced under .sl, using the site's own palette (FrontendLayout / app.css). */
.sl {
    --sl-bg: #ffffff;
    --sl-soft: #f9fafb;
    --sl-card: #ffffff;
    --sl-text: #0a0f17;
    --sl-muted: #55665d;
    --sl-line: #e8ecf1;
    --sl-line-strong: #cbeed9;
    --sl-accent: #25d366;
    --sl-accent-ink: #0c7c3e;
    --sl-on-accent: #04130a;
    background: var(--sl-bg);
    color: var(--sl-text);
}
.dark .sl {
    --sl-bg: #0a0f17;
    --sl-soft: #0d1420;
    --sl-card: #0d1420;
    --sl-text: #ffffff;
    --sl-muted: #94a3b8;
    --sl-line: #1a2332;
    --sl-line-strong: #28374a;
    --sl-accent-ink: #4ade80;
}
.sl * { box-sizing: border-box; }
.sl h1, .sl h2, .sl h3 { margin: 0; text-wrap: balance; }
.sl p { margin: 0; }
.sl-wrap { width: min(1180px, 100% - 40px); margin-inline: auto; }
.sl [id] { scroll-margin-top: 140px; }
.sl :focus-visible { outline: 3px solid var(--sl-accent); outline-offset: 3px; border-radius: 10px; }

.sl-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 50px; padding: 0 28px; border-radius: 12px; font-weight: 600; font-size: 16px; text-decoration: none; transition: filter .2s, background .2s, border-color .2s; }
.sl-btn-primary { background: var(--sl-accent); color: var(--sl-on-accent); }
.sl-btn-primary:hover { filter: brightness(.94); }
.sl-btn-ghost { border: 1px solid var(--sl-line); color: var(--sl-text); background: var(--sl-card); }
.sl-btn-ghost:hover { border-color: var(--sl-muted); }

.sl-label { color: var(--sl-accent-ink); font-weight: 600; font-size: 15px; margin-bottom: 10px !important; }
.sl-h2 { font-size: clamp(28px, 3.2vw, 40px); font-weight: 700; line-height: 1.3; }
.sl-sub { margin-top: 14px !important; color: var(--sl-muted); font-size: 17px; line-height: 1.8; max-width: 620px; }
.sl-check { display: inline-flex; color: var(--sl-accent); flex: none; }

/* hero: centered, like the homepage */
.sl-hero { padding: 88px 0 40px; background: radial-gradient(60% 70% at 50% 0%, rgba(37, 211, 102, .10), transparent 70%); }
.dark .sl-hero { background: radial-gradient(60% 70% at 50% 0%, rgba(37, 211, 102, .12), transparent 70%); }
.sl-hero-inner { text-align: center; display: flex; flex-direction: column; align-items: center; }
.sl-badge { display: inline-flex; align-items: center; gap: 10px; padding: 5px 6px; border-radius: 99px; background: var(--sl-card); border: 1px solid var(--sl-line); font-size: 14px; color: var(--sl-muted); }
.sl-badge b { background: #004d5a; color: #fff; font-size: 12.5px; padding: 3px 11px; border-radius: 99px; font-weight: 700; }
.sl-badge em { font-style: normal; font-size: 12px; font-weight: 700; color: #004d5a; background: #baf3e6; padding: 3px 10px; border-radius: 99px; }
.sl-badge:not(.soon) { padding-inline-end: 14px; }
.sl-hero h1 { font-size: clamp(38px, 5.6vw, 68px); font-weight: 700; line-height: 1.2; margin: 26px 0 22px; }
.sl-accent { color: var(--sl-accent); }
.sl-lead { font-size: clamp(17px, 1.6vw, 20px); line-height: 1.8; color: var(--sl-muted); max-width: 700px; }
.sl-ctas { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 34px; }
.sl-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px 24px; margin: 24px 0 0; padding: 0; list-style: none; }
.sl-chips li { display: flex; align-items: center; gap: 8px; font-size: 14.5px; color: var(--sl-muted); }

/* live demo */
.sl-try { padding: 48px 0 96px; }
.sl-try-head { display: grid; grid-template-columns: 1.1fr 1fr; gap: 40px; align-items: end; margin-bottom: 28px; }
.sl-prompts { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; }
.sl-prompts button { font: inherit; font-size: 14.5px; padding: 10px 16px; min-height: 44px; border-radius: 12px; border: 1px solid var(--sl-line); background: var(--sl-card); color: var(--sl-text); cursor: pointer; transition: border-color .2s, background .2s; }
.sl-prompts button:hover { border-color: var(--sl-accent); background: rgba(37, 211, 102, .08); }
.sl-browser { border-radius: 14px; overflow: hidden; border: 1px solid var(--sl-line); background: var(--sl-card); box-shadow: 0 30px 80px -50px rgba(10, 15, 23, .45); }
.sl-browser-bar { display: flex; align-items: center; gap: 14px; height: 44px; padding: 0 16px; border-bottom: 1px solid var(--sl-line); background: var(--sl-soft); direction: ltr; }
.sl-browser-bar .dots { display: flex; gap: 7px; }
.sl-browser-bar .dots i { width: 11px; height: 11px; border-radius: 50%; background: var(--sl-line-strong); }
.dark .sl-browser-bar .dots i { background: #28374a; }
.sl-browser-bar .url { flex: 1; max-width: 420px; margin: 0 auto; height: 28px; border-radius: 8px; background: var(--sl-card); border: 1px solid var(--sl-line); color: var(--sl-muted); font-size: 13px; display: flex; align-items: center; justify-content: center; gap: 6px; }
.sl-browser iframe { display: block; width: 100%; height: min(720px, 80vh); border: 0; background: #fff; }
.sl-try-note { margin-top: 14px !important; font-size: 14px; color: var(--sl-muted); text-align: center; }

/* sections */
.sl-section { padding: 96px 0; }
.sl-soft { background: var(--sl-soft); border-block: 1px solid var(--sl-line); }
.sl-split { display: grid; grid-template-columns: 1fr 1.5fr; gap: 64px; align-items: start; }
.sl-split-head { position: sticky; top: 160px; }

.sl-list { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; column-gap: 40px; }
.sl-list li { display: flex; gap: 18px; padding: 24px 0; border-top: 1px solid var(--sl-line); }
.sl-list .n { font-size: 14px; font-weight: 600; color: var(--sl-accent-ink); padding-top: 3px; font-variant-numeric: tabular-nums; }
.sl-list h3, .sl-trust h3 { font-size: 18px; font-weight: 600; margin-bottom: 6px; }
.sl-list p, .sl-trust p { color: var(--sl-muted); font-size: 15.5px; line-height: 1.75; }

.sl-panel-grid { display: grid; grid-template-columns: 1fr 1.05fr; gap: 64px; align-items: center; }
.sl-points { list-style: none; padding: 0; margin: 26px 0 0; display: grid; gap: 12px; }
.sl-points li { display: flex; gap: 10px; align-items: flex-start; font-size: 16.5px; }
.sl-points .sl-check { margin-top: 4px; }
.sl-switches { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 30px; }
.sl-seg { display: inline-flex; gap: 4px; padding: 4px; border-radius: 12px; border: 1px solid var(--sl-line); background: var(--sl-card); }
.sl-seg button { font: inherit; font-size: 14.5px; font-weight: 600; border: 0; background: none; color: var(--sl-muted); padding: 8px 16px; min-height: 40px; border-radius: 9px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
.sl-seg button[aria-pressed=true] { background: var(--sl-text); color: var(--sl-bg); }
.sl-seg em { font-style: normal; font-size: 12px; color: #0c7c3e; background: #e4f9ec; padding: 1px 8px; border-radius: 99px; }

/* Salla's own panel colors: this mock shows the panel as merchants see it inside Salla. */
.sl-pmock { --bg: #f7f7f8; --surface: #ffffff; --t: #1d1f24; --m: #5f6470; --l: #e6e7eb; --fill: #16a34a; --track: #e6e7eb; background: var(--bg); color: var(--t); border-radius: 18px; border: 1px solid var(--l); padding: 22px; transition: background .3s, color .3s; }
.sl-pmock[data-mode=dark] { --bg: #222222; --surface: #2a2b2d; --t: #f5f5f5; --m: #c9cacc; --l: #3e3f42; --fill: #4ade80; --track: #45464a; }
.sl-pmock .ptabs { display: flex; gap: 6px; margin-bottom: 18px; }
.sl-pmock .ptabs span { font-size: 13px; padding: 7px 12px; border-radius: 10px; color: var(--m); }
.sl-pmock .ptabs span:first-child { background: var(--surface); color: var(--t); box-shadow: 0 1px 0 var(--l); }
.sl-pmock .pbox { background: var(--surface); border: 1px solid var(--l); border-radius: 14px; padding: 18px; margin-bottom: 12px; transition: background .3s, border-color .3s; }
.sl-pmock .pm { color: var(--m); font-size: 13px; }
.sl-pmock .prow { display: flex; align-items: center; gap: 12px; }
.sl-pmock .prow .mo { width: 46px; flex: none; }
.sl-pmock .prow .mo svg { width: 100%; height: auto; display: block; }
.sl-pmock .prow strong { display: block; font-size: 16px; }
.sl-pmock .prow small { color: var(--m); font-size: 13px; }
.sl-pmock .switch { margin-inline-start: auto; width: 46px; height: 26px; border-radius: 13px; background: var(--fill); position: relative; flex: none; }
.sl-pmock .switch::after { content: ""; position: absolute; top: 3px; inset-inline-end: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; }
.sl-pmock .meter { height: 9px; border-radius: 5px; background: var(--track); overflow: hidden; margin: 10px 0 6px; }
.sl-pmock .meter i { display: block; height: 100%; width: 64%; background: var(--fill); border-radius: 5px; }
.sl-pmock .pstats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.sl-pmock .pstats .pbox { margin: 0; }
.sl-pmock .pstats b { display: block; font-size: 26px; font-variant-numeric: tabular-nums; }
.sl-pmock .pconvs { margin: 12px 0 0; }
.sl-pmock .pconv { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-top: 1px solid var(--l); }
.sl-pmock .pconv:first-of-type { border-top: 0; }
.sl-pmock .pconv i { width: 34px; height: 34px; border-radius: 50%; background: #d9dbe0; flex: none; }
.sl-pmock[data-mode=dark] .pconv i { background: #45464a; }
.sl-pmock .pconv span { flex: 1; font-size: 14px; min-width: 0; }
.sl-pmock .pconv span small { display: block; color: var(--m); font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sl-pmock .pconv em { font-style: normal; font-size: 12px; color: var(--m); }

.sl-steps { list-style: none; margin: 44px 0 0; padding: 0; display: grid; grid-template-columns: repeat(4, 1fr); gap: 32px; position: relative; }
.sl-steps::before { content: ""; position: absolute; top: 22px; inset-inline: 22px; height: 1px; background: var(--sl-line); }
.sl-steps li { position: relative; }
.sl-steps .n { display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%; background: var(--sl-bg); border: 1px solid var(--sl-line); color: var(--sl-text); font-weight: 700; margin-bottom: 18px; position: relative; }
.sl-steps li:first-child .n { background: var(--sl-accent); border-color: var(--sl-accent); color: var(--sl-on-accent); }
.sl-steps h3 { font-size: 18px; font-weight: 600; margin-bottom: 6px; }
.sl-steps p { color: var(--sl-muted); font-size: 15px; line-height: 1.75; }

.sl-trust { display: grid; grid-template-columns: 1fr 1fr; gap: 32px 40px; }
.sl-trust h3 { display: flex; align-items: center; gap: 10px; }

.sl-price-head { display: flex; flex-wrap: wrap; gap: 24px; align-items: flex-end; justify-content: space-between; margin-bottom: 36px; }
.sl-plans { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.sl-plan { display: flex; flex-direction: column; padding: 30px; border-radius: 18px; border: 1px solid var(--sl-line); background: var(--sl-card); }
.sl-plan.hot { border: 2px solid var(--sl-accent); }
.sl-plan-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.sl-plan .tag { font-size: 12.5px; font-weight: 600; color: var(--sl-accent-ink); background: rgba(37, 211, 102, .12); padding: 3px 10px; border-radius: 99px; }
.sl-plan h3 { font-size: 20px; font-weight: 600; }
.sl-plan .for { color: var(--sl-muted); font-size: 14.5px; margin-top: 4px; }
.sl-plan .price { display: flex; align-items: baseline; gap: 8px; margin: 24px 0 0; }
.sl-plan .price b { font-size: 46px; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1; }
.sl-plan .unit { color: var(--sl-muted); font-size: 14.5px; }
.sl-plan ul { list-style: none; padding: 20px 0 0; margin: 22px 0 28px; display: grid; gap: 10px; flex: 1; border-top: 1px solid var(--sl-line); }
.sl-plan li { font-size: 15px; color: var(--sl-muted); }
.sl-plan li strong { color: var(--sl-text); font-variant-numeric: tabular-nums; }
.sl-plan .sl-btn { width: 100%; }
.sl-note { color: var(--sl-muted); font-size: 14.5px; margin-top: 22px !important; }

.sl-faq { display: grid; }
.sl-faq details { border-top: 1px solid var(--sl-line); }
.sl-faq details:last-child { border-bottom: 1px solid var(--sl-line); }
.sl-faq summary { list-style: none; cursor: pointer; padding: 22px 0; font-weight: 600; font-size: 17px; display: flex; justify-content: space-between; gap: 16px; align-items: center; min-height: 44px; }
.sl-faq summary::-webkit-details-marker { display: none; }
.sl-faq summary::after { content: "+"; font-size: 22px; font-weight: 400; color: var(--sl-muted); line-height: 1; }
.sl-faq details[open] summary::after { content: "−"; }
.sl-faq details p { padding: 0 0 22px; color: var(--sl-muted); font-size: 16px; line-height: 1.8; }
.sl-faq details a { color: var(--sl-accent-ink); }

.sl-cta { background: #0a0f17; color: #fff; padding: 72px 0; }
.dark .sl-cta { background: #060a10; }
.sl-cta-inner { display: flex; flex-wrap: wrap; gap: 32px; align-items: center; justify-content: space-between; }
.sl-cta h2 { font-size: clamp(26px, 3vw, 36px); font-weight: 700; }
.sl-cta-inner > div > p { color: #94a3b8; font-size: 17px; margin-top: 10px !important; max-width: 560px; }
.sl-cta-side { display: flex; flex-direction: column; align-items: flex-start; gap: 14px; }
.sl-cta-side p { color: #94a3b8; font-size: 14px; }
.sl-cta a:not(.sl-btn) { color: #4ade80; text-decoration: none; }

@media (max-width: 1024px) {
    .sl-try-head, .sl-split, .sl-panel-grid { grid-template-columns: 1fr; gap: 28px; }
    .sl-split-head { position: static; }
    .sl-prompts { justify-content: flex-start; }
    .sl-steps { grid-template-columns: 1fr 1fr; }
    .sl-steps::before { display: none; }
    .sl-plans { grid-template-columns: 1fr; max-width: 480px; }
}
@media (max-width: 640px) {
    .sl-wrap { width: calc(100% - 32px); }
    .sl-hero { padding-top: 56px; }
    .sl-section { padding: 72px 0; }
    .sl-list, .sl-trust, .sl-steps { grid-template-columns: 1fr; }
    .sl-ctas .sl-btn { flex: 1; }
    .sl-browser iframe { height: 640px; }
    .sl-pmock { padding: 16px; }
}
</style>
