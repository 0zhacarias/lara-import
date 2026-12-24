<?php

namespace Kuteka\LaravelImport\Tests\Stubs;

use Illuminate\Database\Eloquent\Model;

class ClienteSimulado extends Model
{
    protected $table = 'clientes_simulados';

    protected $guarded = [];

    public $timestamps = false;
}
