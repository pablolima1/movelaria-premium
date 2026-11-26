<?php

namespace App\Http\Requests\DespesaEmpresa;

use App\Http\Requests\Concerns\NormalizesMoney;
use App\Http\Requests\Concerns\NormalizesMonth;
use Illuminate\Foundation\Http\FormRequest;

class StoreDespesaFixaRequest extends FormRequest
{
    use NormalizesMoney;
    use NormalizesMonth;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'descricao' => is_string($this->input('descricao')) ? trim($this->input('descricao')) : $this->input('descricao'),
            'valor' => $this->normalizeMoney($this->input('valor')),
            'vigente_desde' => $this->normalizeMonth($this->input('vigente_desde')),
        ]);
    }

    public function rules(): array
    {
        return [
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'vigente_desde' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function attributes(): array
    {
        return [
            'descricao' => 'descrição',
            'valor' => 'valor',
            'vigente_desde' => 'mês de início',
        ];
    }

    public function messages(): array
    {
        return [
            'valor.gt' => 'Informe um valor maior que zero.',
            'vigente_desde.date_format' => 'Informe um mês válido.',
        ];
    }
}
