<?php

namespace Kuteka\LaravelImport\Tests;

use Illuminate\Support\Facades\Route;
use Kuteka\LaravelImport\Contracts\AutorizacaoImporte;
use Kuteka\LaravelImport\Contracts\ContextoInquilino;
use Kuteka\LaravelImport\Contracts\ResolvedorUsuario;
use Kuteka\LaravelImport\Support\ResolvedorUsuarioPadrao;
use Tests\TestCase as TestCaseAplicacao;

/**
 * Os testes correm dentro de uma aplicação anfitriã: repõe a configuração,
 * os bindings e as rotas originais do package, que a aplicação pode alterar.
 */
abstract class TestCase extends TestCaseAplicacao
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['importe' => require __DIR__.'/../config/importe.php']);

        $this->app->forgetInstance(AutorizacaoImporte::class);
        $this->app->forgetInstance(ContextoInquilino::class);
        $this->app->singleton(ResolvedorUsuario::class, ResolvedorUsuarioPadrao::class);

        require __DIR__.'/../routes/importe.php';
        Route::getRoutes()->refreshNameLookups();
    }
}
