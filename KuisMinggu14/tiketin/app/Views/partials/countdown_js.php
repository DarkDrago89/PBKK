<script>
// Hitung mundur batas pembayaran: <span class="countdown" data-deadline="ms-epoch">
(() => {
    const els = document.querySelectorAll('.countdown[data-deadline]');
    if (!els.length) return;
    const tick = () => els.forEach(el => {
        const left = Math.max(0, Math.floor((+el.dataset.deadline - Date.now()) / 1000));
        el.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
        if (left === 0 && !el.dataset.done) { el.dataset.done = 1; el.classList.add('text-danger'); if (el.dataset.reload) setTimeout(() => location.reload(), 1500); }
    });
    tick(); setInterval(tick, 1000);
})();
</script>
