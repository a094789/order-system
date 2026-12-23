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
