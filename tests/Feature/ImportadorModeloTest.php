<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Kuteka\LaravelImport\Enums\EstrategiaDuplicado;
use Kuteka\LaravelImport\Enums\StatusImporte;
use Kuteka\LaravelImport\Importers\ImportadorModelo;
use Kuteka\LaravelImport\Models\Importe;
use Kuteka\LaravelImport\Services\GerenciadorImporte;
use Kuteka\LaravelImport\Tests\Stubs\ClienteSimulado;
use Kuteka\LaravelImport\Tests\Stubs\ImportadorClienteSimulado;
use Kuteka\LaravelImport\Tests\TestCase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(TestCase::class);
uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    auth()->login(User::factory()->create());

    Schema::create('clientes_simulados', function (Blueprint $tabela): void {
        $tabela->id();
        $tabela->string('nome');
        $tabela->string('nif')->nullable();
        $tabela->string('telefone')->nullable();
        $tabela->boolean('admin')->default(false);
    });

    ClienteSimulado::create(['nome' => 'Ana', 'nif' => '1', 'telefone' => '900']);
    ClienteSimulado::create(['nome' => 'Sem NIF']);
});

function importarClientes(string $csv, string $estrategia): Importe
{
    return GerenciadorImporte::criar(
        UploadedFile::fake()->createWithContent('clientes.csv', $csv),
        ImportadorClienteSimulado::class,
        ['estrategia_duplicado' => $estrategia],
    )->fresh();
}

test('aplica a estratégia de duplicados', function (string $estrategia, array $nomes, int $sucesso, int $ignoradas) {
    $importe = importarClientes("nome,nif\nAna Maria,1\nRui,2\n", $estrategia);

    expect(ClienteSimulado::query()->orderBy('id')->pluck('nome')->all())->toBe($nomes)
        ->and($importe->status)->toBe(StatusImporte::Concluido)
        ->and($importe->successful_rows)->toBe($sucesso)
        ->and($importe->skipped_rows)->toBe($ignoradas)
        ->and($importe->porcentagemProgresso())->toBe(100.0);
})->with([
    'inserir' => ['insert', ['Ana', 'Sem NIF', 'Ana Maria', 'Rui'], 2, 0],
    'atualizar' => ['update', ['Ana Maria', 'Sem NIF'], 1, 1],
    'upsert' => ['upsert', ['Ana Maria', 'Sem NIF', 'Rui'], 2, 0],
]);

test('células vazias não apagam valores existentes', function () {
    importarClientes("nome,nif,telefone\nAna Maria,1,\n", 'upsert');

    expect(ClienteSimulado::query()->where('nif', '1')->sole())
        ->nome->toBe('Ana Maria')
        ->telefone->toBe('900');
});

test('uma linha sem chave nunca altera um registo existente', function () {
    importarClientes("nome,nif\nNovo,\n", 'upsert');
    importarClientes("nome,nif\nOutro,\n", 'update');

    expect(ClienteSimulado::query()->whereNull('nif')->pluck('nome')->all())->toBe(['Sem NIF', 'Novo']);
});

test('ignora colunas do ficheiro sem regra declarada', function () {
    importarClientes("nome,nif,admin\nRui,2,1\n", 'upsert');

    expect((bool) ClienteSimulado::query()->where('nif', '2')->sole()->admin)->toBeFalse();
});

test('exige chaveUnica para atualizar', function () {
    $importador = new class extends ImportadorModelo
    {
        protected function modelo(): string
        {
            return ClienteSimulado::class;
        }
    };
    $importador->definirEstrategia(EstrategiaDuplicado::Upsert);

    expect(fn () => $importador->processar(['nome' => 'Rui']))->toThrow(LogicException::class, 'chaveUnica()');
});

test('aceita números do excel em campos de texto', function () {
    $folha = new Spreadsheet;
    $folha->getActiveSheet()->fromArray([
        ['nome', 'nif', 'telefone'],
        ['Rui', 5601234567890123, 923000000],
    ]);
    $caminho = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
    (new Xlsx($folha))->save($caminho);

    $importe = GerenciadorImporte::criar($caminho, ImportadorClienteSimulado::class, ['estrategia_duplicado' => 'upsert'])->fresh();
    unlink($caminho);

    expect($importe->status)->toBe(StatusImporte::Concluido)
        ->and(ClienteSimulado::query()->where('nif', '5601234567890123')->sole()->telefone)->toBe('923000000');
});

test('a opção manter_zeros chega à leitura dos chunks', function (array $opcoes, string $nif) {
    $folha = new Spreadsheet;
    $folha->getActiveSheet()->fromArray([['nome', 'nif'], ['Rui', 123]]);
    $folha->getActiveSheet()->getStyle('B2')->getNumberFormat()->setFormatCode('00000');
    $caminho = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
    (new Xlsx($folha))->save($caminho);

    GerenciadorImporte::criar($caminho, ImportadorClienteSimulado::class, $opcoes);
    unlink($caminho);

    expect(ClienteSimulado::query()->where('nome', 'Rui')->sole()->nif)->toBe($nif);
})->with([
    'por padrão' => [[], '123'],
    'ligada' => [['manter_zeros' => true], '00123'],
]);
