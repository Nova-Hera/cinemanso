<?php

// Independent of PHPUnit. Run php tests/StudioSmoke.php [on|off|production] in a clean checkout.
use App\Http\Middleware\ProtectStudio;
use App\Support\Studio;
use App\Support\StudioFixtures;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$mode = $argv[1] ?? 'on';
if (!in_array($mode, ['on', 'off', 'production'], true)) {
    throw new InvalidArgumentException('Escolha on, off ou production.');
}

foreach ([
    'APP_ENV' => $mode === 'production' ? 'production' : 'local',
    'CINEMANSO_STUDIO' => $mode === 'off' ? 'false' : 'true',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'SESSION_DRIVER' => 'array',
    'BROADCAST_CONNECTION' => 'null',
    'CACHE_STORE' => 'array',
] as $name => $value) {
    $_SERVER[$name] = $_ENV[$name] = $value;
}

function verifyStudio(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$base = dirname(__DIR__);
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
verifyStudio(!$app->configurationIsCached() && !is_file($app->getCachedRoutesPath()), 'Remova caches para testar.');

$dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cinemanso-test-'.bin2hex(random_bytes(8));
mkdir($dir, 0700);
$app->useDatabasePath($dir);
$file = $dir.DIRECTORY_SEPARATOR.'studio.sqlite';

try {
    $app->make(Kernel::class)->bootstrap();
    verifyStudio(Studio::active() === ($mode === 'on'), 'Ativação indevida do estúdio.');
    foreach (['studio.index', 'studio.login', 'studio.ready', 'studio.empty', 'studio.reset', 'studio.image', 'studio.spin'] as $route) {
        verifyStudio(Route::has($route) === ($mode === 'on'), "Registro incorreto de {$route}.");
    }

    if ($mode === 'on') {
        verifyStudio(config('database.connections.studio.database') === $file, 'Falhou o isolamento do banco.');
        touch($file);
        verifyStudio(Artisan::call('migrate', [
            '--database' => 'studio', '--path' => [$base.'/database/migrations'], '--realpath' => true,
        ]) === 0, Artisan::output());
        DB::statement('CREATE TABLE studio_identity (version INTEGER PRIMARY KEY)');
        DB::table('studio_identity')->insert(['version' => 1]);
        StudioFixtures::seed();
        $image = Studio::asset('posters/duna.jpg');
        verifyStudio(parse_url($image, PHP_URL_PATH) === '/studio/storage/posters/duna.jpg', 'URL de imagem fora do estúdio.');
        verifyStudio(Route::getRoutes()->match(Request::create($image))->getName() === 'studio.image', 'Rota de upload incorreta.');
        foreach (DB::table('movies')->pluck('slug') as $slug) {
            verifyStudio(StudioFixtures::protectsMovie($slug), 'Amostra sem proteção para '.$slug);
        }
        verifyStudio(!StudioFixtures::protectsMovie('filme-extra'), 'Filme novo protegido por engano.');

        $guard = new ProtectStudio();
        $request = Request::create('http://127.0.0.1/studio');
        $guard->handle($request, fn () => response('ok'));
        verifyStudio(config('session.cookie') === 'cinemanso_studio', 'Sessão compartilhada.');
        verifyStudio(config('filesystems.disks.public.root') === storage_path('app/studio/public'), 'Uploads compartilhados.');
        verifyStudio(config('services.neko.url') === '' && config('services.tmdb.key') === '', 'Integração real ativa.');

        $request->headers->set('X-Forwarded-For', '127.0.0.1');
        try {
            $guard->handle($request, fn () => response('ok'));
            throw new RuntimeException('Proxy aceito no estúdio.');
        } catch (HttpException $exception) {
            verifyStudio($exception->getStatusCode() === 404, 'Resposta inesperada para proxy.');
        }

        auth()->onceUsingId(1);
        $addMovie = fn (string $slug) => DB::table('movies')->insertGetId([
            'title' => $slug, 'slug' => $slug, 'status' => 'watchlist', 'added_by' => 1, 'poster' => '',
        ]);
        $extra = $addMovie('filme-extra');
        $eligible = fn () => DB::table('movies')->where('status', 'watchlist')
            ->whereNotIn('id', Studio::excludedMovieIds())->count();
        foreach ([false, true, false] as $empty) {
            StudioFixtures::resetWheel($empty);
            Studio::syncGuests();
            verifyStudio($eligible() === ($empty ? 0 : 9), 'Lista incorreta.');
            verifyStudio(DB::table('movies')->where('id', $extra)->value('status') === 'watchlist', 'Filme extra alterado.');
            $wheel = new \App\Livewire\Wheel();
            $wheel->mount();
            verifyStudio(count($wheel->segments) === ($empty ? 0 : 9), 'O disco divergiu da fila da amostra.');
            if (!$empty) {
                $wheel->clickCenter();
                $id = $wheel->drawId;
                verifyStudio($id !== null && count($wheel->segments) === 9, 'Sorteio sem disco completo.');
                $angle = collect($wheel->segments)->firstWhere('movie_id', $wheel->result['id'])['centerAngle'];
                verifyStudio(abs($angle - $wheel->targetAngle) < 0.001, 'Ponteiro incorreto.');
                $wheel->prepareNext($id);
                verifyStudio($wheel->drawId === null && count($wheel->segments) === 8, 'Rodada seguinte incorreta.');
                StudioFixtures::resetWheel();
                Studio::syncGuests();
            }
            $addMovie('novo-filme-'.DB::table('movies')->count());
            verifyStudio($eligible() === ($empty ? 1 : 10), 'Filme novo ignorado.');
            verifyStudio(DB::table('wheel_votes')->where('ready', true)->count() === ($empty ? 0 : 2), 'Presença incorreta.');
            verifyStudio(DB::table('reviews')->count() === 7, 'Avaliações alteradas.');
        }
    } else {
        verifyStudio(Studio::excludedMovieIds() === [], 'Filtro do estúdio ativo fora da prévia.');
        verifyStudio(config('database.default') === 'sqlite', 'Conexão padrão incorreta.');
        verifyStudio(Studio::asset('posters/duna.jpg') === asset('storage/posters/duna.jpg'), 'Upload fora da URL normal.');
        verifyStudio(!StudioFixtures::protectsMovie('duna'), 'Proteção indevida na versão normal.');
        verifyStudio(Artisan::call('studio:prepare') !== 0 && !file_exists($file), 'Preparação permitida fora do estúdio.');
    }

    echo "OK studio {$mode}".PHP_EOL;
} finally {
    if (file_exists($file)) {
        DB::disconnect('studio');
        unlink($file);
    }
    rmdir($dir);
}
