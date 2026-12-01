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

    /**
     * @return array<string, string>
     */
    public function routeFiles(): array
    {
        return $this->data['routes'] ?? [];
    }

    public function routePrefix(): string
    {
        return $this->data['routes']['prefix'] ?? substr($this->id, strlen('afree_'));
    }
}
