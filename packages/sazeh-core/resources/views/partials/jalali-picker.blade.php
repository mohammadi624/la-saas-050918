@once
<style>
.sjp-wrap{position:relative;display:flex;align-items:center;width:100%}
.sjp-wrap input.sjp-input{padding-inline-end:64px!important;direction:ltr;text-align:left;font-variant-numeric:tabular-nums;cursor:pointer}
.sjp-actions-in{position:absolute;inset-inline-end:6px;top:50%;transform:translateY(-50%);display:flex;align-items:center;gap:4px}
.sjp-ico-btn{width:26px;height:26px;border-radius:7px;border:1px solid transparent;background:transparent;color:#64748b;display:grid;place-items:center;cursor:pointer;padding:0;font-size:14px;line-height:1}
.sjp-ico-btn:hover{background:#f1f5f9;color:#0f172a;border-color:#e2e8f0}
.sjp-clear{display:none;font-size:15px;font-weight:700}
.sjp-wrap.has-val .sjp-clear{display:grid}
.sjp-pop{position:fixed;z-index:9999;width:304px;background:#fff;border:1px solid #cbd5e1;border-radius:14px;box-shadow:0 18px 40px rgba(15,23,42,.18);padding:12px;direction:rtl;font-family:inherit;color:#0f172a;user-select:none}
.sjp-pop[hidden]{display:none!important}
.sjp-head{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:10px}
.sjp-nav{width:28px;height:28px;border:1px solid #e2e8f0;background:#f8fafc;border-radius:8px;cursor:pointer;display:grid;place-items:center;font-weight:700;color:#334155}
.sjp-nav:hover{background:#eff6ff;border-color:#bfdbfe;color:#1d4ed8}
.sjp-ym{display:flex;align-items:center;gap:6px;flex:1;justify-content:center}
.sjp-ym select{border:1px solid #e2e8f0;border-radius:8px;padding:3px 6px;font-family:inherit;font-size:12.5px;font-weight:700;background:#fff;color:#0f172a;cursor:pointer}
.sjp-wd{display:grid;grid-template-columns:repeat(7,1fr);gap:4px;text-align:center;font-size:11.5px;font-weight:700;color:#64748b;margin-bottom:6px}
.sjp-days{display:grid;grid-template-columns:repeat(7,1fr);gap:4px}
.sjp-day{height:32px;border:none;border-radius:8px;background:transparent;cursor:pointer;font-family:inherit;font-size:12.5px;font-weight:600;color:#1e293b;display:grid;place-items:center;transition:background .12s,color .12s}
.sjp-day:hover{background:#eff6ff;color:#1d4ed8}
.sjp-day.is-today{border:1px solid #93c5fd;color:#1d4ed8;background:#f8fbff}
.sjp-day.is-sel{background:var(--pri,#2563eb);color:#fff!important;font-weight:800}
.sjp-day.is-empty{pointer-events:none;visibility:hidden}
.sjp-time{margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;color:#475569;font-weight:700}
.sjp-time-sel{display:flex;align-items:center;gap:4px;direction:ltr}
.sjp-time select{border:1px solid #e2e8f0;border-radius:8px;padding:4px 8px;font-family:inherit;font-size:12.5px;font-weight:700;background:#f8fafc;color:#0f172a}
.sjp-foot{margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:6px}
.sjp-fbtn{border:1px solid #e2e8f0;background:#f8fafc;color:#334155;border-radius:8px;padding:5px 10px;font-family:inherit;font-size:12px;font-weight:700;cursor:pointer}
.sjp-fbtn:hover{background:#f1f5f9}
.sjp-fbtn-pri{background:var(--pri,#2563eb);border-color:var(--pri,#2563eb);color:#fff}
.sjp-fbtn-pri:hover{opacity:.92}
</style>
<script>
(function () {
    if (window.SazehJalaliPicker) return;

    const MONTHS = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
    const WEEKDAYS = ['ش','ی','د','س','چ','پ','ج'];
    const FA_DIGITS = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];

    function toFa(v) {
        return String(v).replace(/\d/g, d => FA_DIGITS[Number(d)]);
    }
    function toEn(v) {
        return String(v || '')
            .replace(/[۰-۹]/g, ch => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(ch)))
            .replace(/[٠-٩]/g, ch => String('٠١٢٣٤٥٦٧٨٩'.indexOf(ch)));
    }
    function pad2(n) {
        return String(n).padStart(2, '0');
    }
    function gToJ(gy, gm, gd) {
        const g_d_m = [0,31,59,90,120,151,181,212,243,273,304,334];
        const gy2 = gm > 2 ? gy + 1 : gy;
        let days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + g_d_m[gm - 1];
        let jy = -1595 + (33 * Math.floor(days / 12053));
        days %= 12053;
        jy += 4 * Math.floor(days / 1461);
        days %= 1461;
        if (days > 365) {
            jy += Math.floor((days - 1) / 365);
            days = (days - 1) % 365;
        }
        let jm, jd;
        if (days < 186) {
            jm = 1 + Math.floor(days / 31);
            jd = 1 + (days % 31);
        } else {
            jm = 7 + Math.floor((days - 186) / 30);
            jd = 1 + ((days - 186) % 30);
        }
        return [jy, jm, jd];
    }
    function jToG(jy, jm, jd) {
        jy += 1595;
        let days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4) + jd + (jm < 7 ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
        let gy = 400 * Math.floor(days / 146097);
        days %= 146097;
        if (days > 36524) {
            days--;
            gy += 100 * Math.floor(days / 36524);
            days %= 36524;
            if (days >= 365) days++;
        }
        gy += 4 * Math.floor(days / 1461);
        days %= 1461;
        if (days > 365) {
            gy += Math.floor((days - 1) / 365);
            days = (days - 1) % 365;
        }
        let gd = days + 1;
        const leap = (gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0;
        const months = [31, leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        let gm = 0;
        while (gm < 12 && gd > months[gm]) {
            gd -= months[gm];
            gm++;
        }
        return [gy, gm + 1, gd];
    }
    function isJalaliLeap(jy) {
        const [gy, gm, gd] = jToG(jy, 12, 30);
        const back = gToJ(gy, gm, gd);
        return back[0] === jy && back[1] === 12 && back[2] === 30;
    }
    function jalaliMonthDays(jy, jm) {
        if (jm <= 6) return 31;
        if (jm <= 11) return 30;
        return isJalaliLeap(jy) ? 30 : 29;
    }
    function jalaliFirstWeekday(jy, jm) {
        const [gy, gm, gd] = jToG(jy, jm, 1);
        const jsDay = new Date(gy, gm - 1, gd).getDay(); // 0=Sun..6=Sat
        return (jsDay + 1) % 7; // 0=Sat..6=Fri
    }
    function todayJalali() {
        const d = new Date();
        return gToJ(d.getFullYear(), d.getMonth() + 1, d.getDate());
    }
    function parseValue(val, defaultTime) {
        const clean = toEn(val).trim();
        const [defH, defM] = (defaultTime || '00:00').split(':').map(x => parseInt(x, 10) || 0);
        const m = clean.match(/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})(?:[\sT]+(\d{1,2}):(\d{1,2}))?/);
        if (!m) return null;
        let y = parseInt(m[1], 10), mo = parseInt(m[2], 10), da = parseInt(m[3], 10);
        if (y >= 1900) {
            const j = gToJ(y, mo, da);
            y = j[0]; mo = j[1]; da = j[2];
        }
        if (y < 1200 || y > 1600 || mo < 1 || mo > 12 || da < 1 || da > jalaliMonthDays(y, mo)) return null;
        const h = m[4] !== undefined ? Math.min(23, Math.max(0, parseInt(m[4], 10) || 0)) : defH;
        const min = m[5] !== undefined ? Math.min(59, Math.max(0, parseInt(m[5], 10) || 0)) : defM;
        return { jy: y, jm: mo, jd: da, hh: h, mm: min };
    }

    let pop = null;
    let activeInput = null;
    let viewJy = 1405, viewJm = 9;
    let selState = null;

    function ensurePopup() {
        if (pop) return pop;
        pop = document.createElement('div');
        pop.className = 'sjp-pop';
        pop.hidden = true;
        pop.innerHTML = `
            <div class="sjp-head">
                <button type="button" class="sjp-nav" data-nav="prev" title="ماه قبل">›</button>
                <div class="sjp-ym">
                    <select data-sel="month"></select>
                    <select data-sel="year"></select>
                </div>
                <button type="button" class="sjp-nav" data-nav="next" title="ماه بعد">‹</button>
            </div>
            <div class="sjp-wd">${WEEKDAYS.map(w => `<span>${w}</span>`).join('')}</div>
            <div class="sjp-days"></div>
            <div class="sjp-time">
                <span>ساعت اجرا:</span>
                <div class="sjp-time-sel">
                    <select data-sel="hour"></select>
                    <span>:</span>
                    <select data-sel="minute"></select>
                </div>
            </div>
            <div class="sjp-foot">
                <button type="button" class="sjp-fbtn" data-act="today">امروز</button>
                <button type="button" class="sjp-fbtn" data-act="clear">پاک کردن</button>
                <button type="button" class="sjp-fbtn sjp-fbtn-pri" data-act="close">تأیید</button>
            </div>
        `;
        document.body.appendChild(pop);

        const mSel = pop.querySelector('[data-sel="month"]');
        MONTHS.forEach((name, idx) => {
            const opt = document.createElement('option');
            opt.value = String(idx + 1);
            opt.textContent = name;
            mSel.appendChild(opt);
        });
        const ySel = pop.querySelector('[data-sel="year"]');
        const [ty] = todayJalali();
        for (let y = ty - 2; y <= ty + 10; y++) {
            const opt = document.createElement('option');
            opt.value = String(y);
            opt.textContent = toFa(y);
            ySel.appendChild(opt);
        }
        const hSel = pop.querySelector('[data-sel="hour"]');
        for (let h = 0; h < 24; h++) {
            const opt = document.createElement('option');
            opt.value = String(h);
            opt.textContent = toFa(pad2(h));
            hSel.appendChild(opt);
        }
        const minSel = pop.querySelector('[data-sel="minute"]');
        for (let mn = 0; mn < 60; mn++) {
            const opt = document.createElement('option');
            opt.value = String(mn);
            opt.textContent = toFa(pad2(mn));
            minSel.appendChild(opt);
        }

        mSel.addEventListener('change', () => { viewJm = Number(mSel.value); render(); });
        ySel.addEventListener('change', () => { viewJy = Number(ySel.value); render(); });
        hSel.addEventListener('change', () => {
            if (!selState) {
                const [jy, jm, jd] = todayJalali();
                selState = { jy, jm, jd, hh: Number(hSel.value), mm: Number(minSel.value) };
            } else {
                selState.hh = Number(hSel.value);
            }
            applyToInput();
        });
        minSel.addEventListener('change', () => {
            if (!selState) {
                const [jy, jm, jd] = todayJalali();
                selState = { jy, jm, jd, hh: Number(hSel.value), mm: Number(minSel.value) };
            } else {
                selState.mm = Number(minSel.value);
            }
            applyToInput();
        });

        pop.addEventListener('click', (e) => {
            e.stopPropagation();
            const nav = e.target.closest('[data-nav]');
            if (nav) {
                if (nav.dataset.nav === 'prev') {
                    viewJm--;
                    if (viewJm < 1) { viewJm = 12; viewJy--; }
                } else {
                    viewJm++;
                    if (viewJm > 12) { viewJm = 1; viewJy++; }
                }
                render();
                return;
            }
            const dayBtn = e.target.closest('[data-day]');
            if (dayBtn) {
                const jd = Number(dayBtn.dataset.day);
                const def = activeInput?.dataset.defaultTime || '00:00';
                const [dh, dm] = def.split(':').map(x => parseInt(x, 10) || 0);
                selState = {
                    jy: viewJy,
                    jm: viewJm,
                    jd,
                    hh: selState ? selState.hh : dh,
                    mm: selState ? selState.mm : dm,
                };
                applyToInput();
                render();
                return;
            }
            const act = e.target.closest('[data-act]');
            if (act) {
                if (act.dataset.act === 'today') {
                    const [jy, jm, jd] = todayJalali();
                    const def = activeInput?.dataset.defaultTime || '00:00';
                    const [dh, dm] = def.split(':').map(x => parseInt(x, 10) || 0);
                    viewJy = jy; viewJm = jm;
                    selState = { jy, jm, jd, hh: selState ? selState.hh : dh, mm: selState ? selState.mm : dm };
                    applyToInput();
                    render();
                } else if (act.dataset.act === 'clear') {
                    selState = null;
                    if (activeInput) {
                        activeInput.value = '';
                        activeInput.closest('.sjp-wrap')?.classList.remove('has-val');
                    }
                    closePopup();
                } else if (act.dataset.act === 'close') {
                    closePopup();
                }
            }
        });

        document.addEventListener('click', (e) => {
            if (!pop || pop.hidden) return;
            if (e.target.closest('.sjp-pop') || e.target.closest('.sjp-wrap')) return;
            closePopup();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && pop && !pop.hidden) closePopup();
        });
        window.addEventListener('resize', () => { if (pop && !pop.hidden) positionPopup(); });
        return pop;
    }

    function applyToInput() {
        if (!activeInput || !selState) return;
        const mode = activeInput.dataset.jalaliPicker || 'datetime';
        const dStr = `${selState.jy}/${pad2(selState.jm)}/${pad2(selState.jd)}`;
        activeInput.value = mode === 'date' ? dStr : `${dStr} ${pad2(selState.hh)}:${pad2(selState.mm)}`;
        activeInput.closest('.sjp-wrap')?.classList.toggle('has-val', activeInput.value.trim() !== '');
    }

    function render() {
        if (!pop || !activeInput) return;
        const mode = activeInput.dataset.jalaliPicker || 'datetime';
        const mSel = pop.querySelector('[data-sel="month"]');
        const ySel = pop.querySelector('[data-sel="year"]');
        if (![...ySel.options].some(o => Number(o.value) === viewJy)) {
            const opt = document.createElement('option');
            opt.value = String(viewJy);
            opt.textContent = toFa(viewJy);
            ySel.appendChild(opt);
        }
        mSel.value = String(viewJm);
        ySel.value = String(viewJy);

        const timeBox = pop.querySelector('.sjp-time');
        timeBox.style.display = mode === 'date' ? 'none' : 'flex';
        const def = activeInput.dataset.defaultTime || '00:00';
        const [dh, dm] = def.split(':').map(x => parseInt(x, 10) || 0);
        pop.querySelector('[data-sel="hour"]').value = String(selState ? selState.hh : dh);
        pop.querySelector('[data-sel="minute"]').value = String(selState ? selState.mm : dm);

        const daysEl = pop.querySelector('.sjp-days');
        daysEl.innerHTML = '';
        const firstWd = jalaliFirstWeekday(viewJy, viewJm);
        const totalDays = jalaliMonthDays(viewJy, viewJm);
        const [ty, tm, td] = todayJalali();

        for (let i = 0; i < firstWd; i++) {
            const sp = document.createElement('span');
            sp.className = 'sjp-day is-empty';
            daysEl.appendChild(sp);
        }
        for (let d = 1; d <= totalDays; d++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sjp-day';
            btn.dataset.day = String(d);
            btn.textContent = toFa(d);
            if (viewJy === ty && viewJm === tm && d === td) btn.classList.add('is-today');
            if (selState && selState.jy === viewJy && selState.jm === viewJm && selState.jd === d) btn.classList.add('is-sel');
            daysEl.appendChild(btn);
        }
    }

    function positionPopup() {
        if (!pop || !activeInput) return;
        const rect = activeInput.getBoundingClientRect();
        const pw = 304;
        const ph = pop.offsetHeight || 340;
        let left = rect.right - pw;
        if (left < 8) left = rect.left;
        if (left + pw > window.innerWidth - 8) left = window.innerWidth - pw - 8;
        let top = rect.bottom + 6;
        if (top + ph > window.innerHeight - 8 && rect.top - ph - 6 > 8) {
            top = rect.top - ph - 6;
        }
        pop.style.left = `${Math.max(8, left)}px`;
        pop.style.top = `${Math.max(8, top)}px`;
    }

    function openPopup(input) {
        ensurePopup();
        activeInput = input;
        const parsed = parseValue(input.value, input.dataset.defaultTime || '00:00');
        if (parsed) {
            selState = parsed;
            viewJy = parsed.jy;
            viewJm = parsed.jm;
        } else {
            selState = null;
            const [ty, tm] = todayJalali();
            viewJy = ty;
            viewJm = tm;
        }
        pop.hidden = false;
        render();
        positionPopup();
    }

    function closePopup() {
        if (pop) pop.hidden = true;
        activeInput = null;
    }

    function attach(input) {
        if (input.dataset.sjpInit) return;
        input.dataset.sjpInit = '1';
        input.classList.add('sjp-input');
        input.setAttribute('autocomplete', 'off');
        const wrap = document.createElement('div');
        wrap.className = 'sjp-wrap' + (input.value.trim() ? ' has-val' : '');
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        const acts = document.createElement('div');
        acts.className = 'sjp-actions-in';
        acts.innerHTML = `
            <button type="button" class="sjp-ico-btn sjp-clear" title="پاک کردن تاریخ">×</button>
            <button type="button" class="sjp-ico-btn" title="انتخاب تاریخ شمسی" aria-label="انتخاب تاریخ شمسی">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </button>
        `;
        wrap.appendChild(acts);

        acts.querySelector('.sjp-clear').addEventListener('click', (e) => {
            e.stopPropagation();
            input.value = '';
            wrap.classList.remove('has-val');
            if (activeInput === input) closePopup();
        });
        acts.querySelectorAll('.sjp-ico-btn')[1].addEventListener('click', (e) => {
            e.stopPropagation();
            openPopup(input);
        });
        input.addEventListener('focus', () => openPopup(input));
        input.addEventListener('click', (e) => { e.stopPropagation(); openPopup(input); });
        input.addEventListener('input', () => {
            wrap.classList.toggle('has-val', input.value.trim() !== '');
            const p = parseValue(input.value, input.dataset.defaultTime || '00:00');
            if (p && activeInput === input) {
                selState = p;
                viewJy = p.jy;
                viewJm = p.jm;
                render();
            }
        });
    }

    function init(root) {
        (root || document).querySelectorAll('[data-jalali-picker]').forEach(attach);
    }

    window.SazehJalaliPicker = { init, gToJ, jToG };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => init(document));
    } else {
        init(document);
    }
})();
</script>
@endonce
