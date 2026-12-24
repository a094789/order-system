import { Calendar, months as monthsExtension } from 'vanilla-calendar-pro';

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
 * 日期欄位與日期篩選（Alpine 元件），搭配 <x-ui.date-range>；月曆用 Vanilla Calendar Pro。
 * 選好後觸發 range 事件，detail 為 { from, to }（Y-m-d）。min、max 可以在外層用 x-effect 隨時改。
 */
window.dateRange = function ({ from = '', to = '', single = false, min = null, max = null, placeholder = '' } = {}) {
    let cal = null; // 不放進 Alpine 狀態，避免被包成 Proxy
    let picked = []; // 月曆上點到的日期，只點開始日時還不算選好
    const names = (list, unit = '') => list.map((n) => `${n}${unit}`);
    const months = names([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], '月');
    const week = ['日', '一', '二', '三', '四', '五', '六'];
    const pad = (n) => String(n).padStart(2, '0');
    const today = () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; };
    const monthEnd = (d) => { const [y, m] = d.split('-').map(Number); return `${y}-${pad(m)}-${new Date(y, m, 0).getDate()}`; };
    const show = (d) => { const [y, m, day] = d.split('-').map(Number); return `${y}/${m}/${day}`; };

    return {
        from, to: single ? from : to, min, max, isOpen: false, hint: '', pos: '',
        init() { this._reposition = () => this.isOpen && this._place(); },
        destroy() { this._teardown(); },
        toggle() { this.isOpen ? this.close(true) : this.open(); },
        open() {
            const two = !single && window.matchMedia('(min-width: 768px)').matches;
            picked = [...new Set([this.from, single ? '' : this.to].filter(Boolean))];

            // 打開時顯示的月份：已選的日期，否則今天（超出可選範圍就用最近的）
            let at = this.from || today();
            if (this.min && at < this.min) at = this.min;
            if (this.max && at > this.max) at = this.max;
            let [year, month] = at.split('-').map(Number);
            // 只能選到今天的篩選：右邊顯示本月，左邊顯示上個月
            if (two && this.max && at.slice(0, 7) === this.max.slice(0, 7) && --month === 0) { month = 12; year--; }

            this.isOpen = true;
            this._hint();
            this.$nextTick(() => {
                cal = new Calendar(this.$refs.cal, {
                    type: two ? 'multiple' : 'default',
                    ...(two && { extensions: [monthsExtension], displayMonthsCount: 2, monthsToSwitch: 1 }),
                    locale: { months: { long: months, short: months }, weekdays: { long: names(week.map((d) => `星期${d}`)), short: week } },
                    firstWeekday: 0,
                    selectedWeekends: [],
                    selectedTheme: 'light', // 顏色由 app.css 決定，深淺色共用
                    selectionDatesMode: single ? 'single' : 'multiple-ranged',
                    selectionMonthsMode: true, // 點標題的年份、月份可以直接選
                    selectionYearsMode: true,
                    enableDateToggle: false,
                    enableMonthChangeOnDayClick: false,
                    displayDatesOutside: false,
                    displayDisabledDates: true,
                    ...(this.min && { displayDateMin: this.min, dateMin: `${this.min.slice(0, 7)}-01` }), // dateMin／dateMax：不能翻到沒有日期可選的月份
                    ...(this.max && { displayDateMax: this.max, dateMax: monthEnd(this.max) }),
                    selectedDates: picked.length === 2 ? [`${picked[0]}:${picked[1]}`] : picked,
                    selectedMonth: month - 1,
                    selectedYear: year,
                    labels: {
                        application: '月曆', navigation: '切換月份', month: '選擇月份', months: '月份', year: '選擇年份', years: '年份', dates: '日期',
                        arrowNext: { month: '下個月', year: '後面的年份' }, arrowPrev: { month: '上個月', year: '前面的年份' },
                    },
                    onClickDate: (self) => this._pick([...self.context.selectedDates]),
                });
                cal.init();
                // 上次只選一天：補成起訖同一天，套件才會當成已選完，下一次點擊重新開始
                if (!single && picked.length === 1) {
                    cal.context.selectedDates.push(picked[0]);
                    picked.push(picked[0]);
                    this._hint();
                }
                this._place();
                window.addEventListener('scroll', this._reposition, true);
                window.addEventListener('resize', this._reposition);
                // 鍵盤操作：焦點移到選取的日期或今天，用方向鍵移動、Enter 選取、Esc 關閉
                const el = this.$refs.cal;
                (el.querySelector('[data-vc-date-selected] button') || el.querySelector('[data-vc-date-today]:not([data-vc-date-disabled]) button')
                    || el.querySelector('[data-vc-date]:not([data-vc-date-disabled]) button'))?.focus({ preventScroll: true });
            });
        },
        close(focus = false) {
            if (!this.isOpen) return;
            this.isOpen = false;
            this._teardown();
            if (!single && picked.length === 1) this._apply(picked[0], picked[0]); // 只點一天就關掉：當成那一天
            if (focus) this.$refs.btn.focus({ preventScroll: true });
        },
        clear() {
            picked = [];
            this._apply('', '');
            this.close(true);
        },
        label() {
            if (!this.from) return placeholder;
            return single || !this.to || this.from === this.to ? show(this.from) : `${show(this.from)} – ${show(this.to)}`;
        },
        _pick(dates) {
            picked = dates.length > 1 ? [dates[0], dates[dates.length - 1]] : dates;
            this._hint();
            if (single && picked.length) {
                this._apply(picked[0], picked[0]);
                this.close(true);
            } else if (picked.length === 2) {
                this._apply(...picked); // 按「完成」才關，選錯可以直接重選
            }
        },
        _apply(a, b) {
            if (a === this.from && (single || b === this.to)) return;
            this.from = a;
            this.to = b;
            // 不能用 $dispatch：從月曆視窗裡的按鈕（清除、完成）呼叫時，事件會從頁面最外層送出，傳不到使用這個元件的頁面
            const { btn } = this.$refs;
            this.$nextTick(() => btn.dispatchEvent(new CustomEvent('range', { bubbles: true, detail: { from: a, to: b } })));
        },
        _hint() {
            const [a, b] = picked;
            this.hint = single ? '' : b ? `已選 ${Math.round((new Date(b) - new Date(a)) / 864e5) + 1} 天`
                : (a ? '再選結束日期，只看這一天請按完成' : '先選開始日期，再選結束日期');
        },
        _place() {
            const r = this.$refs.btn.getBoundingClientRect();
            const { offsetWidth: w, offsetHeight: h } = this.$refs.pop;
            const left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8));
            const below = window.innerHeight - r.bottom - 14;
            // 下面放不下就放上面；上下都不夠就貼著畫面底部，確保整個月曆看得到
            const top = below >= h ? r.bottom + 6 : (r.top - 14 >= h ? r.top - h - 6 : Math.max(8, window.innerHeight - h - 8));
            this.pos = `left:${left}px;top:${top}px;`;
        },
        _teardown() {
            window.removeEventListener('scroll', this._reposition, true);
            window.removeEventListener('resize', this._reposition);
            cal?.destroy();
            cal = null;
        },
    };
};

/**
 * 即時篩選（<x-ui.filter live="#清單, #其他區塊">）：打字或改選項後，向伺服器取同一頁並只換掉指定的區塊。
 * 網址同步更新，重新整理時條件還在；不在篩選欄位裡的參數（每頁筆數、排序）保留，頁碼回到第一頁。
 */
window.liveFilter = function (targets, active) {
    let controller = null;
    let last = null;

    return {
        active,
        async refresh(event) {
            if (event?.isComposing) return; // 注音還沒選好字，選好後 compositionend 會再觸發
            const form = this.$root.querySelector('form');
            const url = new URL(window.location.href);
            const fields = [...new FormData(form)].map(([k, v]) => [k, v.trim()]);
            fields.forEach(([k]) => url.searchParams.delete(k));
            url.searchParams.delete('page');
            fields.forEach(([k, v]) => v && url.searchParams.set(k, v));
            if (url.href === last) return;
            last = url.href;

            controller?.abort(); // 只留最後一次的結果
            controller = new AbortController();
            try {
                const res = await fetch(url, { signal: controller.signal });
                const page = res.ok && !res.redirected && new DOMParser().parseFromString(await res.text(), 'text/html');
                const blocks = page ? targets.split(',').map((t) => [document.querySelector(t), page.querySelector(t)]) : [];
                if (!blocks.length || blocks.some(([a, b]) => !a || !b)) { window.location.href = url; return; } // 登入過期等情況，交給瀏覽器處理
                blocks.forEach(([a, b]) => a.replaceWith(document.importNode(b, true)));
                window.history.replaceState(window.history.state, '', url);
                this.active = fields.some(([, v]) => v && v !== 'all');
            } catch (e) {
                if (e.name === 'AbortError') return;
                last = null; // 網路斷線：下次輸入再試
            }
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
