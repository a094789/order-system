{{--
    點餐表單的 Alpine 狀態。使用方式：
    <div x-data="orderForm(@js(['prices' => ..., 'drinkIds' => ..., 'lines' => ...]))">
--}}
@once
<style>
input[type=number].qty-input::-webkit-outer-spin-button,
input[type=number].qty-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
input[type=number].qty-input { -moz-appearance: textfield; }
</style>
<script>
/*
 * 模糊搜尋（純前端）：
 *  - 包含：品名包含關鍵字，越靠前、品名越短分數越高
 *  - 字序：關鍵字的字依序出現在品名中（珍奶 → 珍珠奶茶），字越集中分數越高
 *  - 錯一字：關鍵字 3 個字以上時，容許品名中有一段只差一個字（鐵關音 → 鐵觀音）
 *  - 說明、分類只做「包含」比對，分數最低
 * 多個關鍵字用空白分隔，每個都要符合。
 */
const searchNorm = (s) => (s || '').normalize('NFKC').toLowerCase().replace(/\s+/g, '');
const escapeHtml = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

function withinOneEdit(a, b) {
    if (Math.abs(a.length - b.length) > 1) return false;
    let i = 0, j = 0, edits = 0;
    while (i < a.length && j < b.length) {
        if (a[i] === b[j]) { i++; j++; continue; }
        if (++edits > 1) return false;
        if (a.length > b.length) i++;
        else if (a.length < b.length) j++;
        else { i++; j++; }
    }
    return edits + (a.length - i) + (b.length - j) <= 1;
}

function scoreToken(item, t) {
    const name = item._name;
    const range = (from, len) => Array.from({ length: len }, (_, k) => from + k);

    const at = name.indexOf(t);
    if (at !== -1) return { score: 1000 - at * 5 - (name.length - t.length), idx: range(at, t.length) };

    if (t.length >= 2) {
        let best = null;
        for (let s = 0; s < name.length; s++) {
            if (name[s] !== t[0]) continue;
            const idx = [s];
            for (let p = s + 1, k = 1; p < name.length && k < t.length; p++) if (name[p] === t[k]) { idx.push(p); k++; }
            if (idx.length !== t.length) continue;
            const span = idx[idx.length - 1] - s + 1;
            const score = 700 - (span - t.length) * 15 - s * 3;
            if (!best || score > best.score) best = { score, idx };
        }
        if (best) return best;
    }

    if (t.length >= 3) {
        for (const len of [t.length, t.length - 1, t.length + 1]) {
            for (let s = 0; s + len <= name.length; s++) {
                if (withinOneEdit(name.substr(s, len), t)) return { score: 400 - s * 3, idx: range(s, len) };
            }
        }
    }

    if (item._desc.includes(t) || item._cat.includes(t)) return { score: 200, idx: [] };
    return null;
}

function orderForm(cfg) {
    const MAX = 999;
    const tkey = (ts) => [...(ts || [])].sort((a, b) => a - b).join(',');
    const keyOf = (l) => `${l.id}|${l.sugar}|${l.ice}|${tkey(l.toppings)}`;
    const clamp = (n) => Math.min(MAX, Math.max(0, parseInt(n) || 0));
    const sel = {}, err = {}, open = {};
    for (const id of cfg.drinkIds || []) { sel[id] = { sugar: '', ice: '', ...(cfg.drinkDefaults?.[id] || {}), toppings: [] }; err[id] = false; open[id] = false; }

    const searchItems = (cfg.items || []).map((it, order) => ({
        ...it, order, _name: searchNorm(it.name), _desc: searchNorm(it.description), _cat: searchNorm(it.category),
    }));
    const nameById = Object.fromEntries(searchItems.map((it) => [it.id, it.name]));

    return {
        q: '', searching: false, resultCount: 0, matches: {},
        submitting: false, // 送出後鎖住按鈕，避免連點重複下單
        formSeen: false,   // 結帳區是否在畫面上（決定底部合計列要不要出現）
        init() { window.addEventListener('pageshow', () => { this.submitting = false; }); }, // 從上一頁返回時解鎖

        runSearch() {
            const tokens = this.q.trim().split(/\s+/).map(searchNorm).filter(Boolean);
            if (!tokens.length) { this.searching = false; this.matches = {}; this.resultCount = 0; return; }

            const results = [];
            for (const item of searchItems) {
                let score = 0; const idx = new Set(); let ok = true;
                for (const t of tokens) {
                    // 單一字只做「包含」比對，避免整份菜單都符合
                    const r = t.length === 1
                        ? (item._name.includes(t) ? { score: 1000 - item._name.indexOf(t) * 5, idx: [item._name.indexOf(t)] }
                            : (item._desc.includes(t) || item._cat.includes(t)) ? { score: 200, idx: [] } : null)
                        : scoreToken(item, t);
                    if (!r) { ok = false; break; }
                    score += r.score; r.idx.forEach((i) => idx.add(i));
                }
                if (ok) results.push({ id: item.id, score, idx, order: item.order });
            }
            results.sort((a, b) => b.score - a.score || a.order - b.order);

            const matches = {};
            results.forEach((r, rank) => { matches[r.id] = { rank, idx: r.idx }; });
            this.matches = matches; this.resultCount = results.length; this.searching = true;
        },
        clearSearch() { this.q = ''; this.runSearch(); },
        shown(id) { return !this.searching || id in this.matches; },
        rankOf(id) { return this.matches[id]?.rank ?? 0; },
        hl(id) {
            const name = nameById[id] ?? '';
            const m = this.searching && this.matches[id];
            // 正規化不改變字數時才標示（避免全形轉換造成位置偏移）
            if (!m || !m.idx.size || searchNorm(name).length !== name.replace(/\s+/g, '').length) return escapeHtml(name);
            let out = '', n = 0;
            for (const ch of name) {
                if (/\s/.test(ch)) { out += ch; continue; }
                out += m.idx.has(n++) ? `<mark class="bg-transparent text-tint font-semibold">${escapeHtml(ch)}</mark>` : escapeHtml(ch);
            }
            return out;
        },

        prices: cfg.prices || {},
        sel, err, open,
        toppingNames: cfg.toppingNames || {},
        keptPrices: cfg.keptPrices || {},
        lines: (cfg.lines || []).map((l) => ({ id: l.id, sugar: l.sugar || '', ice: l.ice || '', toppings: [...(l.toppings || [])].sort((a, b) => a - b), qty: clamp(l.qty), key: keyOf(l) })),

        foodLine(id) { return this.lines.find((l) => l.id === id && !l.sugar && !l.ice && !l.toppings.length); },
        foodQty(id) { return this.foodLine(id)?.qty || 0; },
        setFood(id, qty) {
            qty = clamp(qty);
            const line = this.foodLine(id);
            if (line) line.qty = qty;
            else if (qty > 0) this.lines.push({ id, sugar: '', ice: '', toppings: [], qty, key: keyOf({ id, sugar: '', ice: '', toppings: [] }) });
        },
        incFood(id, d) { this.setFood(id, this.foodQty(id) + d); },

        toggleDrink(id) {
            this.open[id] = !this.open[id];
            if (!this.open[id]) this.err[id] = false;
        },
        toggleTopping(id, tid) {
            const ts = this.sel[id].toppings;
            const at = ts.indexOf(tid);
            at === -1 ? ts.push(tid) : ts.splice(at, 1);
        },
        hasTopping(id, tid) { return this.sel[id].toppings.includes(tid); },
        addDrink(id) {
            const { sugar, ice } = this.sel[id];
            const toppings = [...this.sel[id].toppings].sort((a, b) => a - b);
            if (!sugar || !ice) { this.err[id] = true; return; }
            this.err[id] = false;
            const key = keyOf({ id, sugar, ice, toppings });
            const line = this.lines.find((l) => l.key === key);
            if (line) line.qty = clamp(line.qty + 1);
            else this.lines.push({ id, sugar, ice, toppings, qty: 1, key });
            this.sel[id].toppings = [];
            this.open[id] = false;
        },
        itemName(id) { return nameById[id] ?? ''; },
        count() { return this.activeLines().reduce((n, l) => n + l.qty, 0); },
        lineLabel(line) {
            const names = line.toppings.map((t) => this.toppingNames[t]).filter(Boolean);
            return [line.sugar || '未選甜度', line.ice || '未選冰塊', names.length ? '加' + names.join('、') : null].filter(Boolean).join('／');
        },
        linePrice(line) {
            // 修改訂單：原本就點、內容沒變的行沿用下單時的單價
            if (this.keptPrices[line.key] !== undefined) return parseFloat(this.keptPrices[line.key]);
            return (parseFloat(this.prices[line.id]) || 0) + line.toppings.reduce((t, id) => t + (parseFloat(this.prices[id]) || 0), 0);
        },
        drinkLines(id) { return this.lines.filter((l) => l.id === id && l.qty > 0); },
        changeLine(line, d) {
            line.qty = clamp(line.qty + d);
            if (line.qty === 0) this.lines.splice(this.lines.indexOf(line), 1);
        },

        // 「你的訂單」裡直接修改：數量用 changeLine()，甜度冰塊加料用 setOption()/toggleLineTopping()
        editingKey: null,
        drinkOptions: cfg.drinkOptions || {},
        canEditOptions(line) {
            const o = this.drinkOptions[line.id];
            return !!o && (o.sugar.length > 0 || o.ice.length > 0 || Object.keys(this.toppingNames).length > 0);
        },
        removeLine(line) { this.changeLine(line, -line.qty); },
        setOption(line, field, value) { this.reviseLine(line, { [field]: value }); },
        toggleLineTopping(line, tid) {
            const on = line.toppings.includes(tid);
            this.reviseLine(line, { toppings: on ? line.toppings.filter((t) => t !== tid) : [...line.toppings, tid].sort((a, b) => a - b) });
        },
        reviseLine(line, change) {
            const key = keyOf({ ...line, ...change });
            const same = this.lines.find((l) => l !== line && l.key === key);
            this.editingKey = key;
            if (same) { // 改完和另一行一樣：合併成一行
                same.qty = clamp(same.qty + line.qty);
                this.lines.splice(this.lines.indexOf(line), 1);
            } else Object.assign(line, change, { key });
        },

        activeLines() { return this.lines.filter((l) => l.qty > 0); },
        total() {
            return Math.round(this.activeLines().reduce((t, l) => t + l.qty * this.linePrice(l), 0));
        },
    };
}
</script>
@endonce
