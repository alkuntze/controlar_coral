<?php

namespace App\Providers;

use App\Models\AusenciaAvisada;
use App\Models\Aviso;
use App\Models\Coral;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\EventoEscala;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\ObraArquivo;
use App\Models\PerfilAcesso;
use App\Models\Subnaipe;
use App\Models\User;
use App\Models\Vinculo;
use App\Support\CoralAtual;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // O coral da requisição: um por requisição (scoped zera entre jobs da fila).
        $this->app->scoped(CoralAtual::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Quem administra o coral atual (perfil administrador ou administrador geral) passa em tudo do coral.
        // A área da plataforma (criar corais) fica de fora: só o administrador geral.
        Gate::before(fn (User $user, string $ability): ?bool => $ability !== 'administrarPlataforma' && $user->administraCoral() ? true : null);

        Gate::define('administrarPlataforma', fn (User $user): bool => $user->isAdministradorGeral());
        Gate::define('verLog', fn (User $user): bool => $user->pode('log.ver'));
        Gate::define('verFrequencia', fn (User $user): bool => $user->pode('frequencia.ver'));

        // Nomes curtos no banco (envios.enviavel_type, atividades.alvo_tipo), em vez do nome da classe.
        Relation::enforceMorphMap([
            'ausencia' => AusenciaAvisada::class,
            'aviso' => Aviso::class,
            'coral' => Coral::class,
            'coral_usuario' => Vinculo::class,
            'coralista' => Coralista::class,
            'ensaio' => Ensaio::class,
            'evento' => Evento::class,
            'evento_escala' => EventoEscala::class,
            'grupo_whatsapp' => GrupoWhatsapp::class,
            'naipe' => Naipe::class,
            'obra' => Obra::class,
            'obra_arquivo' => ObraArquivo::class,
            'perfil' => PerfilAcesso::class,
            'subnaipe' => Subnaipe::class,
            'user' => User::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
