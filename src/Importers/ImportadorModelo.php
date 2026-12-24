<?php

namespace Kuteka\LaravelImport\Importers;

use Illuminate\Database\Eloquent\Model;
use Kuteka\LaravelImport\Enums\EstrategiaDuplicado;
use Kuteka\LaravelImport\Exceptions\ExcecaoLinhaIgnorada;
use LogicException;

/**
 * Importador pronto para cadastros simples (clientes, fornecedores, ...):
 * grava cada linha num modelo Eloquent segundo a EstrategiaDuplicado.
 * Só são gravados os campos declarados em regras() e em chaveUnica().
 *
 * shortcut: uma consulta por linha, usar LoteImportador + upsert em ficheiros muito grandes.
 */
abstract class ImportadorModelo extends ImportadorAbstrato
{
    private EstrategiaDuplicado $estrategia = EstrategiaDuplicado::Inserir;

    /**
     * @return class-string<Model>
     */
    abstract protected function modelo(): string;

    /**
     * Colunas e valores que identificam o registo, ex.: ['nif' => $linha['nif'] ?? null].
     * Obrigatório para Atualizar e Upsert.
     *
     * @return array<string, mixed>
     */
    public function chaveUnica(array $linha): array
    {
        return [];
    }

    public function definirEstrategia(EstrategiaDuplicado $estrategia): void
    {
        $this->estrategia = $estrategia;
    }

    public function preparar(array $linha): array
    {
        return array_map(fn ($valor) => is_string($valor) && trim($valor) === '' ? null : $valor, $linha);
    }

    public function processar(array $linha): void
    {
        $chave = $this->chaveUnica($linha);
        $existente = $this->estrategia === EstrategiaDuplicado::Inserir ? null : $this->localizar($chave);

        if ($existente === null && $this->estrategia === EstrategiaDuplicado::Atualizar) {
            throw new ExcecaoLinhaIgnorada('O registo não existe; nada para atualizar.');
        }

        // Células vazias não apagam dados existentes nem anulam os valores por omissão da tabela.
        $dados = array_filter(
            [...array_intersect_key($linha, $this->regras()), ...$chave],
            fn ($valor) => $valor !== null && $valor !== ''
        );

        ($existente ?? new ($this->modelo()))->fill($dados)->save();
    }

    private function localizar(array $chave): ?Model
    {
        if ($chave === []) {
            throw new LogicException(static::class.' deve definir chaveUnica() para atualizar registos.');
        }

        // Sem chave completa não há correspondência segura: evita alterar o registo errado.
        if (in_array(null, $chave, true) || in_array('', $chave, true)) {
            return null;
        }

        return $this->modelo()::query()->where($chave)->first();
    }
}
