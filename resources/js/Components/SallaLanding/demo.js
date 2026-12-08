import { PANEL } from './content';

/** The merchant panel as it looks inside Salla, in the language the visitor picks. */
export function panelMarkup(lang, mochi) {
    const x = PANEL[lang];

    return `<div class="ptabs">${x.tabs.map((t) => `<span>${t}</span>`).join('')}</div>
        <div class="pbox"><div class="prow"><span class="mo">${mochi}</span><div><strong>${x.on}</strong><small>${x.sub}</small></div><span class="switch"></span></div></div>
        <div class="pbox"><small class="pm">${x.left}</small><div class="meter"><i></i></div><small class="pm">${x.of}</small></div>
        <div class="pstats"><div class="pbox"><b>38</b><small class="pm">${x.today}</small></div><div class="pbox"><b>12</b><small class="pm">${x.sales}</small></div></div>
        <div class="pbox pconvs"><small class="pm">${x.recent}</small>${x.convs.map(([n, m, w]) => `<div class="pconv"><i></i><span>${n}<small>${m}</small></span><em>${w}</em></div>`).join('')}</div>`;
}
