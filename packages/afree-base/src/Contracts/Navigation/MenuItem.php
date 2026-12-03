<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Navigation;

use JsonSerializable;

final readonly class MenuItem implements JsonSerializable
{
    /**
     * @param  list<MenuItem>  $children
     */
    public function __construct(
        public string $id,
        public string $module,
        public string $label,
        public string $path,
        public ?string $icon,
        public int $order,
        public array $children = [],
        public ?string $route = null,
        public ?string $permission = null,
    ) {}

    /**
     * @param  list<MenuItem>  $children
     */
    public function withChildren(array $children): self
    {
        return new self(
            $this->id,
            $this->module,
            $this->label,
            $this->path,
            $this->icon,
            $this->order,
            $children,
            $this->route,
            $this->permission,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'module' => $this->module,
            'label' => $this->label,
            'path' => $this->path,
            'icon' => $this->icon,
            'children' => $this->children,
        ];
    }
}
