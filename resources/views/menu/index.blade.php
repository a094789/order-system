<x-app-layout title="訂餐">
    @php($weekDays = ['日', '一', '二', '三', '四', '五', '六'])
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6">
        <header class="px-1 mb-4">
            <p class="text-[13px] font-medium text-ink-2 num">{{ today()->month }}月{{ today()->day }}日 星期{{ $weekDays[today()->dayOfWeek] }}</p>
            <h1 class="text-[34px] leading-tight font-bold tracking-tight text-ink">訂餐</h1>
        </header>

        <div x-data="{ ...menuFilter(), hasMore: {{ $hasMore ? 'true' : 'false' }}, lastDate: '{{ $lastDate }}' }">
            {{-- 篩選：狀態可複選；日期範圍收在按鈕裡 --}}
            <div class="mb-5 space-y-3">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="篩選排程">
                    @foreach(['orderable' => '訂餐中', 'preview' => '預告', 'passed' => '已截止'] as $key => $label)
                        <button type="button" @click="toggleStatus('{{ $key }}')" :aria-pressed="filters.{{ $key }}.toString()"
                                :class="filters.{{ $key }} ? 'bg-ink text-cell' : 'bg-fill text-ink'"
                                class="h-8 px-3.5 rounded-full text-[15px] font-medium transition-colors">{{ $label }}</button>
                    @endforeach
                    <button type="button" @click="dateOpen = !dateOpen" :aria-expanded="dateOpen.toString()"
                            :class="(dateFrom || dateTo) ? 'text-tint' : 'text-ink-2'"
                            class="ml-auto h-8 px-2 inline-flex items-center gap-1 text-[15px] font-medium">
                        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span x-text="(dateFrom || dateTo) ? ((dateFrom || '…').slice(5).replace('-', '/') + '–' + (dateTo || '…').slice(5).replace('-', '/')) : '日期'"></span>
                    </button>
                </div>
                <div x-show="dateOpen" x-cloak x-transition.opacity class="bg-cell rounded-[14px] px-4 py-3 grid grid-cols-[auto_1fr] sm:grid-cols-[auto_1fr_auto_1fr_auto] items-center gap-x-3 gap-y-2 text-[15px]">
                    <label for="date-from" class="text-ink-2">從</label>
                    <input id="date-from" type="date" x-model="dateFrom" class="min-w-0 w-full border-0 rounded-[10px] bg-fill text-ink px-3 py-1.5 text-[15px] focus:ring-2 focus:ring-tint">
                    <label for="date-to" class="text-ink-2">到</label>
                    <input id="date-to" type="date" x-model="dateTo" class="min-w-0 w-full border-0 rounded-[10px] bg-fill text-ink px-3 py-1.5 text-[15px] focus:ring-2 focus:ring-tint">
                    <button type="button" x-show="dateFrom || dateTo" @click="dateFrom = ''; dateTo = ''" class="col-span-2 sm:col-span-1 justify-self-end text-tint">清除</button>
                </div>
            </div>

            <div x-show="!anyVisible() && !past.loading" x-cloak class="text-ink-2 text-center text-[15px] py-16">
                <template x-if="!filters.passed && {{ $schedules->isEmpty() ? 'true' : 'false' }}">
                    <p>目前沒有訂餐中或預告的排程。<button type="button" @click="toggleStatus('passed')" class="block mx-auto mt-2 text-tint font-medium">查看已截止的排程</button></p>
                </template>
                <template x-if="filters.passed || {{ $schedules->isEmpty() ? 'false' : 'true' }}">
                    <p>沒有符合篩選條件的排程。</p>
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
                            class="text-[15px] text-tint font-medium">載入更早的排程</button>
                </div>
                <p x-show="past.error" class="text-[15px] text-stop text-center">已截止的排程載入失敗，請重新整理再試一次。</p>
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
        dateOpen: false,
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
        showCard(statusKey, dateStr) {
            if (!this.filters[statusKey]) return false;
            if (this.dateFrom && dateStr < this.dateFrom) return false;
            if (this.dateTo && dateStr > this.dateTo) return false;
            return true;
        },
        showDate(dateStr, statuses) {
            if (this.dateFrom && dateStr < this.dateFrom) return false;
            if (this.dateTo && dateStr > this.dateTo) return false;
            return statuses.some(s => this.filters[s]);
        },
        anyVisible() {
            void this.hasMore; void this.domVersion;
            const groups = Array.from(document.querySelectorAll('[data-date-group]'));
            if (!groups.length) return false;
            return groups.some(g => {
                const dateStr = g.dataset.date;
                const statuses = JSON.parse(g.dataset.statuses || '[]');
                return this.showDate(dateStr, statuses);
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