<?php

namespace App\Http\Requests\DespesaEmpresa;

use App\Enums\CategoriaDespesaMensal;
use App\Http\Requests\Concerns\NormalizesMoney;
use App\Http\Requests\Concerns\NormalizesMonth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DespesaMensalRequest extends FormRequest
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
            'valor' => $this->normalizeMoney($this->input('valor')),
            'competencia' => $this->normalizeMonth($this->input('competencia')),
            ...$this->emptyToNull(['descricao']),
        ]);
    }

    public function rules(): array
    {
        return [
            'categoria' => ['required', Rule::enum(CategoriaDespesaMensal::class)],
            'descricao' => ['nullable', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'competencia' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function attributes(): array
    {
        return [
            'categoria' => 'categoria',
            'descricao' => 'descrição',
            'valor' => 'valor',
            'competencia' => 'mês',
        ];
    }

    public function messages(): array
    {
        return [
            'valor.gt' => 'Informe um valor maior que zero.',
            'competencia.date_format' => 'Informe um mês válido.',
        ];
    }
}
