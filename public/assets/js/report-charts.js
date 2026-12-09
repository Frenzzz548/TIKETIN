(() => {
    const date = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', timeZone: 'UTC' });
    const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    document.querySelectorAll('canvas[data-trend]').forEach((canvas) => {
        const series = JSON.parse(canvas.dataset.trend);
        const points = [];
        const end = Date.parse(series.to + 'T00:00:00Z');
        for (let time = Date.parse(series.from + 'T00:00:00Z'); time <= end; time += 86400000) {
            const value = series.points[new Date(time).toISOString().slice(0, 10)];
            points.push({ time, value: Number(value ?? 0) });
        }

        const ctx = canvas.getContext('2d');
        if (!ctx || !points.length) return;
        canvas.hidden = false;
        const draw = () => {
            const width = canvas.clientWidth;
            if (width < 100) return;
            const height = 155;
            const scale = window.devicePixelRatio || 1;
            canvas.width = width * scale;
            canvas.height = height * scale;
            ctx.scale(scale, scale);
            const left = 63;
            const right = width - 19;
            const floor = height - 26;
            const peak = Math.max(1, ...points.map((point) => point.value));
            const x = (i) => points.length === 1 ? (left + right) / 2 : left + i * (right - left) / (points.length - 1);
            const y = (value) => floor - value * (floor - 13) / peak;

            ctx.font = '11px Inter, sans-serif';
            ctx.strokeStyle = '#e2e8f0';
            ctx.fillStyle = '#475569';
            ctx.textAlign = 'right';
            [0, peak / 2, peak].forEach((level) => {
                ctx.beginPath();
                ctx.moveTo(left, y(level));
                ctx.lineTo(right, y(level));
                ctx.stroke();
                ctx.fillText((series.money ? 'Rp ' : '') + compact.format(level), left - 7, y(level) + 4);
            });
            ctx.textAlign = 'left';
            ctx.fillText(date.format(points[0].time), left, height - 5);
            if (points.length > 1) {
                ctx.textAlign = 'right';
                ctx.fillText(date.format(points[points.length - 1].time), right, height - 5);
            }
            ctx.strokeStyle = '#2563eb';
            ctx.lineWidth = 2;
            ctx.beginPath();
            points.forEach((point, index) => {
                if (index === 0) ctx.moveTo(x(index), y(point.value));
                else ctx.lineTo(x(index), y(point.value));
            });
            ctx.stroke();
            if (points.length === 1) {
                ctx.fillStyle = '#2563eb';
                ctx.beginPath();
                ctx.arc(x(0), y(points[0].value), 4, 0, Math.PI * 2);
                ctx.fill();
            }
            canvas.dataset.rendered = 'true';
        };
        canvas.addEventListener('pointermove', (event) => {
            const width = canvas.clientWidth;
            const index = Math.min(points.length - 1, Math.max(0, Math.round((event.offsetX - 63) * (points.length - 1) / (width - 82))));
            const item = points[index];
            canvas.title = date.format(item.time) + ' · ' + (series.money ? 'Rp ' : '') + number.format(item.value);
        });
        new ResizeObserver(draw).observe(canvas);
        draw();
    });
})();
