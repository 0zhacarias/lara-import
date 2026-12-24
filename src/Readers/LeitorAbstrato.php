<?php

namespace Kuteka\LaravelImport\Readers;

use Kuteka\LaravelImport\Contracts\LeitorArquivo;
use Kuteka\LaravelImport\DTOs\OpcoesLeitor;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

abstract class LeitorAbstrato implements LeitorArquivo
{
    protected OpcoesLeitor $opcoes;

    public function __construct()
    {
        $this->opcoes = new OpcoesLeitor;
    }

    public function definirOpcoes(OpcoesLeitor $opcoes): static
    {
        $this->opcoes = $opcoes;

        return $this;
    }

    public function cabecalhos(string $caminho): array
    {
        return [];
    }

    /**
     * O Excel guarda 00123 como 123 mais o formato "00000": repõe os zeros.
     * Devolve null quando a célula não é um número com esse formato.
     */
    protected function textoComZeros(Spreadsheet $planilha, Cell $celula): ?string
    {
        $valor = $celula->getValue();

        if ((! is_int($valor) && ! is_float($valor)) || $valor < 0 || floor($valor) != $valor) {
            return null;
        }

        $formato = $planilha->getCellXfByIndex($celula->getXfIndex())->getNumberFormat()->getFormatCode();

        return preg_match('/^0{2,}$/', (string) $formato) === 1
            ? str_pad(sprintf('%.0f', $valor), strlen($formato), '0', STR_PAD_LEFT)
            : null;
    }

    /**
     * Número da linha física onde está o cabeçalho (1-indexado), contando as
     * linhas de metadados ignoradas no topo do ficheiro.
     */
    protected function linhaCabecalho(): int
    {
        return 1 + $this->opcoes->linhasIgnorar;
    }

    /**
     * Quantidade de linhas a ignorar no início do ficheiro: as linhas de
     * metadados mais, quando aplicável, a própria linha de cabeçalho.
     */
    protected function limiteIgnorar(): int
    {
        return $this->opcoes->linhasIgnorar + ($this->opcoes->temCabecalho ? 1 : 0);
    }
}
