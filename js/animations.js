const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('revealed');
            revealObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.15, rootMargin: '0px 0px -50px 0px' });

document.querySelectorAll('.reveal, .reveal-stagger').forEach(el => revealObserver.observe(el));

function animateCounter(el) {
    const target = parseInt(el.dataset.target, 10) || 0;
    const duration = 1800;
    const startTime = performance.now();
    function frame(now) {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const value = Math.floor(eased * target);
        el.textContent = value.toLocaleString('ru-RU');
        if (progress < 1) requestAnimationFrame(frame);
        else el.textContent = target.toLocaleString('ru-RU');
    }
    requestAnimationFrame(frame);
}

const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            animateCounter(entry.target);
            counterObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.5 });

document.querySelectorAll('.stat-number[data-target]').forEach(el => counterObserver.observe(el));

const heroImg = document.querySelector('.hero-visual img');
if (heroImg && window.matchMedia('(min-width: 1024px)').matches) {
    let ticking = false;
    window.addEventListener('scroll', () => {
        if (!ticking) {
            requestAnimationFrame(() => {
                const scrollY = window.scrollY;
                if (scrollY < 800) {
                    heroImg.style.transform = `translateY(${scrollY * 0.08}px) scale(1.02)`;
                }
                ticking = false;
            });
            ticking = true;
        }
    });
}

document.body.style.opacity = '0';
requestAnimationFrame(() => {
    document.body.style.transition = 'opacity 0.4s ease';
    document.body.style.opacity = '1';
});