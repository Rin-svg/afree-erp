<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use JsonSerializable;

final readonly class ModuleManifest implements JsonSerializable
{
    /**
     * @param  array<string, string>  $requiredDependencies
     * @param  array<string, string>  $optionalDependencies
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $version,
        public string $description,
        public string $namespace,
        public string $provider,
        public string $tablePrefix,
        public string $erpConstraint,
        public string $phpConstraint,
        public array $requiredDependencies,
        public array $optionalDependencies,
        public string $path,
        private array $data,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, string $path): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            version: $data['version'],
            description: $data['description'],
            namespace: $data['namespace'],
            provider: $data['provider'],
            tablePrefix: $data['table_prefix'],
            erpConstraint: $data['compatibility']['afree_erp'],
            phpConstraint: $data['compatibility']['php'],
            requiredDependencies: $data['dependencies']['required'],
            optionalDependencies: $data['dependencies']['optional'],
            path: $path,
            data: $data,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->data;
    }

    public function migrationsPath(): ?string
    {
        return $this->data['migrations'] ?? null;
    }

    public function openApiPath(): ?string
    {
        return $this->data['openapi'] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function routeFiles(): array
    {
        return $this->data['routes'] ?? [];
    }

    /**
     * @return array<class-string, class-string>
     */
    public function serviceBindings(): array
    {
        return $this->data['services'] ?? [];
    }

    /**
     * @return array<class-string, list<class-string>>
     */
    public function eventListeners(): array
    {
        return array_filter(
            $this->data['events'] ?? [],
            static fn (string $event): bool => str_contains($event, '\\'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return list<array{command: string, frequency: string}>
     */
    public function schedules(): array
    {
        return $this->data['schedules'] ?? [];
    }

    /**
     * Module short name used as the first segment of its permission codes
     * ("afree_sales" -> "sales").
     */
    public function shortName(): string
    {
        return substr($this->id, strlen('afree_'));
    }

    /**
     * Declared permissions, indexed by code.
     *
     * @return array<string, string>
     */
    public function permissions(): array
    {
        $permissions = [];

        foreach ($this->data['permissions'] ?? [] as $permission) {
            $permissions[$permission['code']] = $permission['label'];
        }

        return $permissions;
    }

    /**
     * Event keys ("<name>.v<version>") this module publishes.
     *
     * @return list<string>
     */
    public function publishedEvents(): array
    {
        return array_values($this->data['events']['publishes'] ?? []);
    }

    /**
     * Listener classes indexed by the event key they subscribe to.
     *
     * @return array<string, list<class-string>>
     */
    public function subscriptions(): array
    {
        return $this->data['events']['subscribes'] ?? [];
    }

    /**
     * @return list<array{id: string, label: string, path?: string, route?: string, permission?: string, parent?: string, icon?: string, order?: int}>
     */
    public function menus(): array
    {
        return array_values($this->data['menus'] ?? []);
    }

    public function routePrefix(): string
    {
        return $this->data['routes']['prefix'] ?? substr($this->id, strlen('afree_'));
    }
}
