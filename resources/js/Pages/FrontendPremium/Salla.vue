<template>
    <FrontendLayout :companyConfig="props.companyConfig" :pages="props.pages">
        <div class="sl" :dir="isAr ? 'rtl' : 'ltr'">
            <!-- Hero with the live conversation demo -->
            <section class="sl-hero" aria-labelledby="sl-hero-title">
                <div class="sl-dots" aria-hidden="true"></div>
                <div class="sl-wrap sl-hero-grid">
                    <div class="sl-hero-copy">
                        <span class="sl-badge" :class="{ soon: !props.listed }"><b>{{ isAr ? 'سلة' : 'Salla' }}</b>{{ props.listed ? t.badge : t.badgeSoon }}<em v-if="!props.listed"><i aria-hidden="true"></i>{{ t.soon }}</em></span>
                        <h1 id="sl-hero-title">{{ t.h1a }}<br><span class="sl-accent">{{ t.h1b }}</span></h1>
                        <p class="sl-lead">{{ t.lead }}</p>
                        <div class="sl-ctas">
                            <a class="sl-btn sl-btn-primary" :href="props.installUrl" rel="noopener">{{ installLabel }}</a>
                            <a class="sl-btn sl-btn-ghost" href="#sl-features">{{ t.seeFeatures }}</a>
                        </div>
                        <ul class="sl-chips">
                            <li v-for="chip in t.chips" :key="chip"><span class="sl-check" v-html="icon('check', 16)"></span>{{ chip }}</li>
                        </ul>
                    </div>

                    <div class="sl-stage">
                        <p class="sl-sr">{{ t.srDemo }}</p>
                        <div class="sl-device-wrap">
                            <div class="sl-mochi-float" aria-hidden="true" v-html="MOCHI_SVG"></div>
                            <div ref="device" class="sl-device" aria-hidden="true">
                                <div class="bar"><i></i><i></i><i></i><span data-url>your-store.com</span></div>
                                <div class="shop">
                                    <div class="shop-top"><div class="shop-logo"></div><div class="shop-cart" data-cart><span v-html="icon('cart', 22)"></span><b data-cart-n>1</b></div></div>
                                    <div class="shop-banner"></div>
                                    <div class="shop-grid"><div></div><div></div><div></div><div></div><div></div><div></div></div>
                                </div>
                                <div class="dash"><aside><i class="s"></i><i></i><i></i><i></i><i></i></aside><main><b></b><i></i><i></i><i></i><i></i></main></div>
                                <div class="chat">
                                    <div class="chat-head">
                                        <span class="av" v-html="MOCHI_SVG"></span>
                                        <div><strong data-title>{{ scenes.title }}</strong><small data-sub>{{ scenes.online }}</small></div>
                                    </div>
                                    <div class="chat-body" data-chat-body></div>
                                    <div class="chat-input"><span data-ph>{{ scenes.ph }}</span><i></i></div>
                                </div>
                            </div>
                        </div>
                        <div class="sl-tabs" role="tablist" :aria-label="t.demoLabel">
                            <button
                                v-for="(scene, i) in t.scenes"
                                :key="i"
                                :ref="(el) => (tabRefs[i] = el)"
                                class="sl-tab"
                                role="tab"
                                type="button"
                                :aria-selected="current === i ? 'true' : 'false'"
                                :tabindex="current === i ? 0 : -1"
                                @click="playScene(i)"
                                @keydown="onTabKey($event, i)"
                            >
                                <strong>{{ scene[0] }}</strong><span>{{ scene[1] }}</span>
                                <i class="prog" :style="{ transform: `scaleX(${progress[i] || 0})` }"></i>
                            </button>
                        </div>
                        <div class="sl-tabs-foot">
                            <button v-if="!reduceMotion" class="sl-pp" type="button" :aria-pressed="paused ? 'true' : 'false'" @click="togglePause">
                                <svg v-if="!paused" width="14" height="14" viewBox="0 0 14 14" aria-hidden="true" fill="currentColor"><rect x="2" y="1" width="3.5" height="12" rx="1"/><rect x="8.5" y="1" width="3.5" height="12" rx="1"/></svg>
                                <svg v-else width="14" height="14" viewBox="0 0 14 14" aria-hidden="true" fill="currentColor"><path d="M3 1.5v11a.8.8 0 0 0 1.2.7l8.6-5.5a.8.8 0 0 0 0-1.4L4.2.8A.8.8 0 0 0 3 1.5Z"/></svg>
                                <span>{{ paused ? t.play : t.pause }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Features -->
            <section id="sl-features" class="sl-section" aria-labelledby="sl-feat-title">
                <div class="sl-wrap">
                    <div class="sl-head reveal">
                        <span class="sl-kicker"><span aria-hidden="true">✦</span>{{ t.featKicker }}</span>
                        <h2 id="sl-feat-title">{{ t.featTitle }}</h2>
                    </div>
                    <div class="sl-feat">
                        <article v-for="f in t.features" :key="f[1]" class="sl-card reveal">
                            <div class="sl-ic" v-html="icon(f[0], 24)"></div>
                            <h3>{{ f[1] }}</h3>
                            <p>{{ f[2] }}</p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Panel inside Salla -->
            <section class="sl-section sl-soft" aria-labelledby="sl-panel-title">
                <div class="sl-wrap sl-panel-grid">
                    <div class="reveal">
                        <span class="sl-kicker"><span aria-hidden="true">✦</span>{{ t.panelKicker }}</span>
                        <h2 id="sl-panel-title" class="sl-h2">{{ t.panelTitle }}</h2>
                        <p class="sl-sub">{{ t.panelLead }}</p>
                        <ul class="sl-points">
                            <li v-for="p in t.panelPoints" :key="p"><span class="sl-dot" v-html="icon('check', 14)"></span><span>{{ p }}</span></li>
                        </ul>
                        <div class="sl-mode" aria-hidden="true">
                            <span class="on">{{ panelLang }}</span>
                            <span :class="{ on: panelTheme === 'dark' }">{{ panelTheme === 'dark' ? t.dark : t.light }}</span>
                        </div>
                    </div>
                    <div class="reveal">
                        <div ref="pmock" class="sl-pmock" data-mode="light" aria-hidden="true">
                            <div ref="pinner" class="fade"></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- How it works -->
            <section class="sl-section" aria-labelledby="sl-how-title">
                <div class="sl-wrap">
                    <div class="sl-head center reveal">
                        <span class="sl-kicker"><span aria-hidden="true">✦</span>{{ t.howKicker }}</span>
                        <h2 id="sl-how-title">{{ t.howTitle }}</h2>
                    </div>
                    <ol class="sl-how">
                        <li v-for="s in t.steps" :key="s[0]" class="reveal"><h3>{{ s[0] }}</h3><p>{{ s[1] }}</p></li>
                    </ol>
                </div>
            </section>

            <!-- Trust -->
            <section class="sl-section sl-mint" aria-labelledby="sl-trust-title">
                <div class="sl-wrap">
                    <div class="sl-head center reveal">
                        <span class="sl-kicker"><span aria-hidden="true">✦</span>{{ t.trustKicker }}</span>
                        <h2 id="sl-trust-title">{{ t.trustTitle }}</h2>
                    </div>
                    <div class="sl-trust">
                        <div v-for="f in t.trust" :key="f[1]" class="sl-card reveal">
                            <div class="sl-ic" v-html="icon(f[0], 24)"></div>
                            <h3>{{ f[1] }}</h3>
                            <p>{{ f[2] }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Pricing -->
            <section id="sl-pricing" class="sl-section" aria-labelledby="sl-price-title">
                <div class="sl-wrap">
                    <div class="sl-head center reveal">
                        <span class="sl-kicker"><span aria-hidden="true">✦</span>{{ t.priceKicker }}</span>
                        <h2 id="sl-price-title">{{ t.priceTitle }}</h2>
                        <p>{{ t.priceLead }}</p>
                        <div class="sl-toggle" role="group" :aria-label="t.priceKicker">
                            <button type="button" :aria-pressed="period === 'month' ? 'true' : 'false'" @click="period = 'month'">{{ t.monthly }}</button>
                            <button type="button" :aria-pressed="period === 'year' ? 'true' : 'false'" @click="period = 'year'">{{ t.yearly }} <em>{{ t.save }}</em></button>
                        </div>
                    </div>
                    <div class="sl-plans">
                        <article v-for="plan in props.plans" :key="plan.key" class="sl-plan reveal" :class="{ hot: plan.key === 'growth' }">
                            <span v-if="plan.key === 'growth'" class="tag">{{ t.popular }}</span>
                            <h3>{{ t.planNames[plan.key] }}</h3>
                            <p class="for">{{ t.planFor[plan.key] }}</p>
                            <div class="price"><b>{{ num(period === 'month' ? plan.price : plan.yearly) }}</b><span class="unit">{{ period === 'month' ? t.perMonth : t.perYear }}</span></div>
                            <ul>
                                <li><span class="sl-check" v-html="icon('check', 18)"></span><span><strong>{{ num(plan.replies) }}</strong> {{ t.replies }}</span></li>
                                <li><span class="sl-check" v-html="icon('check', 18)"></span><span><strong>{{ num(plan.daily) }}</strong> {{ t.daily }}</span></li>
                                <li><span class="sl-check" v-html="icon('check', 18)"></span><span>{{ t.all }}</span></li>
                            </ul>
                            <a class="sl-btn" :class="plan.key === 'growth' ? 'sl-btn-primary' : 'sl-btn-outline'" :href="props.installUrl" rel="noopener">{{ props.listed ? t.startTrial : t.installSoon }}</a>
                        </article>
                    </div>
                    <p class="sl-note">{{ t.priceNote }}</p>
                </div>
            </section>

            <!-- FAQ -->
            <section class="sl-section sl-soft" aria-labelledby="sl-faq-title">
                <div class="sl-wrap">
                    <div class="sl-head center reveal">
                        <span class="sl-kicker"><span aria-hidden="true">✦</span>{{ t.faqKicker }}</span>
                        <h2 id="sl-faq-title">{{ t.faqTitle }}</h2>
                    </div>
                    <div class="sl-faq">
                        <details v-for="(q, i) in t.faq" :key="q[0]" class="reveal" :open="i === 0">
                            <summary>{{ q[0] }}</summary>
                            <p>{{ q[1] }} <a v-if="i === t.faq.length - 1" :href="props.privacyUrl">{{ t.privacy }}</a></p>
                        </details>
                    </div>
                </div>
            </section>

            <!-- Closing call to action -->
            <section class="sl-section sl-cta-wrap">
                <div class="sl-wrap">
                    <div class="sl-cta reveal">
                        <div class="sl-cta-mochi" aria-hidden="true" v-html="MOCHI_SVG"></div>
                        <h2>{{ t.ctaTitle }}</h2>
                        <p>{{ props.listed ? t.ctaLead : t.ctaSoonLead }}</p>
                        <a class="sl-btn sl-btn-primary" :href="props.installUrl" rel="noopener">{{ installLabel }}</a>
                        <p class="sl-help">{{ t.support }} <a href="mailto:support@botzo.sa" dir="ltr">support@botzo.sa</a> · <a href="tel:+966535200404" dir="ltr">0535200404</a></p>
                    </div>
                </div>
            </section>
        </div>
    </FrontendLayout>
</template>

<script setup>
    import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
    import { usePage } from '@inertiajs/vue3';
    import FrontendLayout from './FrontendLayout.vue';
    import { CONTENT, ICONS, MOCHI_SVG, SCENES } from '@/Components/SallaLanding/content';
    import { createChatDemo, createPanelCycle } from '@/Components/SallaLanding/demo';

    const props = defineProps(['companyConfig', 'pages', 'plans', 'installUrl', 'privacyUrl', 'listed']);

    const page = usePage();
    const isAr = computed(() => String(page.props.currentLanguage || 'ar').toLowerCase().startsWith('ar'));
    const lang = computed(() => (isAr.value ? 'ar' : 'en'));
    const t = computed(() => CONTENT[lang.value]);
    const scenes = computed(() => SCENES[lang.value]);
    const installLabel = computed(() => (props.listed ? t.value.install : t.value.installSoon));

    const icon = (name, size) => `<svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name]}</svg>`;
    const num = (n) => Number(n).toLocaleString('en-US');

    const device = ref(null);
    const pmock = ref(null);
    const pinner = ref(null);
    const tabRefs = ref([]);
    const current = ref(0);
    const progress = ref([0, 0, 0, 0]);
    const paused = ref(false);
    const reduceMotion = ref(false);
    const period = ref('month');
    const panelLang = ref('');
    const panelTheme = ref('light');

    let demo = null;
    let panel = null;
    let revealer = null;

    const playScene = (i) => demo && demo.play(i);
    const togglePause = () => {
        paused.value = !paused.value;
        demo && demo.setPaused(paused.value);
    };
    const onTabKey = (event, i) => {
        const step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
        if (!step) return;
        event.preventDefault();
        const count = t.value.scenes.length;
        const next = (i + step * (isAr.value ? -1 : 1) + count) % count;
        tabRefs.value[next]?.focus();
        playScene(next);
    };

    onMounted(() => {
        demo = createChatDemo({
            device: device.value,
            copy: scenes.value,
            onScene: (i) => {
                current.value = i;
                progress.value = progress.value.map(() => 0);
            },
            onProgress: (i, share) => {
                const next = [...progress.value];
                next[i] = share;
                progress.value = next;
            },
        });
        reduceMotion.value = demo.reduce;
        demo.play(0);

        panel = createPanelCycle({
            mock: pmock.value,
            inner: pinner.value,
            mochi: MOCHI_SVG,
            startLang: lang.value,
            onState: (l, theme) => {
                panelLang.value = l === 'ar' ? 'عربي' : 'English';
                panelTheme.value = theme;
            },
        });

        revealer = new IntersectionObserver((entries) => entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const siblings = [...entry.target.parentElement.children].filter((n) => n.classList.contains('reveal'));
            entry.target.style.transitionDelay = `${Math.min(siblings.indexOf(entry.target), 5) * 70}ms`;
            entry.target.classList.add('in');
            revealer.unobserve(entry.target);
        }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        document.querySelectorAll('.sl .reveal').forEach((n) => revealer.observe(n));
    });

    onBeforeUnmount(() => {
        demo && demo.destroy();
        panel && panel.destroy();
        revealer && revealer.disconnect();
    });
</script>

<style>
/* Unscoped: the demo writes its bubbles with innerHTML, which scoped styles can't reach.
   Everything is namespaced under .sl and uses the site's own palette (FrontendLayout / app.css). */
.sl {
    --sl-bg: #ffffff;
    --sl-soft: #f9fafb;
    --sl-mint: #e4f9ec;
    --sl-card: #ffffff;
    --sl-text: #0a0f17;
    --sl-muted: #55665d;
    --sl-line: #e8ecf1;
    --sl-line-strong: #cbeed9;
    --sl-accent: #25d366;
    --sl-accent-ink: #0c7c3e;
    --sl-on-accent: #04130a;
    --sl-glow: rgba(37, 211, 102, 0.16);
    --sl-ease: cubic-bezier(.22, 1, .36, 1);
    /* the mock store and chat */
    --sl-frame: #f1f4f7;
    --sl-frame-bar: #e7ebf0;
    --sl-skel: #e2e7ed;
    --sl-chat-bg: #f6f8f7;
    --sl-bubble: #ffffff;
    background: var(--sl-bg);
    color: var(--sl-text);
    overflow-x: clip;
}
.dark .sl {
    --sl-bg: #0a0f17;
    --sl-soft: #0d1420;
    --sl-mint: #0d1420;
    --sl-card: #0d1420;
    --sl-text: #ffffff;
    --sl-muted: #94a3b8;
    --sl-line: #1a2332;
    --sl-line-strong: #1f5136;
    --sl-accent-ink: #4ade80;
    --sl-glow: rgba(37, 211, 102, 0.22);
    --sl-frame: #0d1420;
    --sl-frame-bar: #111a27;
    --sl-skel: #162131;
    --sl-chat-bg: #0f1724;
    --sl-bubble: #1a2332;
}
.sl * { box-sizing: border-box; }
.sl h1, .sl h2, .sl h3 { margin: 0; line-height: 1.3; text-wrap: balance; }
.sl p { margin: 0; }
.sl-wrap { width: min(1180px, 100% - 40px); margin-inline: auto; position: relative; z-index: 1; }
.sl-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.sl [id] { scroll-margin-top: 140px; }
.sl :focus-visible { outline: 3px solid var(--sl-accent); outline-offset: 3px; border-radius: 10px; }

/* buttons, matching the site's green CTAs */
.sl-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 48px; padding: 0 26px; border-radius: 12px; font-weight: 600; font-size: 16px; text-decoration: none; transition: transform .2s var(--sl-ease), box-shadow .2s, background .2s, filter .2s; }
.sl-btn:active { transform: scale(.97); }
.sl-btn-primary { background: var(--sl-accent); color: var(--sl-on-accent); box-shadow: 0 12px 30px -14px rgba(37, 211, 102, .8); }
.sl-btn-primary:hover { filter: brightness(.95); transform: translateY(-1px); }
.sl-btn-ghost { border: 1px solid var(--sl-line); color: var(--sl-text); background: var(--sl-card); }
.sl-btn-ghost:hover { border-color: var(--sl-line-strong); background: var(--sl-soft); }
.sl-btn-outline { border: 1.5px solid var(--sl-line-strong); color: var(--sl-accent-ink); background: transparent; }
.sl-btn-outline:hover { background: var(--sl-mint); }

.sl-kicker { display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 14px; background: var(--sl-card); border: 1px solid var(--sl-line); color: var(--sl-accent-ink); font-size: 15px; font-weight: 500; margin-bottom: 18px; box-shadow: 0 10px 24px -20px rgba(10, 15, 23, .5); }
.sl-kicker span { color: var(--sl-accent); }

/* hero */
.sl-hero { position: relative; isolation: isolate; padding: 72px 0 96px; overflow: hidden; }
.sl-hero::before { content: ""; position: absolute; inset: -20% -10% auto; height: 820px; z-index: -1; background: radial-gradient(38% 50% at 18% 30%, var(--sl-glow), transparent 70%), radial-gradient(30% 40% at 85% 15%, rgba(37, 211, 102, .1), transparent 70%); animation: sl-drift 16s ease-in-out infinite alternate; }
.sl-dots { position: absolute; inset: 0; z-index: -1; background-image: radial-gradient(var(--sl-line) 1.2px, transparent 1.2px); background-size: 26px 26px; mask-image: radial-gradient(70% 70% at 50% 30%, #000, transparent); -webkit-mask-image: radial-gradient(70% 70% at 50% 30%, #000, transparent); opacity: .9; }
@keyframes sl-drift { to { transform: translate3d(0, 36px, 0) scale(1.05); } }
.sl-hero-grid { display: grid; grid-template-columns: 1fr 1.02fr; gap: 56px; align-items: center; }
.sl-badge { display: inline-flex; align-items: center; gap: 10px; padding: 6px 14px 6px 6px; border-radius: 99px; background: var(--sl-card); border: 1px solid var(--sl-line); font-size: 14px; color: var(--sl-muted); }
[dir=rtl] .sl-badge { padding: 6px 6px 6px 14px; }
.sl-badge.soon { border-color: #baf3e6; }
.dark .sl-badge.soon { border-color: #1f4f4a; }
.sl-badge em { display: inline-flex; align-items: center; gap: 6px; font-style: normal; font-size: 12px; font-weight: 700; color: #004d5a; background: #baf3e6; padding: 3px 10px; border-radius: 99px; margin-inline-start: 2px; }
.sl-badge em i { width: 7px; height: 7px; border-radius: 50%; background: #004d5a; animation: sl-pulse 1.6s ease-in-out infinite; }
@keyframes sl-pulse { 50% { opacity: .25; transform: scale(.7); } }
.sl-badge b { background: #004d5a; color: #fff; font-size: 12px; padding: 3px 10px; border-radius: 99px; font-weight: 700; }
.sl-hero h1 { font-size: clamp(34px, 4.4vw, 54px); font-weight: 700; margin: 22px 0 20px; }
.sl-accent { color: var(--sl-accent); }
[dir=ltr] .sl-hero h1 { font-size: clamp(32px, 3.8vw, 48px); }
.sl-lead { font-size: clamp(17px, 1.5vw, 19px); line-height: 1.75; color: var(--sl-muted); max-width: 560px; }
.sl-ctas { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 32px; }
.sl-chips { display: flex; flex-wrap: wrap; gap: 8px 20px; margin: 26px 0 0; padding: 0; list-style: none; }
.sl-chips li { display: flex; align-items: center; gap: 8px; font-size: 14.5px; color: var(--sl-muted); }
.sl-check { display: inline-flex; color: var(--sl-accent); flex: none; }
.sl-check svg { stroke-width: 2.4; }

/* the mock store with the chat widget */
.sl-stage, .sl-device-wrap { position: relative; }
.sl-device { position: relative; border-radius: 22px; background: var(--sl-frame); border: 1px solid var(--sl-line); box-shadow: 0 40px 100px -40px rgba(10, 15, 23, .45), 0 0 0 8px var(--sl-glow); overflow: hidden; aspect-ratio: 1 / 1.02; }
.sl-device .bar { display: flex; align-items: center; gap: 7px; height: 38px; padding: 0 14px; background: var(--sl-frame-bar); border-bottom: 1px solid var(--sl-line); }
.sl-device .bar i { width: 10px; height: 10px; border-radius: 50%; background: var(--sl-skel); }
.sl-device .bar span { margin-inline-start: 12px; flex: 1; max-width: 260px; height: 22px; border-radius: 7px; background: var(--sl-bg); color: var(--sl-muted); font-size: 11.5px; display: flex; align-items: center; padding: 0 10px; direction: ltr; }
.sl-device .shop { position: absolute; inset: 38px 0 0; padding: 18px; transition: opacity .45s var(--sl-ease); }
.sl-device .shop-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
.sl-device .shop-logo { width: 86px; height: 14px; border-radius: 6px; background: var(--sl-skel); }
.sl-device .shop-cart { position: relative; color: var(--sl-muted); }
.sl-device .shop-cart span { display: flex; }
.sl-device .shop-cart b { position: absolute; top: -7px; inset-inline-end: -8px; min-width: 18px; height: 18px; border-radius: 9px; background: var(--sl-accent); color: var(--sl-on-accent); font-size: 11px; display: grid; place-items: center; transform: scale(0); transition: transform .35s var(--sl-ease); }
.sl-device .shop-cart b.on { transform: scale(1); }
.sl-device .shop-cart.bump { animation: sl-bump .5s var(--sl-ease); }
@keyframes sl-bump { 40% { transform: scale(1.25) rotate(-8deg); } }
.sl-device .shop-banner { height: 82px; border-radius: 14px; background: linear-gradient(120deg, var(--sl-mint), var(--sl-skel)); margin-bottom: 14px; }
.sl-device .shop-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.sl-device .shop-grid div { aspect-ratio: .8; border-radius: 12px; background: var(--sl-skel); }
.sl-device .dash { position: absolute; inset: 38px 0 0; display: grid; grid-template-columns: 62px 1fr; opacity: 0; transition: opacity .45s var(--sl-ease); background: var(--sl-frame); }
.sl-device .dash aside { background: var(--sl-bg); border-inline-end: 1px solid var(--sl-line); display: flex; flex-direction: column; align-items: center; gap: 12px; padding-top: 16px; }
.sl-device .dash aside i { width: 26px; height: 26px; border-radius: 8px; background: var(--sl-skel); }
.sl-device .dash aside i.s { background: #004d5a; }
.sl-device .dash main { padding: 16px; }
.sl-device .dash main b { display: block; width: 40%; height: 12px; border-radius: 6px; background: var(--sl-skel); margin-bottom: 10px; }
.sl-device .dash main i { display: block; height: 44px; border-radius: 12px; background: var(--sl-bg); border: 1px solid var(--sl-line); margin-bottom: 8px; }
.sl-device.is-panel .shop { opacity: 0; }
.sl-device.is-panel .dash { opacity: 1; }

.sl-device .chat { position: absolute; bottom: 16px; inset-inline-end: 16px; width: min(340px, calc(100% - 32px)); height: calc(100% - 38px - 32px); max-height: 470px; background: var(--sl-chat-bg); color: var(--sl-text); border: 1px solid var(--sl-line); border-radius: 18px; box-shadow: 0 24px 60px -20px rgba(10, 15, 23, .45); display: flex; flex-direction: column; overflow: hidden; transition: width .5s var(--sl-ease); }
.sl-device.is-panel .chat { width: calc(100% - 62px - 32px); }
.sl-device .chat-head { display: flex; align-items: center; gap: 10px; padding: 12px 14px; background: var(--sl-accent); color: var(--sl-on-accent); transition: background .4s, color .4s; }
.sl-device.is-panel .chat-head { background: #004d5a; color: #fff; }
.sl-device .chat-head .av { width: 36px; height: 36px; border-radius: 50%; background: #fff; display: grid; place-items: center; flex: none; }
.sl-device .chat-head .av svg { width: 28px; height: 27px; }
.sl-device .chat-head strong { display: block; font-size: 14.5px; line-height: 1.2; }
.sl-device .chat-head small { font-size: 12px; opacity: .9; display: flex; align-items: center; gap: 6px; }
.sl-device .chat-head small::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: #fff; }
.sl-device .chat-head small.off::before { background: #ffb020; }
.sl-device .chat-body { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; gap: 8px; padding: 14px 12px; overflow: hidden; }
.sl-device .msg { max-width: 86%; padding: 9px 13px; border-radius: 16px; font-size: 13.5px; line-height: 1.55; animation: sl-pop .42s var(--sl-ease) both; unicode-bidi: plaintext; }
.sl-device .msg.c { align-self: flex-start; background: var(--sl-bubble); border: 1px solid var(--sl-line); border-start-start-radius: 5px; }
.sl-device .msg.m { align-self: flex-end; background: var(--sl-accent); color: var(--sl-on-accent); border-start-end-radius: 5px; }
.sl-device .msg.you { align-self: flex-end; background: #004d5a; color: #fff; border-start-end-radius: 5px; }
.sl-device .msg .who { display: block; font-size: 11px; opacity: .75; margin-bottom: 2px; }
@keyframes sl-pop { from { opacity: 0; transform: translateY(10px) scale(.96); } to { opacity: 1; transform: none; } }
.sl-device .typing { align-self: flex-end; display: flex; gap: 4px; padding: 12px 14px; background: var(--sl-mint); border-radius: 16px; border-start-end-radius: 5px; animation: sl-pop .3s var(--sl-ease) both; }
.sl-device .typing i { width: 6px; height: 6px; border-radius: 50%; background: var(--sl-accent); animation: sl-dot 1s infinite; }
.sl-device .typing i:nth-child(2) { animation-delay: .15s; }
.sl-device .typing i:nth-child(3) { animation-delay: .3s; }
@keyframes sl-dot { 0%, 60%, 100% { opacity: .3; transform: none; } 30% { opacity: 1; transform: translateY(-3px); } }
.sl-device .products { align-self: stretch; display: flex; gap: 8px; animation: sl-pop .45s var(--sl-ease) both; }
.sl-device .prod { flex: 1; min-width: 0; background: var(--sl-bubble); border: 1px solid var(--sl-line); border-radius: 14px; padding: 7px; font-size: 11.5px; line-height: 1.35; transition: border-color .3s, box-shadow .3s, transform .3s var(--sl-ease); }
.sl-device .prod.pick { border-color: var(--sl-accent); box-shadow: 0 0 0 3px var(--sl-glow); transform: translateY(-3px); }
.sl-device .prod .img { aspect-ratio: 1; border-radius: 10px; display: grid; place-items: center; margin-bottom: 6px; }
.sl-device .prod .img svg { width: 46%; height: auto; }
.sl-device .prod b { display: block; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sl-device .prod .pr { display: flex; gap: 5px; align-items: baseline; margin-top: 2px; }
.sl-device .prod .pr strong { color: var(--sl-accent-ink); font-size: 12px; }
.sl-device .prod .pr s { color: var(--sl-muted); font-size: 10.5px; }
.sl-device .prod .off { display: inline-block; margin-top: 4px; font-size: 10px; font-weight: 600; color: #0c7c3e; background: #e4f9ec; border-radius: 6px; padding: 1px 6px; }
.sl-device .chips-row { align-self: flex-end; display: flex; gap: 6px; animation: sl-pop .35s var(--sl-ease) both; }
.sl-device .chips-row span { font-size: 12.5px; padding: 6px 12px; border-radius: 99px; border: 1.5px solid var(--sl-line-strong); color: var(--sl-accent-ink); background: var(--sl-bubble); transition: all .25s; }
.sl-device .chips-row span.on { background: var(--sl-accent); color: var(--sl-on-accent); border-color: var(--sl-accent); transform: scale(1.06); }
.sl-device .added { align-self: flex-end; display: flex; flex-direction: column; gap: 8px; width: 86%; padding: 10px; border-radius: 14px; background: var(--sl-bubble); border: 1px solid var(--sl-line); animation: sl-pop .45s var(--sl-ease) both; }
.sl-device .added .row { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--sl-accent-ink); }
.sl-device .added .row svg { flex: none; background: var(--sl-mint); border-radius: 50%; padding: 3px; }
.sl-device .added .go { display: flex; justify-content: center; align-items: center; height: 36px; border-radius: 10px; background: var(--sl-accent); color: var(--sl-on-accent); font-weight: 700; font-size: 13px; transition: transform .2s; }
.sl-device .added .go.press { transform: scale(.94); }
.sl-device .track { align-self: flex-end; width: 88%; background: var(--sl-bubble); border: 1px solid var(--sl-line); border-radius: 14px; padding: 12px; font-size: 12.5px; animation: sl-pop .45s var(--sl-ease) both; }
.sl-device .track b { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 10px; }
.sl-device .track b span { color: #0c7c3e; background: #e4f9ec; border-radius: 6px; padding: 0 7px; font-size: 11.5px; }
.sl-device .steps-line { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; }
.sl-device .steps-line i { height: 5px; border-radius: 3px; background: var(--sl-line); position: relative; overflow: hidden; }
.sl-device .steps-line i::after { content: ""; position: absolute; inset: 0; background: var(--sl-accent); transform: scaleX(0); transform-origin: left; transition: transform .5s var(--sl-ease); }
[dir=rtl] .sl-device .steps-line i::after { transform-origin: right; }
.sl-device .steps-line i.on::after { transform: scaleX(1); }
.sl-device .steps-txt { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; margin-top: 6px; font-size: 10.5px; color: var(--sl-muted); }
.sl-device .note { align-self: center; font-size: 11.5px; color: #6b5a00; background: #fff4cc; border-radius: 99px; padding: 4px 12px; animation: sl-pop .35s var(--sl-ease) both; text-align: center; }
.sl-device .resume { align-self: center; font-size: 12.5px; font-weight: 600; color: var(--sl-accent-ink); border: 1.5px solid var(--sl-line-strong); background: var(--sl-bubble); border-radius: 10px; padding: 7px 14px; animation: sl-pop .35s var(--sl-ease) both; transition: all .25s; }
.sl-device .resume.press { background: var(--sl-accent); color: var(--sl-on-accent); transform: scale(.95); }
.sl-device .chat-input { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-top: 1px solid var(--sl-line); font-size: 12.5px; color: var(--sl-muted); }
.sl-device .chat-input span { flex: 1; height: 34px; border-radius: 10px; background: var(--sl-bubble); display: flex; align-items: center; padding: 0 12px; }
.sl-device .chat-input i { width: 34px; height: 34px; border-radius: 10px; background: var(--sl-accent); flex: none; }

.sl-mochi-float { position: absolute; width: 88px; inset-inline-start: -34px; bottom: 40px; z-index: 3; filter: drop-shadow(0 18px 26px rgba(10, 15, 23, .35)); animation: sl-float 5s ease-in-out infinite; }
.sl-mochi-float svg, .sl-cta-mochi svg { width: 100%; height: auto; display: block; }
.sl-mochi-float .eye { transform-origin: center; transform-box: fill-box; animation: sl-blink 5s infinite; }
@keyframes sl-float { 50% { transform: translateY(-12px) rotate(-3deg); } }
@keyframes sl-blink { 0%, 46%, 50%, 100% { transform: none; } 48% { transform: scaleY(.1); } }

.sl-tabs { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 18px; }
.sl-tab { position: relative; text-align: start; background: var(--sl-card); border: 1px solid var(--sl-line); border-radius: 14px; padding: 12px 12px 14px; color: var(--sl-muted); font: inherit; cursor: pointer; overflow: hidden; transition: background .25s, border-color .25s, box-shadow .25s; min-height: 44px; }
.sl-tab:hover { border-color: var(--sl-line-strong); }
.sl-tab strong { display: block; font-size: 13.5px; line-height: 1.35; color: var(--sl-text); font-weight: 600; }
.sl-tab span { display: block; font-size: 12px; line-height: 1.4; margin-top: 3px; }
.sl-tab .prog { position: absolute; inset-inline: 0; bottom: 0; height: 3px; background: var(--sl-accent); transform-origin: left; transition: transform .6s var(--sl-ease); }
[dir=rtl] .sl-tab .prog { transform-origin: right; }
.sl-tab[aria-selected=true] { border-color: var(--sl-accent); box-shadow: 0 14px 30px -22px rgba(37, 211, 102, .9); }
.sl-tabs-foot { display: flex; justify-content: flex-end; margin-top: 10px; }
.sl-pp { display: inline-flex; align-items: center; gap: 8px; background: none; border: 0; color: var(--sl-muted); font: inherit; font-size: 13px; cursor: pointer; padding: 8px 10px; border-radius: 10px; min-height: 40px; }
.sl-pp:hover { color: var(--sl-text); background: var(--sl-soft); }

/* sections */
.sl-section { position: relative; padding: 100px 0; background: var(--sl-bg); }
.sl-soft { background: var(--sl-soft); }
.sl-mint { background: var(--sl-mint); }
.dark .sl-soft, .dark .sl-mint { border-block: 1px solid var(--sl-line); }
.sl-head { max-width: 700px; margin-bottom: 52px; }
.sl-head.center { margin-inline: auto; text-align: center; }
.sl-head h2, .sl-h2 { font-size: clamp(30px, 3.6vw, 44px); font-weight: 700; }
.sl-head p, .sl-sub { margin-top: 14px; color: var(--sl-muted); font-size: 18px; line-height: 1.7; }
.sl .reveal { opacity: 0; transform: translateY(24px); transition: opacity .8s var(--sl-ease), transform .8s var(--sl-ease); }
.sl .reveal.in { opacity: 1; transform: none; }

.sl-feat { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
.sl-card { background: var(--sl-card); border: 1px solid var(--sl-line); border-radius: 20px; padding: 28px; transition: transform .35s var(--sl-ease), box-shadow .35s var(--sl-ease), border-color .35s; }
.sl-card:hover { transform: translateY(-4px); border-color: var(--sl-accent); box-shadow: 0 24px 50px -30px rgba(37, 211, 102, .55); }
.sl-ic { width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center; color: var(--sl-accent-ink); background: var(--sl-mint); margin-bottom: 18px; }
.dark .sl-ic { background: rgba(37, 211, 102, .12); }
.sl-card h3 { font-size: 19px; font-weight: 600; margin-bottom: 8px; }
.sl-card p { color: var(--sl-muted); font-size: 15.5px; line-height: 1.7; }

.sl-panel-grid { display: grid; grid-template-columns: 1fr 1.1fr; gap: 64px; align-items: center; }
.sl-points { list-style: none; padding: 0; margin: 28px 0 0; display: grid; gap: 14px; }
.sl-points li { display: flex; gap: 12px; align-items: flex-start; font-size: 16.5px; }
.sl-dot { display: grid; place-items: center; width: 22px; height: 22px; border-radius: 50%; background: var(--sl-accent); color: var(--sl-on-accent); flex: none; margin-top: 3px; }
.sl-dot svg { stroke-width: 3; }
.sl-mode { display: flex; gap: 8px; margin-top: 28px; }
.sl-mode span { font-size: 13px; padding: 6px 12px; border-radius: 99px; background: var(--sl-card); border: 1px solid var(--sl-line); color: var(--sl-muted); transition: all .3s; }
.sl-mode span.on { background: var(--sl-text); color: var(--sl-bg); border-color: var(--sl-text); }

/* Salla's own panel colors: this mock shows the panel as merchants see it inside Salla. */
.sl-pmock { --bg: #f7f7f8; --surface: #ffffff; --t: #1d1f24; --m: #5f6470; --l: #e6e7eb; --fill: #16a34a; --track: #e6e7eb; background: var(--bg); color: var(--t); border-radius: 22px; border: 1px solid var(--l); padding: 22px; box-shadow: 0 40px 90px -40px rgba(10, 15, 23, .4); transition: background .6s, color .6s, border-color .6s; min-height: 420px; }
.sl-pmock[data-mode=dark] { --bg: #222222; --surface: #2a2b2d; --t: #f5f5f5; --m: #c9cacc; --l: #3e3f42; --fill: #4ade80; --track: #45464a; }
.sl-pmock .fade { transition: opacity .3s; }
.sl-pmock .fade.hide { opacity: 0; }
.sl-pmock .ptabs { display: flex; gap: 6px; margin-bottom: 18px; }
.sl-pmock .ptabs span { font-size: 13px; padding: 7px 12px; border-radius: 10px; color: var(--m); }
.sl-pmock .ptabs span:first-child { background: var(--surface); color: var(--t); box-shadow: 0 1px 0 var(--l); }
.sl-pmock .pbox { background: var(--surface); border: 1px solid var(--l); border-radius: 16px; padding: 18px; margin-bottom: 12px; transition: background .6s, border-color .6s; }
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
.sl-pmock .pconv i { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #63db9b, #21c8f5); flex: none; }
.sl-pmock .pconv span { flex: 1; font-size: 14px; min-width: 0; }
.sl-pmock .pconv span small { display: block; color: var(--m); font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sl-pmock .pconv em { font-style: normal; font-size: 12px; color: var(--m); }

.sl-how { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; counter-reset: sl-step; padding: 0; margin: 0; }
.sl-how li { list-style: none; position: relative; padding: 26px; border-radius: 20px; background: var(--sl-card); border: 1px solid var(--sl-line); }
.sl-how li::before { counter-increment: sl-step; content: counter(sl-step); display: grid; place-items: center; width: 44px; height: 44px; border-radius: 14px; background: var(--sl-accent); color: var(--sl-on-accent); font-weight: 700; font-size: 18px; margin-bottom: 18px; }
.sl-how h3 { font-size: 18px; font-weight: 600; margin-bottom: 6px; }
.sl-how p { color: var(--sl-muted); font-size: 15px; line-height: 1.7; }

.sl-trust { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }

.sl-toggle { display: inline-flex; align-items: center; gap: 4px; padding: 5px; border-radius: 14px; background: var(--sl-soft); border: 1px solid var(--sl-line); margin-top: 26px; }
.sl-toggle button { font: inherit; font-size: 15px; font-weight: 600; border: 0; background: none; color: var(--sl-muted); padding: 9px 18px; border-radius: 10px; cursor: pointer; min-height: 42px; display: inline-flex; align-items: center; gap: 8px; transition: all .25s; }
.sl-toggle button[aria-pressed=true] { background: var(--sl-card); color: var(--sl-text); box-shadow: 0 2px 8px rgba(10, 15, 23, .12); }
.dark .sl-toggle button[aria-pressed=true] { background: #1a2332; }
.sl-toggle em { font-style: normal; font-size: 12px; color: #0c7c3e; background: #e4f9ec; padding: 2px 8px; border-radius: 99px; }
.sl-plans { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; align-items: stretch; }
.sl-plan { display: flex; flex-direction: column; padding: 30px; border-radius: 24px; border: 1px solid var(--sl-line); background: var(--sl-card); position: relative; }
.sl-plan.hot { border: 1.5px solid var(--sl-accent); box-shadow: 0 30px 70px -40px rgba(37, 211, 102, .85); }
.sl-plan .tag { position: absolute; top: -13px; inset-inline-start: 30px; background: var(--sl-accent); color: var(--sl-on-accent); font-size: 12.5px; font-weight: 700; padding: 4px 12px; border-radius: 99px; }
.sl-plan h3 { font-size: 20px; font-weight: 600; }
.sl-plan .for { color: var(--sl-muted); font-size: 14.5px; margin-top: 2px; }
.sl-plan .price { display: flex; align-items: baseline; gap: 8px; margin: 22px 0 4px; }
.sl-plan .price b { font-size: 46px; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1; }
.sl-plan .unit { color: var(--sl-muted); font-size: 14.5px; }
.sl-plan ul { list-style: none; padding: 0; margin: 22px 0 28px; display: grid; gap: 12px; flex: 1; }
.sl-plan li { display: flex; gap: 10px; align-items: flex-start; font-size: 15px; color: var(--sl-muted); }
.sl-plan li strong { color: var(--sl-text); font-variant-numeric: tabular-nums; }
.sl-plan li .sl-check { margin-top: 2px; }
.sl-plan .sl-btn { width: 100%; }
.sl-note { text-align: center; color: var(--sl-muted); font-size: 14.5px; margin-top: 26px !important; }

.sl-faq { max-width: 820px; margin-inline: auto; display: grid; gap: 12px; }
.sl-faq details { border: 1px solid var(--sl-line); border-radius: 18px; background: var(--sl-card); transition: border-color .25s, box-shadow .25s; }
.sl-faq details[open] { border-color: var(--sl-accent); box-shadow: 0 18px 40px -32px rgba(37, 211, 102, .8); }
.sl-faq summary { list-style: none; cursor: pointer; padding: 20px 24px; font-weight: 600; font-size: 17px; display: flex; justify-content: space-between; gap: 16px; align-items: center; min-height: 44px; }
.sl-faq summary::-webkit-details-marker { display: none; }
.sl-faq summary::after { content: ""; width: 10px; height: 10px; flex: none; border-inline-end: 2px solid var(--sl-muted); border-bottom: 2px solid var(--sl-muted); transform: rotate(45deg) translate(-2px, -2px); transition: transform .3s var(--sl-ease); }
.sl-faq details[open] summary::after { transform: rotate(225deg) translate(-2px, -2px); }
.sl-faq details p { padding: 0 24px 22px; color: var(--sl-muted); font-size: 16px; line-height: 1.75; }
.sl-faq details a, .sl-help a { color: var(--sl-accent-ink); }

.sl-cta-wrap { padding-top: 0; background: var(--sl-soft); }
.sl-cta { position: relative; overflow: hidden; border-radius: 32px; background: #0a0f17; color: #fff; padding: 64px 40px; text-align: center; isolation: isolate; }
.dark .sl-cta { background: #0d1420; border: 1px solid var(--sl-line); }
.sl-cta::before { content: ""; position: absolute; inset: 0; z-index: -1; background: radial-gradient(50% 80% at 50% 120%, rgba(37, 211, 102, .35), transparent), radial-gradient(30% 50% at 10% 0%, rgba(37, 211, 102, .12), transparent); }
.sl-cta-mochi { width: 92px; margin: 0 auto 18px; animation: sl-float 5s ease-in-out infinite; }
.sl-cta h2 { font-size: clamp(28px, 3.6vw, 42px); font-weight: 700; }
.sl-cta > p { color: #94a3b8; font-size: 18px; margin: 14px auto 30px; max-width: 560px; }
.sl-cta .sl-help { margin: 22px auto 0; font-size: 14.5px; color: #94a3b8; }
.sl-cta .sl-help a { color: #4ade80; text-decoration: none; }

@media (max-width: 1024px) {
    .sl-hero-grid, .sl-panel-grid { grid-template-columns: 1fr; gap: 48px; }
    .sl-hero { padding-top: 40px; }
    .sl-feat, .sl-trust, .sl-how { grid-template-columns: 1fr 1fr; }
    .sl-plans { grid-template-columns: 1fr; max-width: 480px; margin-inline: auto; }
    .sl-plan.hot { order: -1; }
    .sl-mochi-float { inset-inline-start: -8px; width: 72px; }
}
@media (max-width: 640px) {
    .sl-wrap { width: calc(100% - 32px); }
    .sl-section { padding: 72px 0; }
    .sl-feat, .sl-trust, .sl-how { grid-template-columns: 1fr; }
    .sl-tabs { grid-template-columns: 1fr 1fr; }
    .sl-tab span { display: none; }
    .sl-device { aspect-ratio: auto; height: 560px; }
    .sl-device .shop, .sl-device .dash { display: none; }
    .sl-device .chat, .sl-device.is-panel .chat { inset: 38px 0 0; width: 100%; height: auto; max-height: none; border-radius: 0; border: 0; }
    .sl-mochi-float { display: none; }
    .sl-ctas .sl-btn { flex: 1; }
    .sl-cta { padding: 52px 22px; border-radius: 24px; }
    .sl-pmock { padding: 16px; }
}
@media (prefers-reduced-motion: reduce) {
    .sl *, .sl *::before, .sl *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    .sl .reveal { opacity: 1; transform: none; }
}
</style>
