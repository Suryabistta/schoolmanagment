// Public website motion: hero slider, testimonial carousel, event countdown (Alpine components), plus scroll
// reveal and count-up numbers. Everything is progressive: the server renders the final content, and nothing is
// hidden or reset unless this script runs. prefers-reduced-motion turns autoplay, reveals and counting off.

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function registerSiteComponents(Alpine) {
    // Home hero. Autoplays every `interval` ms; pauses while hovered, focused, the tab is hidden, or the
    // visitor pressed pause. The remaining time is kept across pauses so the progress bar stays in step.
    Alpine.data('heroSlider', (count = 1, interval = 7000) => ({
        index: 0,
        count,
        interval,
        playing: count > 1 && !prefersReducedMotion(),
        hovering: false,
        focused: false,
        hidden: document.hidden,
        timer: null,
        remaining: interval,
        startedAt: null,
        init() {
            if (this.count < 2) return;
            this.onVisibility = () => { this.hidden = document.hidden; this.schedule(); };
            document.addEventListener('visibilitychange', this.onVisibility);
            this.$watch('hovering', () => this.schedule());
            this.$watch('focused', () => this.schedule());
            this.schedule();
        },
        destroy() {
            clearTimeout(this.timer);
            document.removeEventListener('visibilitychange', this.onVisibility);
        },
        get paused() {
            return !this.playing || this.hovering || this.focused || this.hidden;
        },
        schedule() {
            clearTimeout(this.timer);
            if (this.startedAt !== null) {
                this.remaining = Math.max(0, this.remaining - (Date.now() - this.startedAt));
                this.startedAt = null;
            }
            if (this.count < 2 || this.paused) return;
            this.startedAt = Date.now();
            this.timer = setTimeout(() => this.go(this.index + 1), this.remaining);
        },
        go(i) {
            const next = (i + this.count) % this.count;
            if (next === this.index) return;
            this.index = next;
            this.remaining = this.interval;
            this.startedAt = null;
            this.schedule();
        },
        next() { this.go(this.index + 1); },
        prev() { this.go(this.index - 1); },
        toggle() {
            this.playing = !this.playing;
            // Resuming starts the current slide's time (and its progress bar) from the beginning.
            if (this.playing) {
                this.remaining = this.interval;
                this.startedAt = null;
            }
            this.schedule();
        },
        focusOut(event) {
            if (!this.$root.contains(event.relatedTarget)) this.focused = false;
        },
    }));

    // Horizontal scroll-snap carousel (testimonials): swipe, scroll or use the buttons. The buttons only show
    // when the cards overflow, and each moves by one card.
    Alpine.data('carousel', () => ({
        scrollable: false,
        atStart: true,
        atEnd: false,
        init() {
            const track = this.$refs.track;
            this.update = this.update.bind(this);
            track.addEventListener('scroll', this.update, { passive: true });
            this.resizeObserver = new ResizeObserver(this.update);
            this.resizeObserver.observe(track);
            this.update();
        },
        destroy() {
            this.resizeObserver?.disconnect();
        },
        update() {
            const track = this.$refs.track;
            this.scrollable = track.scrollWidth > track.clientWidth + 4;
            this.atStart = track.scrollLeft <= 4;
            this.atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        },
        step(direction) {
            const track = this.$refs.track;
            const card = track.firstElementChild;
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            track.scrollBy({ left: direction * ((card?.offsetWidth ?? track.clientWidth) + gap), behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        },
    }));

    // Live countdown to an ISO-8601 moment. The server renders the starting numbers, so without JS the
    // visitor still sees how long was left when the page loaded.
    Alpine.data('countdown', (target) => ({
        target: new Date(target).getTime(),
        days: 0,
        hours: 0,
        minutes: 0,
        seconds: 0,
        started: false,
        timer: null,
        init() {
            this.tick();
            if (!this.started) this.timer = setInterval(() => this.tick(), 1000);
        },
        destroy() {
            clearInterval(this.timer);
        },
        tick() {
            let left = Math.max(0, Math.floor((this.target - Date.now()) / 1000));
            this.started = left === 0;
            if (this.started) clearInterval(this.timer);
            this.days = Math.floor(left / 86400);
            left %= 86400;
            this.hours = Math.floor(left / 3600);
            left %= 3600;
            this.minutes = Math.floor(left / 60);
            this.seconds = left % 60;
        },
        pad(n) {
            return String(n).padStart(2, '0');
        },
    }));
}

/**
 * Scroll reveal. Only elements that start below the fold are hidden (so nothing visible ever flashes), and
 * each batch that scrolls into view together fades up with a short stagger.
 *   <div data-reveal>                 reveals the element itself
 *   <div data-reveal-group>           reveals each child, staggered
 */
export function registerScrollReveal() {
    if (prefersReducedMotion() || !('IntersectionObserver' in window)) return;

    const items = [
        ...document.querySelectorAll('[data-reveal]'),
        ...[...document.querySelectorAll('[data-reveal-group]')].flatMap((group) => [...group.children]),
    ];
    const fold = window.innerHeight * 0.95;
    const pending = items.filter((el) => el.getBoundingClientRect().top > fold);
    if (!pending.length) return;

    const observer = new IntersectionObserver((entries) => {
        let order = 0;
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            el.style.animationDelay = `${Math.min(order++, 5) * 70}ms`;
            el.classList.remove('reveal-pending');
            el.classList.add('reveal-in');
            el.addEventListener('animationend', () => { el.classList.remove('reveal-in'); el.style.animationDelay = ''; }, { once: true });
            observer.unobserve(el);
        });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });

    pending.forEach((el) => {
        el.classList.add('reveal-pending');
        observer.observe(el);
    });
}

/**
 * Count-up numbers: <span data-count-to="1200">1,200</span>. Counts from zero when scrolled into view and ends
 * on the exact server text, so formatting (commas, lakhs) is kept. Screen readers get the value elsewhere.
 */
export function registerCountUp() {
    const elements = document.querySelectorAll('[data-count-to]');
    if (!elements.length || prefersReducedMotion() || !('IntersectionObserver' in window)) return;

    const finalTexts = new WeakMap();
    const formatterFor = (el) => {
        const finalText = finalTexts.get(el);
        const decimals = (el.dataset.countTo.split('.')[1] ?? '').length;
        return new Intl.NumberFormat(/^\d{1,2}(,\d{2})+,\d{3}/.test(finalText) ? 'en-IN' : 'en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
            useGrouping: finalText.includes(','),
        });
    };

    const run = (el) => {
        const finalText = finalTexts.get(el);
        const target = parseFloat(el.dataset.countTo);
        const format = formatterFor(el);
        const duration = 1400;
        const start = performance.now();
        const frame = (now) => {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            el.textContent = t < 1 ? format.format(target * eased) : finalText;
            if (t < 1) requestAnimationFrame(frame);
        };
        requestAnimationFrame(frame);
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);
            run(entry.target);
        });
    }, { threshold: 0.5 });

    elements.forEach((el) => {
        if (!Number.isFinite(parseFloat(el.dataset.countTo))) return;
        finalTexts.set(el, el.textContent);
        // Off-screen numbers start at zero so they never show the total and then drop to zero.
        if (el.getBoundingClientRect().top > window.innerHeight) el.textContent = formatterFor(el).format(0);
        observer.observe(el);
    });
}
