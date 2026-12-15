{{-- 把 orderForm 的明細行轉成表單欄位：lines[i][menu_item_id|quantity|sugar|ice] --}}
<template x-for="(line, i) in activeLines()" :key="line.key">
    <div>
        <input type="hidden" :name="`lines[${i}][menu_item_id]`" :value="line.id">
        <input type="hidden" :name="`lines[${i}][quantity]`" :value="line.qty">
        <input type="hidden" :name="`lines[${i}][sugar]`" :value="line.sugar">
        <input type="hidden" :name="`lines[${i}][ice]`" :value="line.ice">
    </div>
</template>
