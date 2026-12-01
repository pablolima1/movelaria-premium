<?php

namespace App\Http\Requests\Maquininha;

use App\Http\Requests\Concerns\NormalizesMoney;
use App\Models\Maquininha;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMaquininhaRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $bandeiras = collect($this->input('bandeiras', []))
            ->filter(fn ($b) => is_array($b))
            ->map(function (array $b) {
                $taxas = [];
                foreach (Maquininha::modalidades() as $parcelas) {
                    $taxas[$parcelas] = $this->normalizeMoney($b['taxas'][$parcelas] ?? null);
                }

                return [
                    'id' => ($b['id'] ?? null) ?: null,
                    'nome' => trim((string) ($b['nome'] ?? '')),
                    'taxas' => $taxas,
                ];
            })
            ->values()
            ->all();

        $this->merge([
            'nome' => trim((string) $this->input('nome')),
            'ativa' => $this->boolean('ativa'),
            'bandeiras' => $bandeiras,
        ]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'ativa' => ['required', 'boolean'],
            'bandeiras' => ['required', 'array', 'min:1', 'max:10'],
            'bandeiras.*.id' => ['nullable', 'integer'],
            'bandeiras.*.nome' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'bandeiras.*.taxas' => ['required', 'array'],
            'bandeiras.*.taxas.*' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nome' => 'nome',
            'ativa' => 'situação',
            'bandeiras' => 'bandeiras',
            'bandeiras.*.nome' => 'nome das bandeiras',
            'bandeiras.*.taxas.*' => 'taxa',
        ];
    }

    public function messages(): array
    {
        return [
            'bandeiras.required' => 'Cadastre ao menos um grupo de bandeiras.',
            'bandeiras.min' => 'Cadastre ao menos um grupo de bandeiras.',
            'bandeiras.*.nome.distinct' => 'Há dois grupos de bandeiras com o mesmo nome.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ($this->input('bandeiras', []) as $i => $bandeira) {
                    $preenchidas = array_filter($bandeira['taxas'] ?? [], fn ($v) => $v !== null && $v !== '');

                    if ($preenchidas === []) {
                        $validator->errors()->add(
                            "bandeiras.$i.taxas",
                            'Informe ao menos uma taxa para este grupo de bandeiras.',
                        );
                    }
                }
            },
        ];
    }
}
