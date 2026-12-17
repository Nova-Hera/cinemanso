// efeito de natal da roleta: o começo de "jingle bells" (domínio público) com sino e guizo,
// sintetizado com web audio, então não precisa de arquivo de som
let ctx = null;

export function getContext() {
    if (!ctx || ctx.state === 'closed') {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) {
            return null;
        }
        try {
            ctx = new AudioCtx();
        } catch {
            return null;
        }
    }
    return ctx;
}

// parciais inarmônicas dão o timbre de sino
function bell(ac, out, freq, start, length) {
    const partials = [[1, 1], [2.76, 0.4], [5.4, 0.15]];
    for (let i = 0; i < partials.length; ++i) {
        const osc = ac.createOscillator();
        const gain = ac.createGain();
        osc.type = 'sine';
        osc.frequency.value = freq * partials[i][0];
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(partials[i][1], start + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + length);
        osc.connect(gain);
        gain.connect(out);
        osc.start(start);
        osc.stop(start + length + 0.05);
    }
}

// ruído agudo e curto soa como guizo
function shake(ac, out, noise, start) {
    const src = ac.createBufferSource();
    const filter = ac.createBiquadFilter();
    const gain = ac.createGain();
    src.buffer = noise;
    filter.type = 'highpass';
    filter.frequency.value = 6000;
    gain.gain.setValueAtTime(0.25, start);
    gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.12);
    src.connect(filter);
    filter.connect(gain);
    gain.connect(out);
    src.start(start);
    src.stop(start + 0.15);
}

export function playXmasJingle(volume = 0.35) {
    const ac = getContext();
    if (!ac) {
        return;
    }
    if (ac.state === 'suspended') {
        ac.resume().catch(() => {});
    }

    const out = ac.createGain();
    out.gain.value = volume;
    out.connect(ac.destination);
    const stop = () => {
        out.gain.cancelScheduledValues(ac.currentTime);
        out.gain.setTargetAtTime(0, ac.currentTime, .012);
    };

    const noise = ac.createBuffer(1, ac.sampleRate * 0.2, ac.sampleRate);
    const data = noise.getChannelData(0);
    for (let i = 0; i < data.length; ++i) {
        data[i] = Math.random() * 2 - 1;
    }

    const E = 659.25, G = 783.99, C = 523.25, D = 587.33;
    const beat = 0.22;
    // jingle bells, jingle bells, jingle all the way
    const melody = [[E, 1], [E, 1], [E, 2], [E, 1], [E, 1], [E, 2], [E, 1], [G, 1], [C, 1.5], [D, 0.5], [E, 4]];

    let t = ac.currentTime + 0.05;
    for (let i = 0; i < melody.length; ++i) {
        const [freq, beats] = melody[i];
        bell(ac, out, freq, t, Math.max(0.6, beats * beat * 1.5));
        t += beats * beat;
    }

    const end = t;
    for (let s = ac.currentTime + 0.05; s < end; s += beat / 2) {
        shake(ac, out, noise, s);
    }
    return stop;
}

// o navegador só libera som depois de uma interação; destrava no primeiro clique ou tecla
function unlock() {
    if (!document.querySelector('.cw, [data-classic-wheel]')) return;
    const ac = getContext();
    if (ac && ac.state === 'suspended') {
        ac.resume().catch(() => {});
    }
}
document.addEventListener('pointerdown', unlock, { passive: true });
document.addEventListener('keydown', unlock);

window.playXmasJingle = playXmasJingle;
