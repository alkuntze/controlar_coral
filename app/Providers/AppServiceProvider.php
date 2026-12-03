<?php

namespace App\Providers;

use App\Models\AusenciaAvisada;
use App\Models\Aviso;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Evento;
use App\Models\EventoEscala;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\ObraArquivo;
use App\Models\Subnaipe;
use App\Models\User;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // O administrador tem acesso total: libera qualquer Gate ou Policy antes de avaliá-los.
        Gate::before(fn (User $user): ?bool => $user->isAdmin() ? true : null);

        // Log do sistema: só o administrador (liberado pelo Gate::before acima).
        Gate::define('verLog', fn (User $user): bool => false);

        // Nomes curtos no banco (envios.enviavel_type, atividades.alvo_tipo), em vez do nome da classe.
        Relation::enforceMorphMap([
            'ausencia' => AusenciaAvisada::class,
            'aviso' => Aviso::class,
            'coralista' => Coralista::class,
            'ensaio' => Ensaio::class,
            'evento' => Evento::class,
            'evento_escala' => EventoEscala::class,
            'grupo_whatsapp' => GrupoWhatsapp::class,
            'naipe' => Naipe::class,
            'obra' => Obra::class,
            'obra_arquivo' => ObraArquivo::class,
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
