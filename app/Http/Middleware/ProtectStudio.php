<?php

namespace App\Http\Middleware;

use App\Support\Studio;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

final class ProtectStudio
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('studio.enabled')) {
            return $next($request);
        }

        // Ignore forwarded IPs. There must be no proxy between the browser and the studio.
        abort_unless(in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), ['127.0.0.1', '[::1]', 'localhost'], true)
            && !$request->headers->has('X-Forwarded-For')
            && !$request->headers->has('Forwarded'), 404);
        abort_unless(Studio::active(), 503, 'Desative o cache de configuração e rotas para usar o estúdio.');

        // StartSession must see a different cookie before it resolves any identity.
        config([
            'session.driver' => 'file',
            'session.cookie' => 'cinemanso_studio',
            'session.domain' => null,
            'session.secure' => false,
            'cache.default' => 'file',
            'cache.stores.file.path' => storage_path('framework/cache/studio'),
            'filesystems.default' => 'local',
            'filesystems.disks.public.root' => storage_path('app/studio/public'),
            'filesystems.disks.local.root' => storage_path('app/studio/private'),
            'livewire.temporary_file_upload.disk' => 'local',
            'broadcasting.default' => 'null',
            'mail.default' => 'array',
            'queue.default' => 'sync',
            'services.neko.url' => '',
            'services.neko.password' => '',
            'services.neko.admin_password' => '',
            'services.tmdb.key' => '',
        ]);
        abort_unless(
            is_file(database_path('studio.sqlite'))
            && \Illuminate\Support\Facades\Schema::hasTable('studio_identity'),
            503,
            'Execute php artisan studio:prepare para inicializar uma amostra isolada.'
        );
        Http::preventStrayRequests();

        return $next($request)->setPrivate()->setMaxAge(0);
    }
}
