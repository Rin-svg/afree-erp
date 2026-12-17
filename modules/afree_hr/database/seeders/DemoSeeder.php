<?php

declare(strict_types=1);

namespace Afree\Hr\Database\Seeders;

use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveType;
use Illuminate\Database\Seeder;

/** Données de démonstration : types de congés et employés fictifs (organisation courante). */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'ANNUAL', 'name' => 'Congé annuel', 'annual_allowance' => 18, 'is_paid' => true, 'is_active' => true],
            ['code' => 'SICK', 'name' => 'Congé maladie', 'annual_allowance' => null, 'is_paid' => true, 'is_active' => true],
            ['code' => 'UNPAID', 'name' => 'Congé sans solde', 'annual_allowance' => null, 'is_paid' => false, 'is_active' => true],
        ] as $type) {
            LeaveType::query()->firstOrCreate(['code' => $type['code']], $type);
        }

        Employee::query()->firstOrCreate(
            ['matricule' => 'EMP-001'],
            [
                'first_name' => 'Amina',
                'last_name' => 'Fictive',
                'email' => 'amina.fictive@example.test',
                'phone' => '0100000001',
                'job_title' => 'Responsable RH',
                'department' => 'Ressources humaines',
                'hire_date' => '2026-01-05',
                'contract_type' => 'cdi',
                'status' => 'active',
                'marital_status' => 'married',
                'spouse_name' => 'Paul Fictif',
                'blood_group' => 'O+',
                'emergency_contact_name' => 'Paul Fictif',
                'emergency_contact_phone' => '0100000002',
                'emergency_contact_relation' => 'Conjoint',
            ],
        );
    }
}
