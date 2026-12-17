/**
 * 截止倒數（Alpine 元件）：x-data="countdown('2026-12-17T12:30:00+08:00', { time: '12:30' })"
 * 「還剩 42 分鐘截止（12:30）」；超過 3 小時顯示「訂餐中・12:30 截止」；剩 30 分鐘內 urgent 為 true。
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
