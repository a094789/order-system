import flatpickr from 'flatpickr';
import { MandarinTraditional } from 'flatpickr/dist/esm/l10n/zh-tw.js';

/**
 * 截止倒數（Alpine 元件）：x-data="countdown('2026-12-17T12:30:00+08:00', { time: '2026/12/17 12:30' })"
 * 「還剩 42 分鐘截止（2026/12/17 12:30）」；超過 3 小時顯示「訂餐中・2026/12/17 12:30 截止」；剩 30 分鐘內 urgent 為 true。
 * time 由伺服器給（餐廳所在時區），不受瀏覽器時區影響。每 15 秒更新一次。
 * 傳入 reload: true 時，到了截止時間會重新整理頁面。
 */
window.countdown = function (iso, { time = '', reload = false } = {}) {
    const end = new Date(iso).getTime();
    const at = time ? `（${time}）` : '';

    return {
        text: '',
        urgent: false,
        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 15000);
        },
        destroy() {
            clearInterval(this.timer);
        },
        tick() {
            const mins = Math.ceil((end - Date.now()) / 60000);
            if (mins <= 0) {
                clearInterval(this.timer);
                this.text = '已截止';
                this.urgent = true;
                if (reload) setTimeout(() => location.reload(), 1500);
                return;
            }
            this.urgent = mins <= 30;
            this.text = mins > 180
                ? `訂餐中・${time} 截止`
                : mins >= 60
                    ? `還剩 ${Math.floor(mins / 60)} 小時 ${mins % 60} 分鐘截止${at}`
                    : `還剩 ${mins} 分鐘截止${at}`;
        },
    };
};

/**
 * 統一下拉選單（Alpine 元件），搭配 <x-ui.select>。
 * 以隱藏的原生 <select> 為準：選了之後寫回它並觸發 change，所以 x-model、onchange、表單送出都不用改。
 * 屬性名稱都加底線，避免蓋掉外層 x-data 的同名變數（例如 x-model="type"）。
 */
window.uiSelect = function ({ prompt = false, searchable = null } = {}) {
    return {
        _open: false, _q: '', _opts: [], _val: '', _hi: 0, _pos: '', _search: false,
        init() {
            const s = this.$refs.native;
            this._read();
            this.$nextTick(() => this._read()); // x-model 會在子元素初始化時才寫入值
            s.addEventListener('change', () => this._read());
            // x-model 從程式改值時不會觸發 change，跟著它的運算式更新顯示
            const model = [...s.attributes].find((a) => a.name.startsWith('x-model'));
            if (model) this.$watch(model.value, () => this.$nextTick(() => this._read()));
            new MutationObserver(() => this._read()).observe(s, { childList: true, subtree: true, characterData: true });
            this._reposition = () => this._open && this._place();
        },
        _read() {
            const s = this.$refs.native;
            this._opts = [...s.options].map((o) => ({ v: o.value, t: o.text.trim(), d: o.disabled }));
            this._val = s.value;
        },
        _isPrompt() { return prompt && this._val === ''; },
        _label() { return (this._opts.find((o) => o.v === this._val) || this._opts[0] || { t: '' }).t; },
        _list() {
            const q = this._q.trim().toLowerCase();
            return this._opts.filter((o) => !(prompt && o.v === '') && (!q || o.t.toLowerCase().includes(q)));
        },
        _place() {
            const r = this.$refs.btn.getBoundingClientRect();
            const width = Math.max(r.width, 160);
            const left = Math.min(r.left, window.innerWidth - width - 8);
            const below = window.innerHeight - r.bottom, above = r.top;
            const up = below < 300 && above > below;
            this._pos = `left:${Math.max(8, left)}px;width:${width}px;` + (up ? `bottom:${window.innerHeight - r.top + 6}px;` : `top:${r.bottom + 6}px;`);
        },
        _toggle() { this._open ? this._close() : this._openAt(0); },
        _openAt() {
            this._read();
            this._q = '';
            this._search = searchable ?? this._list().length > 8;
            this._hi = Math.max(0, this._list().findIndex((o) => o.v === this._val));
            this._place();
            this._open = true;
            window.addEventListener('scroll', this._reposition, true);
            window.addEventListener('resize', this._reposition);
            this.$nextTick(() => {
                if (this._search) this.$refs.q.focus(); else this.$refs.list.focus();
                this.$refs.list.querySelectorAll('li')[this._hi]?.scrollIntoView({ block: 'nearest' });
            });
        },
        _close(focus = false) {
            if (!this._open) return;
            this._open = false;
            window.removeEventListener('scroll', this._reposition, true);
            window.removeEventListener('resize', this._reposition);
            if (focus) this.$refs.btn.focus();
        },
        _move(d) {
            const n = this._list().length;
            if (!n) return;
            this._hi = (this._hi + d + n) % n;
            this.$refs.list.querySelectorAll('li')[this._hi]?.scrollIntoView({ block: 'nearest' });
        },
        _pickHi() { const o = this._list()[this._hi]; if (o && !o.d) this._pick(o.v); },
        _pick(v) {
            const s = this.$refs.native;
            s.value = v;
            this._val = v;
            s.dispatchEvent(new Event('input', { bubbles: true }));
            s.dispatchEvent(new Event('change', { bubbles: true }));
            this._close(true);
        },
    };
};

/**
 * 日期篩選（Alpine 元件），搭配 <x-ui.date-range>。選好後觸發 range 事件，detail 為 { from, to }（Y-m-d）。
 */
window.dateRange = function ({ from = '', to = '', single = false, max = null, placeholder = '' } = {}) {
    let fp = null; // 不放進 Alpine 狀態，避免 flatpickr 被包成 Proxy
    const months = Array.from({ length: 12 }, (_, i) => `${i + 1}月`);
    const show = (d) => { const [y, m, day] = d.split('-').map(Number); return `${y}/${m}/${day}`; };

    return {
        from, to: single ? from : to, isOpen: false,
        init() {
            const btn = this.$refs.btn;
            fp = flatpickr(this.$refs.anchor, {
                mode: single ? 'single' : 'range',
                locale: { ...MandarinTraditional, firstDayOfWeek: 0, months: { shorthand: months, longhand: months } },
                dateFormat: 'Y-m-d',
                defaultDate: [this.from, single ? '' : this.to].filter(Boolean),
                maxDate: max,
                showMonths: !single && window.matchMedia('(min-width: 768px)').matches ? 2 : 1,
                monthSelectorType: 'static',
                disableMobile: true,
                clickOpens: false,
                closeOnSelect: single, // 選範圍時按「完成」才關，選錯可以直接重選
                positionElement: btn,
                ignoredFocusElements: [btn],
                onReady: (_, __, inst) => this._footer(inst),
                onOpen: (_, __, inst) => {
                    this.isOpen = true;
                    this._hint(inst);
                    // 只能選到今天的篩選：右邊顯示本月，左邊顯示上個月
                    if (max && inst.config.showMonths === 2 && !this.from) { inst.jumpToDate(max); inst.changeMonth(-1); }
                },
                onChange: (dates, _, inst) => {
                    this._hint(inst);
                    if (single || dates.length !== 1) this._apply(dates, inst);
                },
                onClose: (dates, _, inst) => {
                    this.isOpen = false;
                    if (!single && dates.length === 1) { // 只點一天就關掉：當成那一天
                        inst.setDate([dates[0], dates[0]]);
                        this._apply([dates[0], dates[0]], inst);
                    }
                    if (document.activeElement === this.$refs.anchor || inst.calendarContainer.contains(document.activeElement)) btn.focus();
                },
            });
        },
        destroy() { fp?.destroy(); },
        toggle() {
            if (fp.isOpen) return fp.close();
            fp.open();
            // 鍵盤操作：焦點移到選取的日期或今天，用方向鍵移動、Enter 選取、Esc 關閉
            const c = fp.calendarContainer;
            (c.querySelector('.flatpickr-day.selected') || c.querySelector('.flatpickr-day.today') || c.querySelector('.flatpickr-day:not(.flatpickr-disabled)'))?.focus({ preventScroll: true });
        },
        label() {
            if (!this.from) return placeholder;
            return !this.to || this.from === this.to ? show(this.from) : `${show(this.from)} – ${show(this.to)}`;
        },
        _apply(dates, inst) {
            const [a = '', b = a] = dates.map((d) => inst.formatDate(d, 'Y-m-d'));
            if (a === this.from && b === this.to) return;
            this.from = a;
            this.to = b;
            this.$nextTick(() => this.$dispatch('range', { from: a, to: b }));
        },
        _hint(inst) {
            if (!inst._hintEl) return;
            const [a, b] = inst.selectedDates;
            inst._hintEl.textContent = b ? `已選 ${Math.round((b - a) / 864e5) + 1} 天`
                : (a ? '再選結束日期，只看這一天請按完成' : '先選開始日期，再選結束日期');
        },
        _footer(inst) {
            if (single) return;
            const bar = document.createElement('div');
            bar.className = 'ui-cal-foot';
            inst._hintEl = bar.appendChild(document.createElement('span'));
            for (const [text, cls, fn] of [['清除', '', () => { inst.clear(); inst.close(); }], ['完成', 'ui-btn-primary', () => inst.close()]]) {
                const b = bar.appendChild(document.createElement('button'));
                b.type = 'button';
                b.className = `ui-btn ui-btn-sm ${cls}`;
                b.textContent = text;
                b.addEventListener('click', fn);
            }
            inst.calendarContainer.appendChild(bar);
        },
    };
};

/**
 * 選圖片時先檢查（<x-ui.file>）：太大或不是圖片就提醒並清掉，不用等上傳完才知道。伺服器仍會再檢查一次。
 * 用 capture 才會比欄位自己的 onchange（自動送出）先執行。
 */
document.addEventListener('change', (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.maxMb) return;

    const MB = 1024 * 1024;
    const max = Number(input.dataset.maxMb);
    const files = [...input.files];
    const wrong = files.find((f) => !input.accept.split(',').includes(f.type));
    const big = files.find((f) => f.size > max * MB);
    // 正式站的 nginx 一次最多收 10MB，留一點給其他欄位
    const total = [...(input.form?.querySelectorAll('input[type=file]') ?? [input])].flatMap((i) => [...i.files]).reduce((sum, f) => sum + f.size, 0);

    const message = wrong ? `「${wrong.name}」不是可以上傳的圖片，請選 JPG、PNG 或 WebP。`
        : big ? `「${big.name}」超過 ${max}MB，請換一張或先縮小。`
        : total > 9.5 * MB ? '這次選的圖片合計太大（上限約 9MB），請分次上傳。' : '';
    if (!message) return;

    e.stopImmediatePropagation();
    input.value = '';
    alert(message);
}, true);
