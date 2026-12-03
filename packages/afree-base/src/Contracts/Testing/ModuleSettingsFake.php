<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Testing;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Settings\ModuleSettings;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

final class ModuleSettingsFake implements ModuleSettings
{
    /** @var array<string, array<string, mixed>> */
    private array $settings = [];

    public function __construct(
        private readonly OrganizationContext $organizations,
    ) {}

    public static function install(Container $container): self
    {
        $fake = new self($container->make(OrganizationContext::class));
        $container->instance(ModuleSettings::class, $fake);

        return $fake;
    }

    public function get(string $moduleId, string $key, mixed $default = null): mixed
    {
        $this->validateKey($moduleId, $key);
        $organizationId = $this->organizations->require();

        return array_key_exists($key, $this->settings[$organizationId][$moduleId] ?? [])
            ? $this->settings[$organizationId][$moduleId][$key]
            : $default;
    }

    public function set(string $moduleId, string $key, mixed $value): void
    {
        $this->validateKey($moduleId, $key);
        $this->settings[$this->organizations->require()][$moduleId][$key] = $value;
    }

    private function validateKey(string $moduleId, string $key): void
    {
        if (preg_match('/\Aafree_[a-z]+(?:_[a-z]+)*\z/', $moduleId) !== 1) {
            throw new InvalidArgumentException("Invalid module id [{$moduleId}].");
        }

        if (preg_match('/\A[a-z][a-z0-9._-]{0,99}\z/', $key) !== 1) {
            throw new InvalidArgumentException("Invalid setting key [{$key}].");
        }
    }
}
