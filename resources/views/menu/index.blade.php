<x-app-layout title="查看訂餐">
    <div class="max-w-[1160px] mx-auto px-4 lg:px-6 py-4 lg:py-6">
        <div x-data="{ ...menuFilter(), hasMore: {{ $hasMore ? 'true' : 'false' }}, lastDate: '{{ $lastDate }}' }">
            {{-- 篩選：狀態可複選；搜尋餐廳名稱（手機自成一行）；日期範圍收在按鈕裡 --}}
            <div class="mb-5 space-y-3">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="篩選餐廳">
                    @foreach(['orderable' => '訂餐中', 'preview' => '預告', 'passed' => '已截止'] as $key => $label)
                        <button type="button" @click="toggleStatus('{{ $key }}')" :aria-pressed="filters.{{ $key }}.toString()"
                                :class="filters.{{ $key }} && 'is-on'" class="ui-btn ui-btn-sm">{{ $label }}</button>
                    @endforeach
                    <input type="search" x-model="query" @input.debounce.300ms="loadAllForSearch()" placeholder="搜尋餐廳" aria-label="搜尋餐廳"
                           class="ui-input !min-h-8 !py-1 max-sm:order-last sm:!w-56 sm:ml-auto">
                    <x-ui.date-range button="ui-btn ui-btn-sm" placeholder="日期" class="max-sm:ml-auto" x-on:range="dateFrom = $event.detail.from; dateTo = $event.detail.to" />
                </div>
            </div>

            <div x-show="!anyVisible() && !past.loading && !loading" x-cloak class="text-ink-2 text-center text-[14px] py-16">
                <template x-if="!filters.passed && {{ $schedules->isEmpty() ? 'true' : 'false' }}">
                    <p>目前沒有訂餐中或預告的餐廳。<button type="button" @click="toggleStatus('passed')" class="block mx-auto mt-2 text-tint font-medium">查看已截止的訂餐</button></p>
                </template>
                <template x-if="filters.passed || {{ $schedules->isEmpty() ? 'false' : 'true' }}">
                    <p>沒有符合篩選條件的餐廳。</p>
                </template>
            </div>

            {{-- 過去的已截止排程：開啟「已截止」時才向伺服器載入，由新到舊 --}}
            <div x-show="filters.passed" x-cloak>
                <div x-ref="pastContainer"></div>
                <div class="flex justify-center py-2">
                    <svg x-show="past.loading" class="w-5 h-5 animate-spin text-ink-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <button type="button" x-show="past.loaded && past.hasMore && !past.loading" @click="loadPast()"
                            class="text-[14px] text-tint font-medium">載入更早的訂餐</button>
                </div>
                <p x-show="past.error" class="text-[14px] text-stop text-center">已截止的訂餐載入失敗，請重新整理再試一次。</p>
                <div x-show="past.loaded && {{ $schedules->isEmpty() ? 'false' : 'true' }}" class="h-4"></div>
            </div>

            <div x-ref="scheduleContainer">
                @include('menu.partials.schedule-groups')
            </div>

            <div x-ref="sentinel" class="flex justify-center py-3 min-h-px">
                <svg x-show="loading" class="w-5 h-5 animate-spin text-ink-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </div>
        </div>
    </div>
</x-app-layout>

<script>
function menuFilter() {
    return {
        filters: { orderable: true, preview: true, passed: false },
        query: '',
        dateFrom: '',
        dateTo: '',
        hasMore: false,
        lastDate: '',
        loading: false,
        // 過去的已截止排程
        past: { loaded: false, loading: false, hasMore: true, before: '', error: false },
        domVersion: 0,
        init() {
            if (!('IntersectionObserver' in window)) return;
            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting && this.hasMore && !this.loading) {
                    this.loadMore();
                }
            }, { rootMargin: '0px' });
            this.$nextTick(() => observer.observe(this.$refs.sentinel));
            // 選了今天以前的起始日時，把已截止排程載到那一天為止
            this.$watch('dateFrom', () => this.loadPastUntilFrom());
        },
        toggleStatus(s) {
            this.filters[s] = !this.filters[s];
            if (s === 'passed' && this.filters.passed && !this.past.loaded) this.loadPast();
        },
        async loadPast() {
            if (this.past.loading || !this.past.hasMore) return;
            this.past.loading = true;
            this.past.error = false;
            try {
                const res = await fetch('{{ route('menu.past') }}' + (this.past.before ? '?before=' + this.past.before : ''), { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error(res.status);
                const data = await res.json();
                this.$refs.pastContainer.insertAdjacentHTML('beforeend', data.html);
                this.past.hasMore = data.hasMore;
                this.past.before = data.before || '';
                this.past.loaded = true;
                this.domVersion++;
            } catch (e) {
                this.past.error = true;
            } finally {
                this.past.loading = false;
            }
        },
        async loadPastUntilFrom() {
            if (!this.filters.passed || !this.dateFrom) return;
            for (let i = 0; i < 20 && this.past.hasMore && !this.past.error && (!this.past.loaded || this.past.before > this.dateFrom); i++) {
                await this.loadPast();
            }
        },
        matches(name) {
            const q = this.query.trim().toLowerCase();
            return !q || name.toLowerCase().includes(q);
        },
        // 往後的訂餐是捲動才載入，搜尋時要先全部載入才找得到
        async loadAllForSearch() {
            for (let i = 0; i < 20 && this.query.trim() && this.hasMore && !this.loading; i++) await this.loadMore();
        },
        showCard(statusKey, dateStr, name) {
            if (!this.filters[statusKey] || !this.matches(name)) return false;
            if (this.dateFrom && dateStr < this.dateFrom) return false;
            if (this.dateTo && dateStr > this.dateTo) return false;
            return true;
        },
        // cards：這一天的 [狀態, 餐廳名稱]
        showDate(dateStr, cards) {
            if (this.dateFrom && dateStr < this.dateFrom) return false;
            if (this.dateTo && dateStr > this.dateTo) return false;
            return cards.some(([s, name]) => this.filters[s] && this.matches(name));
        },
        anyVisible() {
            void this.hasMore; void this.domVersion;
            const groups = Array.from(document.querySelectorAll('[data-date-group]'));
            if (!groups.length) return false;
            return groups.some(g => {
                const dateStr = g.dataset.date;
                return this.showDate(dateStr, JSON.parse(g.dataset.cards || '[]'));
            });
        },
        async loadMore() {
            if (!this.hasMore || this.loading) return;
            this.loading = true;
            try {
                const res = await fetch('/menu/more?after=' + this.lastDate);
                const data = await res.json();
                const container = this.$refs.scheduleContainer;
                const temp = document.createElement('div');
                temp.innerHTML = data.html;
                while (temp.firstChild) container.appendChild(temp.firstChild);
                this.domVersion++;
                this.hasMore = data.hasMore;
                this.lastDate = data.lastDate;
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>