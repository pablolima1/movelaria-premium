<?php

namespace App\Http\Requests\DespesaEmpresa;

use App\Http\Requests\Concerns\NormalizesMonth;
use App\Models\DespesaFixa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EncerrarDespesaFixaRequest extends FormRequest
{
    use NormalizesMonth;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['ultimo_mes' => $this->normalizeMonth($this->input('ultimo_mes'))]);
    }

    public function rules(): array
    {
        return [
            'ultimo_mes' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function attributes(): array
    {
        return ['ultimo_mes' => 'último mês'];
    }

    public function messages(): array
    {
        return ['ultimo_mes.date_format' => 'Informe um mês válido.'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var DespesaFixa $fixa */
                $fixa = $this->route('despesaFixa');

                if (! $validator->errors()->has('ultimo_mes') && $this->input('ultimo_mes') < $fixa->vigente_desde->toDateString()) {
                    $validator->errors()->add('ultimo_mes', 'O último mês não pode ser anterior ao início (' . $fixa->vigente_desde->format('m/Y') . ').');
                }
            },
        ];
    }
}
