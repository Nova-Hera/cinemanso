import assert from 'node:assert/strict';
import test from 'node:test';
import { checkMain } from '../scripts/check-main.mjs';

const base = 'a'.repeat(40);
const tip = 'b'.repeat(40);
const config = "<?php\nreturn [\n    'classic_base' => '" + base + "',\n];";
const url = 'https://github.com/Nova-Hera/cinemanso.git';
const view = 'resources/views/home page.blade.php';
const style = 'resources/css/app.css';

function fixture({ remote = base, ancestor = base, object = 'commit', destination = url } = {}) {
    const calls = [];
    function git(command, ...args) {
        calls.push([command, ...args]);
        switch (command) {
            case 'rev-parse': return args.includes('HEAD') ? 'c'.repeat(40) : remote;
            case 'cat-file': return object;
            case 'ls-remote': return args.includes('--get-url') ? destination : remote + '\trefs/heads/main\n';
            case 'fetch': return '';
            case 'merge-base': return ancestor;
            case 'log': return tip + '\0Revisão de telas\n';
            case 'diff': return args.includes(tip) ? [view, style, 'app/Models/Movie.php', ''].join('\0') : view + '\0';
            case 'ls-files': return style + '\0';
            default: throw new Error('Comando inesperado: ' + command);
        }
    }
    return { calls, git };
}

test('consulta apenas a main pública sem atualizar branches, tags ou FETCH_HEAD', () => {
    const { calls, git } = fixture();
    const { code, report } = checkMain(['--check', '--json'], git, config);
    assert.equal(code, 0);
    assert.equal(report.status, 'current');
    assert.deepEqual(calls.filter(([cmd]) => cmd === 'fetch' || cmd === 'ls-remote'), [
        ['ls-remote', '--get-url', url],
        ['fetch', '--quiet', '--no-tags', '--no-write-fetch-head', '--no-recurse-submodules',
            '--no-auto-maintenance', '--refmap=', url, 'refs/heads/main'],
        ['ls-remote', '--refs', url, 'refs/heads/main'],
    ]);
});

test('detecta mudanças na GPC, inclusive arquivos novos, e aponta destinos do Clássico', () => {
    const { calls, git } = fixture();
    const args = ['--offline', '--head', tip];
    const { code, report } = checkMain([...args, '--check'], git, config);
    assert.equal(code, 1);
    assert.equal(report.status, 'updates');
    assert.deepEqual(report.commits, [{ sha: tip, subject: 'Revisão de telas' }]);
    assert.deepEqual(report.collisions, [view, style]);
    assert.deepEqual(report.classic, [view, style]);
    assert.equal(report.files[0].classic, 'resources/views-classic/home page.blade.php');
    assert.equal(report.files[1].classic, 'resources/css/classic.css');
    assert.equal(report.files[2].overlap, false);
    assert.equal(checkMain(args, git, config).code, 0);
    assert.ok(!calls.some(([cmd]) => ['ls-remote', 'fetch'].includes(cmd)));
});

test('avisa quando a main local divergiu da base aprovada', () => {
    const { git } = fixture({ remote: tip, ancestor: 'd'.repeat(40) });
    const result = checkMain(['--offline', '--check'], git, config);
    assert.equal(result.code, 1);
    assert.equal(result.report.status, 'diverged');
});

test('recusa parâmetros ambíguos, SHAs inválidos, outros tipos de objeto e URLs reescritas', () => {
    const { git, calls } = fixture();
    for (const args of [['--head', tip], ['--offline', '--head', '--all'], ['--head'], ['--force']]) {
        assert.equal(checkMain(args, git, config).code, 2);
    }
    assert.equal(checkMain([], git, config.replace(base, 'main')).code, 2);
    assert.deepEqual(calls, []);
    assert.equal(checkMain(['--offline'], fixture({ object: 'tree' }).git, config).code, 2);
    assert.equal(checkMain([], fixture({ remote: 'invalid' }).git, config).code, 2);
    const redirected = fixture({ destination: 'https://example.invalid' });
    assert.equal(checkMain([], redirected.git, config).code, 2);
    assert.ok(!redirected.calls.some(([cmd]) => cmd === 'fetch'));
});

test('grava só relatórios válidos e preserva o último em caso de falha', () => {
    const writes = [];
    const save = report => writes.push(report);
    const result = checkMain(['--report', '--check'], fixture({ remote: tip }).git, config, save);
    assert.equal(result.code, 1);
    assert.equal(writes.length, 1);
    assert.equal(writes[0].main, tip);
    assert.ok(Number.isFinite(Date.parse(writes[0].checkedAt)));
    assert.equal(checkMain(['--report'], fixture({ remote: 'erro' }).git, config, save).code, 2);
    assert.equal(writes.length, 1);
    const fail = () => { throw new Error('Falha de escrita'); };
    assert.equal(checkMain(['--report'], fixture().git, config, fail).code, 2);
});

test('base igual à main não basta se a branch local ainda não contém o commit', () => {
    const { git } = fixture({ ancestor: 'd'.repeat(40) });
    const { report, code } = checkMain(['--check'], git, config);
    assert.equal(code, 1);
    assert.equal(report.status, 'behind');
    assert.equal(report.main, report.base);
});
