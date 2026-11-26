<?php

namespace App\Http\Requests\DespesaEmpresa;

use App\Models\DespesaFixa;
use Illuminate\Validation\Validator;

/**
 * Alteração de uma despesa fixa a partir de um mês. Os meses anteriores
 * continuam com o valor antigo (histórico preservado).
 */
class UpdateDespesaFixaRequest extends StoreDespesaFixaRequest
{
    public function attributes(): array
    {
        return parent::attributes() + ['vigente_desde' => 'a partir de'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var DespesaFixa $fixa */
                $fixa = $this->route('despesaFixa');
                $mes = (string) $this->input('vigente_desde');

                if ($validator->errors()->has('vigente_desde')) {
                    return;
                }

                if ($fixa->vigente_ate && $mes > $fixa->vigente_ate->toDateString()) {
                    $validator->errors()->add('vigente_desde', 'Esta despesa foi encerrada em ' . $fixa->vigente_ate->format('m/Y') . '. Cadastre uma nova despesa fixa.');
                }
            },
        ];
    }
}
