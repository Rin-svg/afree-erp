<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        if (($guard === null || $guard === 'web') && $user instanceof Model) {
            $this->withSession(['auth_version' => (int) $user->getAttribute('auth_version')]);
        }

        return $this;
    }
}
