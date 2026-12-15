<?php

namespace App\Support;

use App\Models\Movie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;

final class StudioFixtures
{
    private const WATCHLIST = [
        ['interestelar', 'Interestelar', 'Christopher Nolan', '2014-11-06', ['Ficção Científica', 'Drama'], 'Uma expedição atravessa um buraco de minhoca. Na Terra, uma filha mede em anos o tempo que o pai passa longe.'],
        ['matrix', 'Matrix', 'Lana e Lilly Wachowski', '1999-03-31', ['Ficção Científica', 'Ação'], 'Um programador encontra falhas na realidade e precisa decidir se quer conhecer o mundo por trás delas.'],
        ['duna', 'Duna', 'Denis Villeneuve', '2021-10-21', ['Ficção Científica', 'Aventura'], 'Uma família chega a um planeta desértico onde o poder depende de um recurso raro e a sobrevivência depende de ouvir os habitantes.'],
        ['parasita', 'Parasita', 'Bong Joon-ho', '2019-05-30', ['Drama', 'Suspense / Thriller'], 'Os Kim conseguem trabalho na mesma mansão sem revelar o parentesco. A casa também esconde um segredo.'],
        ['a-origem', 'A Origem', 'Christopher Nolan', '2010-07-16', ['Ação', 'Ficção Científica'], 'Para voltar para casa, um especialista em roubar segredos precisa plantar uma ideia dentro de um sonho.'],
        ['coraline', 'Coraline', 'Henry Selick', '2009-02-06', ['Animação', 'Fantasia'], 'Atrás de uma porta minúscula, uma menina encontra uma versão de sua família que parece perfeita demais.'],
        ['whiplash', 'Whiplash', 'Damien Chazelle', '2014-10-10', ['Drama', 'Musical'], 'Em um conservatório de jazz, um baterista e um professor disputam o controle do ritmo.'],
        ['shrek', 'Shrek', 'Andrew Adamson e Vicky Jenson', '2001-05-18', ['Animação', 'Comédia'], 'Para recuperar o sossego do pântano, um ogro aceita uma missão na companhia de um burro falante.'],
        ['ratatouille', 'Ratatouille', 'Brad Bird', '2007-06-29', ['Animação', 'Comédia'], 'Um rato com talento para a cozinha encontra em um aprendiz desajeitado a chance de comandar um restaurante de Paris.'],
    ];

    private const SCREENINGS = [
        ['o-grande-hotel-budapeste', 'O Grande Hotel Budapeste', 'Wes Anderson', '2014-03-07', ['Comédia', 'Aventura'], 'Um concierge e um mensageiro se envolvem em uma disputa por uma pintura em meio às montanhas.'],
        ['blade-runner', 'Blade Runner', 'Ridley Scott', '1982-06-25', ['Ficção Científica', 'Drama'], 'Na chuva de Los Angeles, um investigador procura seres artificiais que querem mais tempo de vida.'],
        ['la-la-land', 'La La Land', 'Damien Chazelle', '2016-12-09', ['Musical', 'Romance'], 'Uma atriz e um pianista tentam abrir espaço para o amor entre audições, ensaios e os sonhos de cada um.'],
        ['o-show-de-truman', 'O Show de Truman', 'Peter Weir', '1998-06-05', ['Comédia', 'Drama'], 'Um homem começa a desconfiar que sua pequena cidade funciona como um grande cenário.'],
    ];

    private const REVIEWS = [
        'blade-runner' => [
            [1, 9, 'Voltei pela cidade iluminada e fiquei pelas perguntas sobre memória. O último encontro na chuva muda tudo.'],
            [2, 9, 'A trilha do Vangelis faz a cidade respirar. Vale a pena rever de fone.'],
            [3, 8, 'A investigação pede paciência. No fim, eu já estava torcendo pelo outro lado.'],
        ],
        'la-la-land' => [
            [2, 8.5, 'Adorei como a cor da roupa muda com as estações. O epílogo me pegou de surpresa.'],
            [3, 8, 'Saí cantarolando o tema do piano. O último olhar vale mais do que um diálogo inteiro.'],
        ],
        'o-show-de-truman' => [
            [1, 9.5, 'Um filme que muda de sentido quando você revê a primeira cena. Repare nos olhares dos vizinhos.'],
            [3, 9, 'As pausas do Jim Carrey são o que mais ficou comigo. Queria conversar sobre o final por horas.'],
        ],
    ];

    public static function protectsMovie(string $slug): bool
    {
        return Studio::active()
            && in_array($slug, array_column([...self::WATCHLIST, ...self::SCREENINGS], 0), true);
    }

    public static function seed(): void
    {
        if (!Studio::active()) {
            throw new LogicException('A amostra só pode ser criada no estúdio local.');
        }

        DB::transaction(function () {
            if (DB::table('users')->exists() || DB::table('movies')->exists()) {
                throw new LogicException('Base preenchida. Os registros foram preservados.');
            }

            foreach ([1 => 'TesteLocal', 2 => 'Luna', 3 => 'Leo'] as $id => $name) {
                DB::table('users')->insert([
                    'id' => $id, 'name' => $name, 'username' => strtolower($name),
                    'email' => strtolower($name).'@cinemanso.test',
                    'password' => Hash::make(Str::random(48)),
                    'email_verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            foreach ([...self::WATCHLIST, ...self::SCREENINGS] as $i => $row) {
                [$slug, $title, $director, $release, $genres, $description] = $row;
                $reviews = self::REVIEWS[$slug] ?? [];
                $movie = Movie::create([
                    'slug' => $slug, 'title' => $title, 'director' => $director,
                    'release_date' => $release, 'genres' => $genres, 'description' => $description,
                    'added_by' => ($i % 3) + 1, 'poster' => '', 'streamings' => [],
                    'status' => $reviews ? 'watched' : ($i < count(self::WATCHLIST) ? 'watchlist' : 'watching'),
                    'rating' => collect($reviews)->avg(1),
                    'watched_at' => $reviews ? today()->subDays($i - count(self::WATCHLIST)) : null,
                ]);

                foreach ($reviews as [$user, $rating, $content]) {
                    $movie->reviews()->create([
                        'user_id' => $user, 'rating' => $rating, 'content' => $content, 'status' => 'published',
                    ]);
                }
            }
        });
    }

    public static function resetWheel(bool $empty = false): void
    {
        if (!Studio::active()) {
            throw new LogicException('Reinício disponível apenas no estúdio local.');
        }

        // Never delete films, reviews or users. Fixtures are the only titles that change status.
        $excluded = DB::transaction(function () use ($empty) {
            Movie::whereIn('slug', array_column(self::WATCHLIST, 0))->update([
                'status' => $empty ? 'watching' : 'watchlist', 'watched_at' => null,
            ]);
            DB::table('wheel_draws')->delete();
            DB::table('wheel_votes')->delete();

            // Snapshot the extra titles already queued. New additions remain eligible.
            return Movie::where('status', 'watchlist')
                ->whereNotIn('slug', array_column(self::WATCHLIST, 0))
                ->pluck('id')->all();
        });
        session(['studio.empty' => $empty, 'studio.excludedMovieIds' => $excluded]);
    }
}
