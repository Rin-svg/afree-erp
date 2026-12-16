<?php

declare(strict_types=1);

namespace Afree\Hr\Database\Seeders;

use Afree\Hr\Infrastructure\Models\JobPosition;
use Afree\Hr\Infrastructure\Models\LeaveType;
use Illuminate\Database\Seeder;

/** Données de démonstration : types de congés et postes (organisation courante). */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'ANNUAL', 'name' => 'Congé annuel', 'days_per_year' => 18, 'is_paid' => true, 'requires_approval' => true],
            ['code' => 'SICK', 'name' => 'Congé maladie', 'days_per_year' => 0, 'is_paid' => true, 'requires_approval' => true],
            ['code' => 'UNPAID', 'name' => 'Congé sans solde', 'days_per_year' => 0, 'is_paid' => false, 'requires_approval' => true],
        ] as $type) {
            LeaveType::query()->firstOrCreate(['code' => $type['code']], $type);
        }

        foreach (['Responsable RH', 'Comptable', 'Commercial', 'Magasinier'] as $title) {
            JobPosition::query()->firstOrCreate(['title' => $title], ['is_active' => true]);
        }
    }
}
