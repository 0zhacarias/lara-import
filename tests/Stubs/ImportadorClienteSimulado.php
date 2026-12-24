<?php

namespace Kuteka\LaravelImport\Tests\Stubs;

use Kuteka\LaravelImport\Importers\ImportadorModelo;

class ImportadorClienteSimulado extends ImportadorModelo
{
    protected function modelo(): string
    {
        return ClienteSimulado::class;
    }

    public function chaveUnica(array $linha): array
    {
        return ['nif' => $linha['nif'] ?? null];
    }

    public function regras(): array
    {
        return [
            'nome' => ['required', 'string'],
            'nif' => ['nullable', 'string'],
            'telefone' => ['nullable', 'string'],
        ];
    }
}
