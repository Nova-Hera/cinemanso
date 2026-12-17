// One score drives both the pointer and the stereo sound. Times are in
// milliseconds until mixing. Samples are made locally, once per instrument.
const rate = 24000;
const kits = new Map();

export function spinProgress(t) {
    // Both Bézier segments have linear time control points, just like the SVG animation.
    const u = Math.max(0, (t - .1) / .9);
    return t <= .1 ? 12.5 * t * t : 1 - (1 - u) ** 2 * (.875 - .5 * u);
}

export function cueTime(theme, duration) {
    if (theme === 'emperor') return duration; // The chain locks as the disc stops.
    if (duration < 1000) return 100;
    return Math.max(0, duration - (theme === 'adaptation' ? 770 : 2000));
}

function timeAt(fraction, duration) {
    if (!fraction) return 0;
    let low = 0, high = 1;
    for (let i = 0; i < 18; i++) {
        const mid = (low + high) / 2;
        if (spinProgress(mid) < fraction) low = mid;
        else high = mid;
    }
    return high * duration;
}

export function spinScore(start, distance, segments, duration) {
    let edge = 0;
    const angles = [];
    for (const {centerAngle} of segments) {
        const first = ((-start - edge) % 360 + 360) % 360;
        for (let d = first; d < distance - 1e-6; d += 360) angles.push(d);
        edge = 2 * centerAngle - edge;
    }
    // Share the pointer's mechanical limit even at high frame rates.
    const hits = [];
    for (const d of angles.sort((a, b) => a - b)) {
        const ms = timeAt(d / distance, duration);
        if (!hits.length || ms - hits.at(-1) > 62) hits.push(ms);
    }
    // A slower phrase marks each revolution even with very few films.
    const turns = [];
    for (let d = 0; d < distance; d += 360) turns.push(timeAt(d / distance, duration));
    // Imperador has a fixed ring of pins, independent of the weighted film sectors.
    // The pointer starts halfway between pins at zero rotation (see .ci-pins).
    const pitch = 360 / 24;
    const first = ((pitch / 2 - start) % pitch + pitch) % pitch;
    const pins = [];
    for (let d = first < 1e-6 ? pitch : first; d < distance - 1e-6; d += pitch) {
        pins.push(timeAt(d / distance, duration));
    }
    return {duration, hits, turns, distance, pins};
}

// Damped partials with an optional pitch bend at the attack. A short layer
// of filtered noise provides the friction of film, wood, or a shaken bell.
function instrument(length, partials, noise = 0, brightness = .5) {
    const samples = new Float32Array(Math.ceil(length * rate));
    for (const [hz, level, decay, bend = 0, onset = 0, attack = .001] of partials) {
        let phase = 0, pitch = bend, amp = level;
        const fall = Math.exp(-1 / (rate * decay));
        const slide = Math.exp(-1 / (rate * .023));
        const start = Math.round(onset * rate);
        for (let j = start; j < samples.length; j++) {
            phase += 2 * Math.PI * (hz + pitch) / rate;
            samples[j] += Math.sin(phase) * amp * Math.min(1, (j - start) / (attack * rate));
            amp *= fall;
            pitch *= slide;
        }
    }
    let seed = 4711, smooth = 0;
    for (let i = 0; i < samples.length; i++) {
        seed = (Math.imul(1664525, seed) + 1013904223) >>> 0;
        const white = seed / 2147483648 - 1;
        smooth += .32 * (white - smooth);
        samples[i] += noise * (smooth + brightness * (white - 2 * smooth));
        samples[i] *= Math.min(1, (samples.length - i) / 240);
        noise *= .997;
    }
    return samples;
}

export function instruments(theme) {
    if (kits.has(theme)) return kits.get(theme);
    let click, accent, steps, echo, air, impact;
    if (theme === 'adaptation') {
        // A hollow wooden strike over a low drum and paired bronze resonances.
        click = instrument(.18, [[265,.081,.033,64],[546,.044,.022,55],[2038,.022,.034],
            [1776,.013,.04,0,.008],[866,.014,.053]], .055, .33);
        air = instrument(2, [[73.42,.025,.96,0,0,.25],[110,.013,1.3,0,0,.47],[445,.006,.8,6,0,.33]]);
        accent = instrument(1.3, [[98,.092,.165,80],[147,.046,.36,4],[293,.033,.44,0,.014,.05],
            [298,.029,.37,0,.014,.06],[711,.023,.28],[1145,.016,.17],[1630,.016,.12]], .045, .15);
        steps = [0,0,7,0,5,0,7,3,0,7,5,3,0];
        echo = .105;
    } else if (theme === 'emperor') {
        // The pawl lands first. A metal link answers with two off-pitch resonances.
        click = instrument(.155, [[482,.048,.012,95],[1264,.032,.018,34],[2887,.019,.024],
            [4247,.009,.014],[827,.034,.021,26,.012],[2093,.018,.032,0,.014]], .091, .69);
        // Heavy latch, followed by the body of the wheel ringing out in A.
        impact = instrument(1.36, [[58,.18,.122,81],[110,.084,.22,18,0,.003],
            [220,.048,.37,0,.006,.014],[329.63,.04,.33,0,.008,.015],
            [432,.078,.044,42],[805,.047,.052],[1217,.04,.071,0,.005],
            [1953,.024,.086],[3277,.016,.046,0,.008],[4452,.014,.036]], .16, .53);
    } else if (theme === 'christmas') {
        // Twin sleigh bells with a softer felt celesta on the turn.
        click = instrument(.145, [[2580,.019,.023],[3530,.013,.027],[4485,.012,.023],
            [3120,.012,.022,0,.022],[4930,.009,.025,0,.022]], .077, .98);
        air = instrument(1.9, [[523.25,.012,.93,0,0,.33],[784,.01,1,0,.03,.35],
            [1048,.008,.78,0,.17,.24],[1318.5,.007,.63,0,.36,.2]]);
        accent = instrument(.85, [[523.25,.099,.26],[1046.5,.048,.13],[1376,.018,.07],
            [2101,.012,.11],[3140,.01,.14,0,.008]], .014);
        steps = [0,7,12,9,7,4,2,4,7,9,7,2,0];
        echo = .124;
    } else if (theme === 'orbit') {
        // Radio chirps climbing into an open fifth, reflected across the stereo field.
        click = instrument(.14, [[988,.036,.038,-133],[1975,.012,.032,-401,.009]], .009);
        air = instrument(2.4, [[164.81,.023,1.5,0,0,.39],[165.4,.012,1.2,0,0,.46],
            [247,.017,1.15,1.7,.15,.41],[494,.008,1.2,-3,.24,.5]]);
        accent = instrument(1.4, [[329.63,.084,.37,-22,0,.043],[330.9,.032,.41,-19,0,.04],
            [494,.034,.4,18,.05,.06],[989,.019,.27,-170,.106,.032]]);
        steps = [0,7,12,14,7,2,0,7,14,12,7,2,0];
        echo = .227;
    } else {
        // A projector pawl, the answering sprocket, then a plucked low string.
        click = instrument(.09, [[658,.061,.007,192],[2740,.052,.005],[237,.054,.009,25,.021],
            [1330,.047,.006,0,.022],[3824,.022,.008,8,.021]], .15, .68);
        air = instrument(1.6, [[98,.014,.85,0,0,.14],[196,.009,.64,0,0,.25]]);
        accent = instrument(.62, [[196,.06,.146,12],[392,.024,.075],[590,.02,.04],
            [808,.056,.017,210,.025],[2280,.035,.01,0,.032]], .133, .47);
        steps = [0,0,7,0,4,7,12,7,4,2,0,-5,0];
        echo = .055;
    }
    if (theme === 'emperor') {
        // Offline fallback only. Keep the metal links for the final lock.
        const pin = instrument(.105, [[442,.057,.015,22],[723,.063,.009,36],
            [905,.054,.012],[4840,.024,.004],[651,.043,.01,0,.007]], .085,.6);
        const kit = { click, impact, pin };
        kits.set(theme, kit);
        return kit;
    }
    // A continuous soft layer fills the gaps as the disc loses speed.
    // Band-limited noise breathes under the resonances, with a flutter on film.
    let seed = 875, low = 0, bass = 0;
    for (let i = 0; i < air.length; i++) {
        seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0;
        low += (theme === 'christmas' ? .38 : .071) * (seed / 2147483648 - 1 - low);
        bass += .014 * (low - bass);
        const flutter = theme === 'cinema' ? .065 + .042 * Math.cos(2 * Math.PI * 24 * i / rate) : .019;
        air[i] = (air[i] + flutter * (low - bass)) * Math.sin(Math.PI * i / air.length);
    }
    const kit = { click, accent, steps, echo, air, impact };
    kits.set(theme, kit);
    return kit;
}

function stereoMixer(context, duration) {
    const buffer = context.createBuffer(2, Math.ceil(rate * duration / 1000), rate);
    const left = buffer.getChannelData(0), right = buffer.getChannelData(1);
    function stamp(sample, ms, speed, gain, pan) {
        const l = gain * (1 - pan), r = gain * (1 + pan);
        let j = Math.round(ms * rate / 1000);
        for (let pos = 0; pos < sample.length - 1 && j < left.length; pos += speed, j++) {
            const i = Math.floor(pos);
            const value = sample[i] + (pos - i) * (sample[i + 1] - sample[i]);
            left[j] += value * l;
            right[j] += value * r;
        }
    }
    return { buffer, left, right, stamp };
}

export function renderEmperorStop(context, bank) {
    if (bank) {
        const out = context.createBuffer(2, bank.stop[0].length, rate);
        bank.stop.forEach((channel, i) => out.getChannelData(i).set(channel));
        return out;
    }
    const { click, impact } = instruments('emperor');
    const { buffer, left, right, stamp } = stereoMixer(context, 1420);
    stamp(impact, 0, 1, .84, 0);
    // The loose links settle outwards, leaving space for the low ring in the centre.
    for (const [i, ms] of [6, 22, 43, 67, 106, 154, 216, 301, 406].entries()) {
        const side = i % 2 ? -1 : 1;
        const pitch = .86 + .23 * Math.sin(i * 2.7) - .022 * i;
        stamp(click, ms, pitch, 1.02 * .81 ** i, side * (.16 + .034 * i));
    }
    stamp(impact, 85, 1.032, .1, -.31);
    stamp(impact, 163, 1.084, .048, .36);
    for (let i = 0; i < 24; i++) {
        left[i] *= i / 24;
        right[i] *= i / 24;
    }
    return buffer;
}

// The fixed tongue flexes once per pin. Render every contact on the audio
// clock, even at speeds where the display cannot draw each rebound.
function imperialSpin(context, {duration, pins}, bank) {
    const { buffer, left, right, stamp } = stereoMixer(context, duration);
    const clicks = bank?.clicks ?? [instruments('emperor').pin];
    pins.forEach((ms, i) => {
        const gap = (pins[i + 1] ?? duration) - (pins[i - 1] ?? 0);
        const speed = Math.min(1, 44 / Math.max(1, gap));
        // The reed hardly returns between fast strikes. Give the last ones
        // more body without moving the sound source away from the pointer.
        const pitch = .86 + .13 * speed + .023 * Math.sin(i * 2.7);
        const gain = (.91 - .29 * speed) * (.95 + .05 * Math.cos(i * 1.73));
        const click = clicks[(i * 5 + Math.floor(i / 7)) % clicks.length];
        stamp(click, ms, pitch, gain, 0);
        stamp(click, ms + 8, pitch * .985, gain * .12, -.63);
        stamp(click, ms + 15, pitch * 1.015, gain * .085, .72);
    });
    // Leave a breath of silence for the original thunder on animation finish.
    const end = left.length - rate * .054;
    for (let i = Math.max(0, end - rate * .07); i < left.length; i++) {
        const fade = Math.max(0, (end - i) / (rate * .07));
        left[i] *= fade;
        right[i] *= fade;
    }
    return buffer;
}

export function renderSpin(context, theme, score, bank) {
    if (theme === 'emperor') return imperialSpin(context, score, bank);
    const {duration, hits, turns} = score;
    const cue = cueTime(theme, duration);
    const {buffer, left, right, stamp} = stereoMixer(context, cue);
    const {click, accent, steps, echo, air} = instruments(theme);
    const stride = air.length * 500 / rate;
    for (let i = 0; i * stride < cue; i++) {
        const ms = i * stride;
        const velocity = Math.min(1, ms / 1500, (cue - ms) / 5000);
        const pitch = theme === 'cinema' ? .74 + velocity * .42 : 1 + .003 * Math.sin(i * 4);
        stamp(air, ms, pitch, .42 + .58 * velocity, i % 2 ? -.48 : .48);
    }
    turns.forEach((ms, i) => {
        if (ms >= cue - 120) return;
        const pitch = 2 ** (steps[i % steps.length] / 12);
        const pan = .19 * Math.sin(i * 1.62);
        const gain = i === 0 ? 1.12 : .8;
        stamp(accent, ms, pitch, gain, pan);
        stamp(accent, ms + echo * 1000, pitch * .998, gain * (theme === 'orbit' ? .39 : .18), -pan);
    });
    hits.forEach((ms, i) => {
        if (ms >= cue - 60) return;
        const gap = (hits[i + 1] ?? cue) - ms;
        const speed = Math.min(1, 75 / Math.max(1, gap));
        const pan = Math.sin(i * 1.8) * (theme === 'orbit' ? .43 : .15);
        const pitch = .79 + .36 * speed + .055 * Math.sin(i * 4);
        const gain = (1.13 - .39 * speed) * (i % 4 ? .83 : 1.08);
        stamp(click, ms, pitch, gain, pan);
        if (theme === 'orbit') stamp(click, ms + 143, pitch * .75, gain * .35, -pan);
        if (theme === 'christmas') stamp(click, ms + 32, pitch * .91, gain * .58, -pan);
        if (theme === 'cinema') stamp(click, ms + 26, pitch * .7, gain * .48, -pan);
    });
    // Clear the last 40 ms for the reveal and avoid cutting any decay abruptly.
    const end = left.length - Math.round(.04 * rate);
    for (let i = Math.max(0, end - rate * .32); i < left.length; i++) {
        const fade = Math.max(0, (end - i) / (rate * .32));
        left[i] *= fade;
        right[i] *= fade;
    }
    return buffer;
}
