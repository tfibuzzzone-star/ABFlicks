(() => {
    if (window.innerWidth < 1024) return;
    const scores = new WeakMap();
    window.tfbzSpatialScores = scores;
    const remember = (card, rating) => {
        const score = Number(rating?.dataset.criticValue);
        if (card && score > 0 && score <= 5) {
            scores.set(card, { score, label: rating.getAttribute('aria-label') });
        }
    };
    const observer = new MutationObserver(records => {
        for (const record of records) {
            if (!record.target.matches?.('#dh-picks .dh-pick')) continue;
            for (const node of record.removedNodes) {
                if (node.matches?.('[data-critic-value]')) remember(record.target, node);
            }
        }
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });
    window.addEventListener('load', () => {
        document.querySelectorAll('#dh-picks .dh-pick').forEach(card => {
            remember(card, card.querySelector('[data-critic-value]'));
        });
        observer.disconnect();
    }, { once: true });
})();
