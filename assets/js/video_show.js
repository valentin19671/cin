document.addEventListener("DOMContentLoaded", () => {

    // ============================================================
    // ===============  КРУГОВОЙ РЕЙТИНГ  =========================
    // ============================================================

    document.querySelectorAll('.rating-circle, .sm-rating-circle').forEach(circle => {
        const rating = parseFloat(circle.dataset.rating || 0);

        // базовый радиус круга
        const radius = 22;
        const C = 2 * Math.PI * radius;

        const bar = circle.querySelector('.progress');
        if (!bar) return;

        bar.style.strokeDasharray = C;
        bar.style.strokeDashoffset = (C - (C * (rating / 10))).toString();

        // === уменьшенный вариант (.sm-rating-circle) ===
        if (circle.classList.contains('sm-rating-circle')) {
            circle.style.transform = "scale(0.66)";
            circle.style.transformOrigin = "top left";
        }
    });



    // ============================================================
    // ===============  КНОПКА ПОДЕЛИТЬСЯ  =========================
    // ============================================================

    const shareBtn = document.querySelector('.share-btn');
    const shareMenu = document.querySelector('.share-menu');

    if (shareBtn && shareMenu) {
        shareBtn.addEventListener('click', () => {
            shareMenu.classList.toggle('open');
        });

        document.addEventListener('click', e => {
            if (!shareBtn.contains(e.target) && !shareMenu.contains(e.target)) {
                shareMenu.classList.remove('open');
            }
        });
    }

});
