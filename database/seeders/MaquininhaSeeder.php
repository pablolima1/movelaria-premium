<?php

namespace Database\Seeders;

use App\Models\Maquininha;
use App\Services\MaquininhaService;
use Illuminate\Database\Seeder;

class MaquininhaSeeder extends Seeder
{
    public function run(MaquininhaService $service): void
    {
        if (Maquininha::query()->exists()) {
            return;
        }

        $service->create([
            'nome' => 'InfinitePay',
            'ativa' => true,
            'bandeiras' => [
                [
                    'nome' => 'Visa / Mastercard',
                    'taxas' => [0.79, 2.79, 4.08, 4.65, 5.21, 5.77, 6.32, 6.87, 7.42, 7.96, 8.49, 9.03, 9.56],
                ],
                [
                    'nome' => 'Elo e outras',
                    'taxas' => [1.98, 4.56, 5.95, 6.50, 7.05, 7.60, 8.15, 8.69, 9.23, 9.76, 10.29, 10.81, 11.33],
                ],
            ],
        ]);
    }
}
