<?php
namespace App\Controllers;

use App\Models\Ferias;

/** Férias: só a coordenação cadastra (o plantonista pede por Solicitações). */
class FeriasController extends RecursoController
{
    protected function modelo()
    {
        return new Ferias($this->db());
    }
}
