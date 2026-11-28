function initTestimonialCarousel(root) {
    const track = root.querySelector('[data-testimonial-track]');
    const slides = Array.from(root.querySelectorAll('.ce-testimonial-slide'));
    const prev = root.querySelector('[data-testimonial-prev]');
    const next = root.querySelector('[data-testimonial-next]');
    const dotsWrap = root.querySelector('[data-testimonial-dots]');

    if (!track || slides.length === 0) {
        return;
    }

    const dots = slides.map((_, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'ce-testimonial-dot';
        button.setAttribute('aria-label', `Go to testimonial ${index + 1}`);
        button.addEventListener('click', () => scrollToIndex(index));
        dotsWrap?.appendChild(button);

        return button;
    });

    function currentIndex() {
        const left = track.scrollLeft;
        let closest = 0;
        let closestDistance = Number.POSITIVE_INFINITY;

        slides.forEach((slide, index) => {
            const distance = Math.abs(slide.offsetLeft - left);
            if (distance < closestDistance) {
                closest = index;
                closestDistance = distance;
            }
        });

        return closest;
    }

    function scrollToIndex(index) {
        const slide = slides[index];
        if (!slide) {
            return;
        }

        track.scrollTo({ left: slide.offsetLeft, behavior: 'smooth' });
        updateDots(index);
    }

    function updateDots(index = currentIndex()) {
        dots.forEach((dot, i) => {
            if (i === index) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
    }

    prev?.addEventListener('click', () => {
        const index = currentIndex();
        scrollToIndex(index <= 0 ? slides.length - 1 : index - 1);
    });

    next?.addEventListener('click', () => {
        const index = currentIndex();
        scrollToIndex(index >= slides.length - 1 ? 0 : index + 1);
    });

    track.addEventListener('scroll', () => updateDots(), { passive: true });
    updateDots(0);
}

document.querySelectorAll('[data-testimonial-carousel]').forEach(initTestimonialCarousel);
