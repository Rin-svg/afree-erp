<?php

declare(strict_types=1);

namespace Afree\Hr\Security;

use Afree\Hr\Domain\HrException;
use Afree\Hr\Infrastructure\Models\Employee;
use Illuminate\Support\Facades\Auth;

/** Dossier employé lié à l'utilisateur connecté. */
final class CurrentEmployee
{
    public function find(): ?Employee
    {
        $userId = Auth::id();

        return $userId === null ? null : Employee::query()->where('user_id', (string) $userId)->first();
    }

    public function require(): Employee
    {
        return $this->find() ?? throw HrException::noEmployeeProfile();
    }
}
