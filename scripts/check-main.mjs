import { execFileSync } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { mkdirSync, readFileSync, renameSync, unlinkSync, writeFileSync } from 'node:fs';
import { fileURLToPath, pathToFileURL } from 'node:url';

const root = new URL('../', import.meta.url);
const repository = 'https://github.com/Nova-Hera/cinemanso';
const url = repository + '.git';
const ref = 'refs/heads/main';
const sha = /^[a-f0-9]{40}$/;

function git(...args) {
    try {
        return execFileSync('git', [
            '-c', 'credential.helper=', '-c', 'http.extraHeader=', '-c', 'http.followRedirects=false',
            '-c', 'protocol.allow=never', '-c', 'protocol.https.allow=always', '-c', 'core.fsmonitor=false',
            ...args,
        ], {
            cwd: fileURLToPath(root), windowsHide: true, encoding: 'utf8',
            timeout: 45000, maxBuffer: 16 * 1024 * 1024, stdio: ['ignore', 'pipe', 'pipe'],
            env: {
                ...process.env, GIT_TERMINAL_PROMPT: '0', GCM_INTERACTIVE: 'never',
                GIT_NO_REPLACE_OBJECTS: '1', GIT_NO_LAZY_FETCH: '1', GIT_OPTIONAL_LOCKS: '0',
                GIT_CONFIG_GLOBAL: '/dev/null', GIT_CONFIG_NOSYSTEM: '1',
            },
        });
    } catch {
        const remote = ['fetch', 'ls-remote'].includes(args[0]);
        throw new Error('Falha em git ' + args[0] + '. ' + (remote
            ? 'Verifique o acesso ao GitHub ou use --offline --head SHA.'
            : 'Confira se os commits existem no histórico local completo.'));
    }
}

function getMain(run) {
    if (run('ls-remote', '--get-url', url).trim() !== url) {
        throw new Error('O Git redirecionou a URL do Cinemanso. Consulta interrompida.');
    }
    // Sem destino para a ref e sem FETCH_HEAD. Só os objetos entram no banco local.
    run('fetch', '--quiet', '--no-tags', '--no-write-fetch-head', '--no-recurse-submodules',
        '--no-auto-maintenance', '--refmap=', url, ref);
    const tip = run('ls-remote', '--refs', url, ref).trim();
    const match = /^([a-f0-9]{40})\trefs\/heads\/main$/.exec(tip);
    if (!match) throw new Error('Resposta inválida para a main do Cinemanso.');
    return match[1];
}

function area(path) {
    if (/^resources\/views(?:-classic)?\//.test(path)) return 'Telas';
    if (/^(resources|public)\/|^vite\.config\./.test(path)) return 'Estilos, scripts e mídia';
    if (/^database\//.test(path)) return 'Banco de dados';
    if (/^(routes|app|bootstrap)\//.test(path)) return 'Rotas e lógica';
    if (/^tests\//.test(path)) return 'Testes';
    if (/^(config\/|\.github\/|package|composer)/.test(path)) return 'Configuração e dependências';
    return 'Outros';
}

function classicTarget(path) {
    if (path.startsWith('resources/views-classic/')) return path;
    if (path.startsWith('resources/views/')) return path.replace('resources/views/', 'resources/views-classic/');
    if (path.startsWith('resources/css/')) return 'resources/css/classic.css';
    if (/^(resources\/js\/|public\/|app\/View\/|vite\.config\.)/.test(path)) return 'Revisar nas duas interfaces';
    return null;
}

function inspect(args, run, config) {
    const offline = args.includes('--offline');
    const options = [...args];
    const index = options.indexOf('--head');
    let tip;
    if (index !== -1) {
        tip = options.splice(index, 2)[1];
        if (!offline || !sha.test(tip)) throw new Error('Use --offline --head com o SHA completo de um commit local.');
    }
    if (options.some(arg => !['--offline', '--check', '--json', '--report'].includes(arg))) {
        throw new Error('Uso: node scripts/check-main.mjs [--json] [--report] [--check] [--offline [--head SHA]]');
    }

    const source = config ?? readFileSync(new URL('config/cinemanso.php', root), 'utf8');
    const base = source.match(/^\s*['"]classic_base['"]\s*=>\s*['"]([0-9a-f]{40})['"]\s*,?\s*$/m)?.[1];
    if (!base) throw new Error('Ajuste classic_base em config/cinemanso.php para o SHA completo aprovado.');
    const local = run('rev-parse', '--verify', 'HEAD').trim();
    const main = offline ? (tip ?? run('rev-parse', '--verify', 'refs/remotes/origin/main').trim()) : getMain(run);
    for (const id of new Set([base, local, main])) {
        if (!sha.test(id) || run('cat-file', '-t', id).trim() !== 'commit') {
            throw new Error('A comparação exige SHAs completos de commits verificados.');
        }
    }

    const report = {
        status: 'current', checkedAt: new Date().toISOString(), offline, base, main, local,
        compareUrl: repository + '/compare/' + base + '...' + main,
        commits: [], files: [], collisions: [], classic: [],
    };
    if (main === base) {
        if (local !== base && run('merge-base', base, local).trim() !== base) report.status = 'behind';
        return report;
    }

    report.status = run('merge-base', base, main).trim() === base ? 'updates' : 'diverged';
    const log = run('log', '--no-show-signature', '--format=%H%x00%s', base + '..' + main, '--');
    report.commits = log.split('\n').filter(Boolean).map(line => {
        const [id, subject] = line.split('\0');
        if (!sha.test(id) || subject === undefined) throw new Error('Histórico de commits inválido.');
        return { sha: id, subject };
    });

    const diff = (...right) => run('diff', '--no-ext-diff', '--no-renames', '--name-only', '-z',
        base, ...right, '--').split('\0').filter(Boolean);
    // A comparação com a árvore de trabalho inclui alterações da GPC ainda sem commit.
    const localPaths = new Set([...diff(), ...run('ls-files', '--others', '--exclude-standard', '-z').split('\0')]);
    report.files = diff(main).map(path => {
        const target = classicTarget(path);
        const overlap = localPaths.has(path);
        if (overlap) report.collisions.push(path);
        if (target) report.classic.push(path);
        return { path, area: area(path), overlap, classic: target };
    });
    return report;
}

function saveReport(report) {
    const directory = new URL('storage/app/studio/', root);
    const temporary = new URL('main-report-' + randomUUID() + '.tmp', directory);
    mkdirSync(directory, { recursive: true });
    writeFileSync(temporary, JSON.stringify(report, null, 2) + '\n', { flag: 'wx', mode: 0o600 });
    try {
        renameSync(temporary, new URL('main-report.json', directory));
    } catch (error) {
        unlinkSync(temporary);
        throw error;
    }
}

export function checkMain(args, run = git, config, save = saveReport) {
    try {
        const report = inspect(args, run, config);
        if (args.includes('--report')) save(report);
        return { report, code: args.includes('--check') && report.status !== 'current' ? 1 : 0 };
    } catch (error) {
        return { report: { status: 'error', message: error.message }, code: 2 };
    }
}

function describe(report) {
    if (report.status === 'error') return report.message;
    const lines = [
        report.offline ? 'Comparação local, sem consulta ao GitHub' : 'Cinemanso · Nova-Hera/cinemanso',
        'Base aprovada  ' + report.base, 'Main  ' + report.main, 'HEAD local  ' + report.local,
    ];
    if (report.status === 'current') return lines.concat('A referência coincide com a base aprovada.').join('\n');
    if (report.status === 'behind') return lines.concat('O histórico local não contém a referência aprovada. Confira a branch antes de integrar.').join('\n');
    if (report.status === 'diverged') lines.push('Histórico divergente. Confira a ancestralidade antes de integrar.');
    lines.push(report.compareUrl, '', report.commits.length + ' commit(s) além da base');
    for (const commit of report.commits) lines.push('  ' + commit.sha.slice(0, 12) + '  ' + JSON.stringify(commit.subject));
    for (const [area, files] of Object.entries(Object.groupBy(report.files, file => file.area))) {
        lines.push('', area);
        for (const file of files) {
            lines.push('  ' + JSON.stringify(file.path) + (file.overlap ? '  [também mudou na GPC]' : '')
                + (file.classic ? '  → ' + JSON.stringify(file.classic) : ''));
        }
    }
    lines.push('', report.collisions.length + ' arquivo(s) em comum. Revise as alterações antes de integrar.',
        'Confira as cópias específicas de resources/views-classic. Mantenha compartilhadas as telas idênticas.',
        'Teste os dois modos antes de atualizar classic_base em config/cinemanso.php.');
    return lines.join('\n');
}

if (process.argv[1] && pathToFileURL(process.argv[1]).href === import.meta.url) {
    const args = process.argv.slice(2);
    const { report, code } = checkMain(args);
    if (args.includes('--json')) console.log(JSON.stringify(report, null, 2));
    else if (code === 2) console.error(describe(report));
    else console.log(describe(report));
    process.exitCode = code;
}
