// The lamp on the desk is a real switch.
document.addEventListener('click', (event) => {
    const lamp = event.target.closest('[data-lamp-switch]');

    if (lamp) {
        const on = lamp.getAttribute('aria-pressed') !== 'true';
        lamp.setAttribute('aria-pressed', on);
        document.documentElement.dataset.lamp = on ? 'on' : 'off';
    }
});

// The reading light of a lesson. The choice is kept for the next lesson.
document.querySelectorAll('[data-focus-switch]').forEach((button) => {
    const room = document.documentElement.dataset;
    button.setAttribute('aria-pressed', room.focus === 'on');

    button.addEventListener('click', () => {
        room.focus = room.focus === 'on' ? 'off' : 'on';
        button.setAttribute('aria-pressed', room.focus === 'on');

        try {
            localStorage.setItem('focus-light', room.focus);
        } catch {
            // Without storage it works for this page only.
        }
    });
});

// "Good morning" needs the clock of the visitor, not the one of the server.
document.querySelectorAll('[data-greeting]').forEach((element) => {
    element.textContent = {
        morning: 'Good morning',
        day: 'Good afternoon',
        evening: 'Good evening',
        night: 'Good evening',
    }[document.documentElement.dataset.light] ?? element.textContent;
});

// Paper falls once, right after someone completed a course.
const completed = document.querySelector('[data-celebrate]');

if (completed && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const colours = ['#f29c84', '#95c8df', '#abd188', '#c9b8e8', '#efc152'];
    const { left, width, top } = completed.closest('.sheet').getBoundingClientRect();

    for (let i = 0; i < 48; i++) {
        const paper = document.createElement('i');
        paper.setAttribute('aria-hidden', 'true');
        paper.style.cssText = `position:fixed;z-index:20;pointer-events:none;width:9px;height:14px;top:${top}px;left:${left + Math.random() * width}px;background:${colours[i % colours.length]}`;
        document.body.append(paper);

        paper.animate([
            { transform: 'translateY(-20px) rotate(0)', opacity: 1 },
            { opacity: 1, offset: 0.7 },
            { transform: `translate(${Math.random() * 120 - 60}px, ${320 + Math.random() * 260}px) rotate(${Math.random() * 900 - 450}deg)`, opacity: 0 },
        ], { duration: 1500 + Math.random() * 1100, delay: Math.random() * 350, easing: 'cubic-bezier(.2,.6,.5,1)', fill: 'backwards' })
            .finished.then(() => paper.remove());
    }
}
