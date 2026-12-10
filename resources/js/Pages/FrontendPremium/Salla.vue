<template>
    <FrontendLayout :companyConfig="props.companyConfig" :pages="props.pages" :site="site">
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
                        <a class="sl-btn sl-btn-ghost" href="#sl-try">{{ t.demoLabel }}</a>
                    </div>
                    <ul class="sl-chips">
                        <li v-for="chip in t.chips" :key="chip"><span class="sl-check" v-html="icon('check', 16)"></span>{{ chip }}</li>
                    </ul>
                </div>
            </section>

            <!-- Sample chats, then the real Mochi -->
            <section id="sl-try" ref="trySection" class="sl-try" aria-labelledby="sl-try-title">
                <div class="sl-wrap">
                    <div class="sl-head-center">
                        <p class="sl-label">{{ t.demoLabel }}</p>
                        <h2 id="sl-try-title" class="sl-h2">{{ t.demoTitle }}</h2>
                        <p class="sl-sub">{{ t.demoLead }}</p>
                    </div>

                    <div class="sl-samples">
                        <!-- Order tracking -->
                        <article class="sl-sample">
                            <div class="sl-chat" :class="{ 'is-out': play.track.out }" aria-hidden="true">
                                <div v-if="play.track.step >= 1" class="sl-say me"><span class="who">{{ initial }}</span><p>{{ s.track.ask }}</p></div>
                                <div v-if="play.track.step >= 2" class="sl-say bot"><span class="who bot" v-html="MOCHI_SVG"></span><p>{{ s.track.reply }}</p></div>
                                <div v-if="play.track.step >= 3" class="sl-mini">
                                    <label>{{ s.track.orderLabel }}<span dir="ltr">78432</span></label>
                                    <label>{{ s.track.phoneLabel }}<span dir="ltr">05X XXX 4821</span></label>
                                    <b class="sl-mini-btn" :class="{ 'is-press': play.track.press }">{{ s.track.check }}</b>
                                </div>
                                <div v-if="play.track.step >= 4" class="sl-say bot"><span class="who bot" v-html="MOCHI_SVG"></span><p><em class="sl-tag">{{ s.track.statusTag }}</em>{{ s.track.status }}</p></div>
                                <div v-if="play.track.dots" class="sl-say bot"><span class="who bot" v-html="MOCHI_SVG"></span><p class="sl-dots"><i></i><i></i><i></i></p></div>
                                <div class="sl-input"><span :class="{ draft: play.track.draft }">{{ play.track.draft || t.typing }}</span><i v-html="icon('send', 14)"></i></div>
                            </div>
                            <h3>{{ s.track.title }}</h3>
                            <p>{{ s.track.text }}</p>
                        </article>

                        <!-- Product suggestions -->
                        <article class="sl-sample">
                            <div class="sl-chat" :class="{ 'is-out': play.suggest.out }" aria-hidden="true">
                                <div v-if="play.suggest.step >= 1" class="sl-say me"><span class="who">{{ initial }}</span><p>{{ s.suggest.ask }}</p></div>
                                <div v-if="play.suggest.step >= 2" class="sl-say bot"><span class="who bot" v-html="MOCHI_SVG"></span><p>{{ s.suggest.reply }}</p></div>
                                <div v-if="samples.length && play.suggest.step >= 3" class="sl-products">
                                    <div v-for="product in samples" :key="product.name + product.price" class="sl-product">
                                        <img :src="product.image" alt="" width="120" height="150">
                                        <strong>{{ product.name }}</strong>
                                        <span class="sl-price">{{ num(product.price) }} {{ sar }}<s v-if="product.regular">{{ num(product.regular) }}</s></span>
                                        <b class="sl-mini-btn">{{ s.suggest.add }}</b>
                                    </div>
                                </div>
                                <div v-if="play.suggest.dots" class="sl-say bot"><span class="who bot" v-html="MOCHI_SVG"></span><p class="sl-dots"><i></i><i></i><i></i></p></div>
                                <div class="sl-input"><span :class="{ draft: play.suggest.draft }">{{ play.suggest.draft || t.typing }}</span><i v-html="icon('send', 14)"></i></div>
                            </div>
                            <h3>{{ s.suggest.title }}</h3>
                            <p>{{ s.suggest.text }}</p>
                        </article>

                        <!-- Store information -->
                        <article class="sl-sample">
                            <div class="sl-chat" :class="{ 'is-out': play.info.out }" aria-hidden="true">
                                <div v-if="play.info.step >= 1" class="sl-say me"><span class="who">{{ initial }}</span><p>{{ s.info.ask }}</p></div>
                                <div v-if="play.info.step >= 2" class="sl-say bot"><span class="who bot" v-html="MOCHI_SVG"></span><p>{{ s.info.reply }}</p></div>
                                <div v-if="play.info.step >= 3" class="sl-say bot cont"><span class="who bot"></span><p>{{ s.info.reply2 }}</p></div>
                                <div v-if="play.info.dots" class="sl-say bot"><span class="who bot" v-html="MOCHI_SVG"></span><p class="sl-dots"><i></i><i></i><i></i></p></div>
                                <div class="sl-input"><span :class="{ draft: play.info.draft }">{{ play.info.draft || t.typing }}</span><i v-html="icon('send', 14)"></i></div>
                            </div>
                            <h3>{{ s.info.title }}</h3>
                            <p>{{ s.info.text }}</p>
                        </article>
                    </div>

                    <!-- The real Mochi, connected to the Salla test store -->
                    <div v-if="props.demoUrl" class="sl-live">
                        <div class="sl-live-text">
                            <h3 class="sl-h3">{{ t.liveTitle }}</h3>
                            <p class="sl-sub">{{ t.liveLead }}</p>
                            <div class="sl-prompts">
                                <button v-for="prompt in t.prompts" :key="prompt" type="button" @click="ask(prompt)">{{ prompt }}</button>
                            </div>
                            <p class="sl-try-note">{{ t.demoNote }}</p>
                        </div>
                        <div class="sl-phone">
                            <iframe ref="demoFrame" :src="props.demoUrl" :title="t.demoFrame" loading="lazy"></iframe>
                        </div>
                    </div>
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
            <section id="sl-faq" class="sl-section sl-soft" aria-labelledby="sl-faq-title">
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
    import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
    import { usePage } from '@inertiajs/vue3';
    import FrontendLayout from './FrontendLayout.vue';
    import { CONTENT, ICONS, MOCHI_SVG } from '@/Components/SallaLanding/content';
    import { panelMarkup } from '@/Components/SallaLanding/demo';

    const props = defineProps(['companyConfig', 'pages', 'plans', 'installUrl', 'privacyUrl', 'listed', 'demoUrl', 'demoProducts']);

    const page = usePage();
    const isAr = computed(() => String(page.props.currentLanguage || 'ar').toLowerCase().startsWith('ar'));
    const t = computed(() => CONTENT[isAr.value ? 'ar' : 'en']);
    const installLabel = computed(() => (props.listed ? t.value.install : t.value.installSoon));

    // Salla reviewers asked that this page show only what Salla merchants get: no links to the WhatsApp site.
    const site = computed(() => ({
        home: '/salla',
        nav: [
            { label: t.value.nav.features, href: '#sl-features' },
            { label: t.value.nav.try, href: '#sl-try' },
            { label: t.value.nav.pricing, href: '#sl-pricing' },
            { label: t.value.nav.faq, href: '#sl-faq' },
        ],
        cta: { label: installLabel.value, href: props.installUrl },
        footerTitle: t.value.nav.footerTitle,
        footerLinks: [
            { label: t.value.privacy, href: '/pages/salla-app-privacy-policy' },
            { label: 'support@botzo.sa', href: 'mailto:support@botzo.sa', ltr: true },
            { label: '0535200404', href: 'tel:+966535200404', ltr: true },
        ],
        tagline: t.value.nav.tagline,
    }));

    const icon = (name, size) => `<svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name]}</svg>`;
    const num = (n) => Number(n).toLocaleString('en-US');

    const s = computed(() => t.value.samples);
    const initial = computed(() => (isAr.value ? 'س' : 'S'));
    const sar = computed(() => (isAr.value ? 'ر.س' : 'SAR'));
    // Two of the demo store's real products; the card shows none without a demo store.
    const samples = computed(() => (props.demoProducts || []).slice(0, 2));

    // The three sample chats play like real conversations while they are on screen.
    const FINAL = { track: 4, suggest: 3, info: 3 };
    const fresh = () => ({ step: 0, dots: false, draft: '', press: false, out: false });
    const play = reactive({ track: fresh(), suggest: fresh(), info: fresh() });
    const trySection = ref(null);
    let run = 0;
    let observer = null;

    const wait = (ms, id) => new Promise((resolve, reject) => setTimeout(() => (id === run ? resolve() : reject(new Error('stopped'))), ms));
    const customerAsks = async (card, text, id) => {
        for (let i = 1; i <= text.length; i++) {
            card.draft = text.slice(0, i);
            await wait(42, id);
        }
        await wait(380, id);
        card.draft = '';
        card.step = 1;
    };
    const mochiReplies = async (card, step, id, think = 1100) => {
        await wait(450, id);
        card.dots = true;
        await wait(think, id);
        card.dots = false;
        card.step = step;
    };
    const scripts = {
        track: async (card, id) => {
            await customerAsks(card, s.value.track.ask, id);
            await mochiReplies(card, 2, id);
            await wait(800, id);
            card.step = 3;
            await wait(1400, id);
            card.press = true;
            await wait(300, id);
            card.press = false;
            await mochiReplies(card, 4, id, 1300);
        },
        suggest: async (card, id) => {
            await customerAsks(card, s.value.suggest.ask, id);
            await mochiReplies(card, 2, id, 1300);
            await wait(500, id);
            card.step = 3;
        },
        info: async (card, id) => {
            await customerAsks(card, s.value.info.ask, id);
            await mochiReplies(card, 2, id, 1200);
            await mochiReplies(card, 3, id, 1200);
        },
    };
    const loop = async (key, delay, id) => {
        const card = play[key];
        try {
            Object.assign(card, fresh());
            await wait(delay, id);
            for (;;) {
                await scripts[key](card, id);
                await wait(4500, id);
                card.out = true;
                await wait(400, id);
                Object.assign(card, fresh());
                await wait(500, id);
            }
        } catch {
            // Stopped: the section left the screen.
        }
    };
    const start = () => {
        const id = ++run;
        loop('track', 0, id);
        loop('suggest', 900, id);
        loop('info', 1800, id);
    };
    const showAll = () => Object.keys(FINAL).forEach((key) => Object.assign(play[key], fresh(), { step: FINAL[key] }));

    onMounted(() => {
        // The product cards appear mid-chat, so their pictures load beforehand.
        samples.value.forEach((product) => {
            if (product.image) new Image().src = product.image;
        });
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            showAll();
            return;
        }
        observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting) start();
            else run++;
        }, { threshold: 0.25 });
        if (trySection.value) observer.observe(trySection.value);
    });
    onBeforeUnmount(() => {
        run++;
        observer?.disconnect();
    });

    const period = ref('month');
    const panelLang = ref(isAr.value ? 'ar' : 'en');
    const panelMode = ref('light');
    const panelHtml = computed(() => panelMarkup(panelLang.value, MOCHI_SVG));

    // The suggested questions go to the real Mochi inside the demo store.
    const demoFrame = ref(null);
    const ask = (text) => {
        const frame = demoFrame.value;
        if (!frame || !frame.contentWindow) return;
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
.sl-try { padding: 56px 0 96px; }
.sl-head-center { text-align: center; max-width: 680px; margin: 0 auto 40px; }
.sl-head-center .sl-sub { margin-inline: auto; }
.sl-samples { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.sl-sample { border: 1px solid var(--sl-line); border-radius: 18px; background: var(--sl-card); padding: 12px 12px 22px; display: flex; flex-direction: column; }
.sl-sample h3 { font-size: 19px; font-weight: 700; margin: 20px 10px 6px !important; }
.sl-sample > p { color: var(--sl-muted); font-size: 15px; line-height: 1.8; margin: 0 10px !important; }
.sl-chat { --c-bg: #f6f7f9; --c-bubble: #ffffff; --c-line: #e8eaed; --c-me: #eaf9f0; background: var(--c-bg); border-radius: 12px; padding: 18px 14px 14px; height: 470px; overflow: hidden; display: flex; flex-direction: column; justify-content: flex-end; gap: 10px; font-size: 13.5px; line-height: 1.7; }
.dark .sl-chat { --c-bg: #0a1019; --c-bubble: #131c2a; --c-line: #1f2a3a; --c-me: #12301f; }
.sl-chat { transition: opacity .35s ease; }
.sl-chat.is-out { opacity: 0; }
.sl-chat > .sl-say, .sl-chat > .sl-mini, .sl-chat > .sl-products > .sl-product { animation: sl-pop .38s cubic-bezier(.2, .8, .2, 1) both; }
.sl-chat > .sl-products > .sl-product:nth-child(2) { animation-delay: .14s; }
@keyframes sl-pop { from { opacity: 0; transform: translateY(10px) scale(.98); } to { opacity: 1; transform: none; } }
.sl-dots { display: flex; gap: 4px; align-items: center; min-height: 23px; }
.sl-dots i { width: 6px; height: 6px; border-radius: 50%; background: var(--sl-muted); animation: sl-dot 1s infinite ease-in-out; }
.sl-dots i:nth-child(2) { animation-delay: .15s; }
.sl-dots i:nth-child(3) { animation-delay: .3s; }
@keyframes sl-dot { 0%, 60%, 100% { opacity: .35; transform: none; } 30% { opacity: 1; transform: translateY(-3px); } }
.sl-input span.draft { color: var(--sl-text); }
.sl-mini-btn { transition: transform .15s ease, opacity .15s ease; }
.sl-mini-btn.is-press { transform: scale(.95); opacity: .8; }
@media (prefers-reduced-motion: reduce) {
    .sl-chat > .sl-say, .sl-chat > .sl-mini, .sl-chat > .sl-products > .sl-product, .sl-dots i { animation: none; }
}
.sl-say { display: flex; align-items: flex-end; gap: 8px; max-width: 92%; }
.sl-say p { margin: 0 !important; padding: 9px 13px; border-radius: 14px; background: var(--c-bubble); border: 1px solid var(--c-line); }
.sl-say.me { align-self: flex-start; }
.sl-say.me p { background: var(--c-me); border-color: transparent; }
.sl-say.bot { align-self: flex-end; flex-direction: row-reverse; }
.sl-say .who { flex: none; width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; font-size: 12px; font-weight: 700; background: #d9f5e4; color: #0c7c3e; }
.dark .sl-say .who { background: #12301f; color: #4ade80; }
.sl-say .who.bot { background: transparent; }
.sl-say .who.bot svg { width: 28px; height: 28px; }
.sl-say.cont .who { visibility: hidden; }
.sl-tag { display: inline-block; font-style: normal; font-size: 11.5px; font-weight: 700; color: #0c7c3e; background: #dcfce7; border-radius: 6px; padding: 1px 8px; margin-inline-end: 6px; }
.dark .sl-tag { background: #12301f; color: #4ade80; }
.sl-mini { align-self: flex-end; width: 82%; background: var(--c-bubble); border: 1px solid var(--c-line); border-radius: 14px; padding: 12px; display: grid; gap: 8px; }
.sl-mini label { display: flex; justify-content: space-between; gap: 8px; font-size: 12px; color: var(--sl-muted); }
.sl-mini label span { color: var(--sl-text); font-weight: 600; }
.sl-mini-btn { display: block; text-align: center; font-size: 12.5px; font-weight: 600; color: #fff; background: #111827; border-radius: 9px; padding: 7px 10px; }
.dark .sl-mini-btn { background: #f1f5f9; color: #0a0f17; }
.sl-products { align-self: flex-end; display: grid; grid-template-columns: 1fr 1fr; gap: 8px; width: 88%; }
.sl-product { background: var(--c-bubble); border: 1px solid var(--c-line); border-radius: 12px; padding: 8px; display: flex; flex-direction: column; gap: 5px; font-size: 12.5px; }
.sl-product img { width: 100%; aspect-ratio: 4 / 5; object-fit: cover; border-radius: 8px; background: #f1f2f4; }
.sl-product strong { font-weight: 600; }
.sl-price { font-weight: 700; display: flex; gap: 6px; align-items: baseline; }
.sl-price s { font-weight: 400; color: var(--sl-muted); font-size: 11.5px; }
.sl-input { margin-top: 6px; display: flex; align-items: center; justify-content: space-between; gap: 8px; height: 40px; padding-inline: 14px 6px; border-radius: 12px; background: var(--c-bubble); border: 1px solid var(--c-line); color: var(--sl-muted); font-size: 12.5px; }
.sl-input i { width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; background: #111827; color: #fff; }
.dark .sl-input i { background: #f1f5f9; color: #0a0f17; }
[dir="rtl"] .sl-input i svg { transform: scaleX(-1); }
.sl-live { margin-top: 64px; display: grid; grid-template-columns: 1fr 400px; gap: 56px; align-items: center; border: 1px solid var(--sl-line); border-radius: 22px; background: var(--sl-soft); padding: 40px 48px; }
.sl-h3 { font-size: clamp(24px, 2.6vw, 32px); font-weight: 700; line-height: 1.35; }
.sl-live .sl-prompts { justify-content: flex-start; margin-top: 24px; }
.sl-prompts { display: flex; flex-wrap: wrap; gap: 10px; }
.sl-prompts button { font: inherit; font-size: 14.5px; padding: 10px 16px; min-height: 44px; border-radius: 12px; border: 1px solid var(--sl-line); background: var(--sl-card); color: var(--sl-text); cursor: pointer; transition: border-color .2s, background .2s; }
.sl-prompts button:hover { border-color: var(--sl-accent); background: rgba(37, 211, 102, .08); }
.sl-prompts button:focus-visible { outline: 3px solid var(--sl-accent); outline-offset: 2px; }
.sl-phone { border-radius: 24px; overflow: hidden; border: 1px solid var(--sl-line); background: #fff; box-shadow: 0 30px 70px -40px rgba(10, 15, 23, .45); }
.sl-phone iframe { display: block; width: 100%; height: 620px; border: 0; }
.sl-try-note { margin-top: 18px !important; font-size: 14px; color: var(--sl-muted); }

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
    .sl-split, .sl-panel-grid { grid-template-columns: 1fr; gap: 28px; }
    .sl-samples { grid-template-columns: 1fr; max-width: 460px; margin-inline: auto; }
    .sl-live { grid-template-columns: 1fr; padding: 28px 20px; gap: 28px; }
    .sl-phone { max-width: 420px; width: 100%; margin-inline: auto; }
    .sl-split-head { position: static; }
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
    .sl-pmock { padding: 16px; }
}
</style>
