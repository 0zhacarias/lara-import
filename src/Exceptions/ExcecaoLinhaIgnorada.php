<?php

namespace Kuteka\LaravelImport\Exceptions;

/**
 * Lançada por um importador para saltar uma linha válida: conta como
 * ignorada, não como falha.
 */
class ExcecaoLinhaIgnorada extends ExcecaoImporte {}
