(() => {
    const viewport = document.querySelector('#project-carousel');
    if (!viewport) return;

    const track = viewport.querySelector('.carousel-track');
    const cards = Array.from(track.querySelectorAll('.project-card'));
    const previous = document.querySelector('.carousel-prev');
    const next = document.querySelector('.carousel-next');
    const current = document.querySelector('.carousel-current b');
    if (!cards.length) return;

    let activeIndex = Math.min(2, cards.length - 1);
    let scrollFrame = 0;
    let dragStart = null;
    let didDrag = false;
    const pad = (value) => String(value).padStart(2, '0');

    function updateCardStyles() {
        cards.forEach((card, index) => {
            const active = index === activeIndex;
            let distance = index - activeIndex;
            if (distance > cards.length / 2) distance -= cards.length;
            if (distance < -cards.length / 2) distance += cards.length;
            card.classList.toggle('is-active', active);
            card.setAttribute('aria-current', active ? 'true' : 'false');
            card.style.setProperty('--slide-angle', `${distance * -4}deg`);
        });
        if (current) current.textContent = pad(activeIndex + 1);
    }

    function centerOn(index, smooth = true) {
        activeIndex = (index + cards.length) % cards.length;
        updateCardStyles();
        const card = cards[activeIndex];
        const target = card.offsetLeft + card.offsetWidth / 2 - viewport.clientWidth / 2;
        viewport.scrollTo({ left: target, behavior: smooth ? 'smooth' : 'auto' });
    }

    function addEndSpace() {
        const firstCardWidth = cards[0].offsetWidth;
        const sideSpace = Math.max(16, (viewport.clientWidth - firstCardWidth) / 2);
        track.style.paddingLeft = `${sideSpace}px`;
        track.style.paddingRight = `${sideSpace}px`;
    }

    function syncActiveCard() {
        const viewportCenter = viewport.getBoundingClientRect().left + viewport.clientWidth / 2;
        let nearestIndex = activeIndex;
        let nearestDistance = Infinity;
        cards.forEach((card, index) => {
            const rect = card.getBoundingClientRect();
            const distance = Math.abs((rect.left + rect.width / 2) - viewportCenter);
            if (distance < nearestDistance) {
                nearestDistance = distance;
                nearestIndex = index;
            }
        });
        if (nearestIndex !== activeIndex) {
            activeIndex = nearestIndex;
            updateCardStyles();
        }
    }

    function moveBy(amount) {
        centerOn(activeIndex + amount);
    }

    previous?.addEventListener('click', () => moveBy(-1));
    next?.addEventListener('click', () => moveBy(1));
    cards.forEach((card, index) => {
        card.addEventListener('click', (event) => {
            if (didDrag) {
                event.preventDefault();
                didDrag = false;
                return;
            }
            if (!event.target.closest('a') && index !== activeIndex) centerOn(index);
        });
    });

    viewport.addEventListener('scroll', () => {
        if (scrollFrame) cancelAnimationFrame(scrollFrame);
        scrollFrame = requestAnimationFrame(syncActiveCard);
    }, { passive: true });
    viewport.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            moveBy(-1);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            moveBy(1);
        }
    });

    viewport.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'mouse' || event.button !== 0 || event.target.closest('a, button')) return;
        dragStart = { x: event.clientX, scrollLeft: viewport.scrollLeft };
        didDrag = false;
        viewport.setPointerCapture(event.pointerId);
        viewport.classList.add('is-dragging');
    });
    viewport.addEventListener('pointermove', (event) => {
        if (!dragStart) return;
        const distance = event.clientX - dragStart.x;
        if (Math.abs(distance) > 4) didDrag = true;
        if (didDrag) viewport.scrollLeft = dragStart.scrollLeft - distance;
    });
    function endDrag() {
        dragStart = null;
        viewport.classList.remove('is-dragging');
        if (didDrag) window.setTimeout(() => { didDrag = false; }, 0);
    }
    viewport.addEventListener('pointerup', endDrag);
    viewport.addEventListener('pointercancel', endDrag);

    function resizeAndKeepFocus() {
        addEndSpace();
        centerOn(activeIndex, false);
    }
    window.addEventListener('resize', resizeAndKeepFocus);
    addEndSpace();
    requestAnimationFrame(() => centerOn(activeIndex, false));
})();
