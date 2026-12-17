// Frontend usage stats (classic vs Gem-Prime's Cut, see /admin/frontends).
// Every 30s, while the tab is visible and in use, tell the server this person is still here.
const BEAT = 30_000;
const IDLE = 120_000;

if (document.querySelector('meta[name="cm-frontend"]')) startAnalytics();

function startAnalytics() {
    let lastInput = Date.now();
    let counted = false;

    function frontend() {
        return document.querySelector('meta[name="cm-frontend"]')?.content;
    }

    function beat(pageView) {
        const mode = frontend();
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!mode || !token || !navigator.sendBeacon) return;
        navigator.sendBeacon('/analytics/heartbeat', new URLSearchParams({ _token: token, frontend: mode, pv: pageView ? '1' : '0' }));
    }

    function active() {
        // An iframe with focus (the Neko room) counts as watching, even with no input here.
        return document.visibilityState === 'visible'
            && (Date.now() - lastInput < IDLE || document.activeElement?.tagName === 'IFRAME');
    }

    for (const type of ['pointerdown', 'pointermove', 'keydown', 'scroll', 'touchstart']) {
        addEventListener(type, () => { lastInput = Date.now(); }, { passive: true, capture: true });
    }

    setInterval(() => {
        if (active()) beat(false);
    }, BEAT);

    // Livewire fires this on the first load and after every wire:navigate.
    document.addEventListener('livewire:navigated', () => {
        counted = true;
        lastInput = Date.now();
        beat(true);
    });

    // Pages without Livewire still count their view.
    addEventListener('load', () => setTimeout(() => {
        if (!counted) {
            counted = true;
            beat(true);
        }
    }, 1500));
}
