<?php

namespace Kuteka\LaravelImport\Support;

/**
 * Uma única linha física lida de um ficheiro.
 */
class LinhaLeitor
{
    public function __construct(
        public readonly int $numero,
        public readonly array $valores,
        /** @var array<int, string> texto visível no Excel de números com zeros à esquerda, por índice de coluna */
        public readonly array $textos = [],
    ) {}

    public function estaVazio(): bool
    {
        return count(array_filter($this->valores, fn ($valor) => $valor !== null && $valor !== '')) === 0;
    }
}
