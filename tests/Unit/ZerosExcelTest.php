<?php

use Kuteka\LaravelImport\DTOs\OpcoesImporte;
use Kuteka\LaravelImport\DTOs\OpcoesLeitor;
use Kuteka\LaravelImport\Importers\ImportadorAbstrato;
use Kuteka\LaravelImport\Readers\LeitorXls;
use Kuteka\LaravelImport\Readers\LeitorXlsx;
use Kuteka\LaravelImport\Services\LinhaProcessar;
use Kuteka\LaravelImport\Tests\TestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

uses(TestCase::class);

test('mantém os zeros à esquerda de números formatados no excel', function (string $formato, string $leitor, bool $manterZeros, string $esperado) {
    $planilha = new Spreadsheet;
    $folha = $planilha->getActiveSheet();
    $folha->fromArray([['codigo', 'quantidade', 'geral'], [123, 7, 123]]);
    $folha->getStyle('A2:B2')->getNumberFormat()->setFormatCode('00000');
    $caminho = tempnam(sys_get_temp_dir(), 'zeros');
    IOFactory::createWriter($planilha, $formato)->save($caminho);

    $importador = new class extends ImportadorAbstrato
    {
        public function regras(): array
        {
            return ['codigo' => ['string'], 'quantidade' => ['integer'], 'geral' => ['string']];
        }

        public function processar(array $linha): void {}
    };

    $linhas = iterator_to_array((new $leitor)->definirOpcoes(new OpcoesLeitor(manterZeros: $manterZeros))->ler($caminho));
    unlink($caminho);

    $processador = new LinhaProcessar($importador, OpcoesImporte::criar(), ['codigo', 'quantidade', 'geral']);

    [$mapeada, $erros] = $processador->processar($linhas[0]);

    expect($erros)->toBe([])
        ->and($mapeada['codigo'])->toBe($esperado)
        ->and((int) $mapeada['quantidade'])->toBe(7)
        ->and($mapeada['quantidade'])->not->toBeString()
        ->and($mapeada['geral'])->toBe('123');
})->with([
    'xlsx ligado' => ['Xlsx', LeitorXlsx::class, true, '00123'],
    'xls ligado' => ['Xls', LeitorXls::class, true, '00123'],
    'xlsx desligado' => ['Xlsx', LeitorXlsx::class, false, '123'],
    'xls desligado' => ['Xls', LeitorXls::class, false, '123'],
]);
