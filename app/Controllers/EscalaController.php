<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Escala;

/** Rodízio e trocas pontuais (rotas já exigem perfil admin). */
class EscalaController extends Controller
{
    /** PUT /api/escala/rodizio {rodizio: [...]} */
    public function rodizio()
    {
        $escala = new Escala($this->db());
        return $this->json(array('rodizio' => $escala->salvarRodizio($this->request->entrada('rodizio'))));
    }

    /** PUT /api/escala/trocas {trocas: {semana: membroId}} */
    public function trocas()
    {
        $escala = new Escala($this->db());
        return $this->json(array('trocas' => (object) $escala->salvarTrocas($this->request->entrada('trocas', array()))));
    }
}
