<?php

namespace App\Console\Commands;

use App\Support\Studio;
use App\Support\StudioFixtures;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PrepareStudio extends Command
{
    protected $signature = 'studio:prepare';
    protected $description = 'Inicializa somente database/studio.sqlite, sem substituir amostras existentes';

    public function handle(): int
    {
        if (!Studio::active()) {
            $this->error('Use APP_ENV=local e CINEMANSO_STUDIO=true, com configuração e rotas sem cache.');

            return self::FAILURE;
        }

        $file = database_path('studio.sqlite');
        if (!file_exists($file)) {
            $handle = fopen($file, 'xb');
            if (!$handle) {
                return self::FAILURE;
            }
            fclose($handle);
            DB::statement('CREATE TABLE studio_identity (version INTEGER PRIMARY KEY)');
            DB::table('studio_identity')->insert(['version' => 1]);
        }

        if (!Schema::hasTable('studio_identity') || !DB::table('studio_identity')->where('version', 1)->exists()) {
            $this->error('O arquivo já existe e não pertence ao estúdio. Nenhuma alteração aplicada.');

            return self::FAILURE;
        }

        if ($this->call('migrate', ['--database' => 'studio', '--no-interaction' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (!DB::table('users')->exists() && !DB::table('movies')->exists()) {
            StudioFixtures::seed();
            $this->info('Estúdio criado com 3 perfis e 13 filmes.');
        } else {
            $this->info('Estúdio pronto. Dados existentes preservados.');
        }

        return self::SUCCESS;
    }
}
