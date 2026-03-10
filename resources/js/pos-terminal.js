document.addEventListener('keydown', (event) => {
    if (event.key === 'F2') {
        event.preventDefault();
        document.getElementById('pos-search')?.focus();
    }
    if (event.key === 'F3') {
        event.preventDefault();
        document.getElementById('pos-barcode')?.focus();
    }
    if (event.key === 'F10') {
        event.preventDefault();
        const checkout = document.getElementById('pos-checkout');
        if (checkout instanceof HTMLButtonElement && !checkout.disabled) {
            checkout.click();
        }
    }
});

document.addEventListener('keydown', (event) => {
    const target = event.target;
    if (!(target instanceof HTMLElement) || target.id !== 'pos-barcode') {
        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        const addScan = document.querySelector('button[wire\\:click=\"addByBarcode\"]');
        if (addScan instanceof HTMLButtonElement && !addScan.disabled) {
            addScan.click();
        }
    }
});

window.addEventListener('pos-focus-barcode', () => {
    const input = document.getElementById('pos-barcode');
    if (input) {
        input.focus();
        input.select?.();
    }
});

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
        window.dispatchEvent(new Event('pos-focus-barcode'));
    }
});

window.addEventListener('pos-focus-paid', () => {
    setTimeout(() => {
        const el = document.getElementById('pos-paid-amount');
        if (el && !el.disabled) {
            el.focus();
            el.select?.();
        }
    }, 50);
});

window.addEventListener('pos-focus-checkout', () => {
    setTimeout(() => {
        document.getElementById('pos-checkout')?.focus();
    }, 50);
});

window.addEventListener('pos-tone', (event) => {
    const type = event?.detail?.type || 'ok';
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) {
        return;
    }

    const ctx = new Ctx();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);

    const map = {
        ok: 880,
        warn: 660,
        error: 280,
    };

    osc.frequency.value = map[type] || 880;
    gain.gain.value = 0.03;
    osc.start();
    setTimeout(() => {
        osc.stop();
        ctx.close();
    }, 90);
});

document.addEventListener('keydown', (event) => {
    const searchInput = document.getElementById('pos-search');
    if (!searchInput) return;

    const isActiveSearch = document.activeElement === searchInput || (document.activeElement && document.activeElement.classList.contains('pos-search-result'));

    if (isActiveSearch && ['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) {
        const results = Array.from(document.querySelectorAll('.pos-search-result'));

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (results.length === 0) return;
            const currentIndex = results.indexOf(document.activeElement);
            if (currentIndex === -1 || currentIndex === results.length - 1) {
                results[0].focus();
            } else {
                results[currentIndex + 1].focus();
            }
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (results.length === 0) return;
            const currentIndex = results.indexOf(document.activeElement);
            if (currentIndex === -1 || currentIndex === 0) {
                searchInput.focus();
            } else {
                results[currentIndex - 1].focus();
            }
        }

        if (event.key === 'Enter' && document.activeElement === searchInput) {
            event.preventDefault();
            if (results.length > 0 && !results[0].disabled) {
                results[0].click();
            }
        }
    }
});
