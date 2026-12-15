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
function orderForm(cfg) {
    const MAX = 999;
    const keyOf = (l) => `${l.id}|${l.sugar}|${l.ice}`;
    const clamp = (n) => Math.min(MAX, Math.max(0, parseInt(n) || 0));
    const sel = {}, err = {}, open = {};
    for (const id of cfg.drinkIds || []) { sel[id] = { sugar: '', ice: '' }; err[id] = false; open[id] = false; }

    return {
        prices: cfg.prices || {},
        sel, err, open,
        lines: (cfg.lines || []).map((l) => ({ id: l.id, sugar: l.sugar || '', ice: l.ice || '', qty: clamp(l.qty), key: keyOf(l) })),

        foodLine(id) { return this.lines.find((l) => l.id === id && !l.sugar && !l.ice); },
        foodQty(id) { return this.foodLine(id)?.qty || 0; },
        setFood(id, qty) {
            qty = clamp(qty);
            const line = this.foodLine(id);
            if (line) line.qty = qty;
            else if (qty > 0) this.lines.push({ id, sugar: '', ice: '', qty, key: keyOf({ id, sugar: '', ice: '' }) });
        },
        incFood(id, d) { this.setFood(id, this.foodQty(id) + d); },

        toggleDrink(id) {
            this.open[id] = !this.open[id];
            if (!this.open[id]) this.err[id] = false;
        },
        addDrink(id) {
            const { sugar, ice } = this.sel[id];
            if (!sugar || !ice) { this.err[id] = true; return; }
            this.err[id] = false;
            const line = this.lines.find((l) => l.id === id && l.sugar === sugar && l.ice === ice);
            if (line) line.qty = clamp(line.qty + 1);
            else this.lines.push({ id, sugar, ice, qty: 1, key: keyOf({ id, sugar, ice }) });
            this.open[id] = false;
        },
        drinkLines(id) { return this.lines.filter((l) => l.id === id && l.qty > 0 && (l.sugar || l.ice || cfg.drinkIds.includes(id))); },
        changeLine(line, d) {
            line.qty = clamp(line.qty + d);
            if (line.qty === 0) this.lines.splice(this.lines.indexOf(line), 1);
        },

        activeLines() { return this.lines.filter((l) => l.qty > 0); },
        total() {
            return Math.round(this.activeLines().reduce((t, l) => t + l.qty * (parseFloat(this.prices[l.id]) || 0), 0));
        },
    };
}
</script>
@endonce
