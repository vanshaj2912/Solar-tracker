// Confirm dialog for any button/form with data-confirm="message"
document.addEventListener("submit", function (ev) {
    var msg = ev.target.getAttribute("data-confirm");
    if (msg && !window.confirm(msg)) { ev.preventDefault(); }
});

// Count-up animation for whole-number dashboard figures (.stat-card .num)
document.addEventListener("DOMContentLoaded", function () {
    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) { return; }
    document.querySelectorAll(".stat-card .num").forEach(function (el) {
        var text = el.textContent.trim();
        if (!/^\d+$/.test(text)) { return; }
        var target = parseInt(text, 10), start = null, duration = 900;
        if (target === 0) { return; }
        function step(ts) {
            if (start === null) { start = ts; }
            var p = Math.min((ts - start) / duration, 1);
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) { requestAnimationFrame(step); } else { el.textContent = String(target); }
        }
        el.textContent = "0";
        requestAnimationFrame(step);
    });
});
