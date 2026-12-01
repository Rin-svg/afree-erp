<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Afree\Base\Modules\Exceptions\InvalidManifestException;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use Throwable;

final class ManifestValidator
{
    private readonly object $schema;

    public function __construct(string $schemaPath)
    {
        $contents = file_get_contents($schemaPath);

        if ($contents === false) {
            throw new InvalidManifestException("Unable to read module schema at [{$schemaPath}].");
        }

        try {
            $schema = json_decode($contents, false, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new InvalidManifestException(
                "The module schema at [{$schemaPath}] is not valid JSON.",
                previous: $exception,
            );
        }

        if (! is_object($schema)) {
            throw new InvalidManifestException("The module schema at [{$schemaPath}] must be a JSON object.");
        }

        $this->schema = $schema;
    }

    public function validateFile(string $manifestPath, string $modulePath): ModuleManifest
    {
        $contents = file_get_contents($manifestPath);

        if ($contents === false) {
            throw new InvalidManifestException("Unable to read manifest [{$manifestPath}].");
        }

        try {
            $data = json_decode($contents, false, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new InvalidManifestException(
                "Manifest [{$manifestPath}] is not valid JSON: {$exception->getMessage()}",
                previous: $exception,
            );
        }

        if (! is_object($data)) {
            throw new InvalidManifestException("Manifest [{$manifestPath}] must contain a JSON object.");
        }

        $validator = new Validator;
        $result = $validator->validate($data, $this->schema);

        if (! $result->isValid()) {
            $details = (new ErrorFormatter)->format($result->error());

            throw new InvalidManifestException(
                'Manifest validation failed for ['.$manifestPath.']: '.json_encode(
                    $details,
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                ),
            );
        }

        $array = json_decode(
            json_encode($data, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $manifest = ModuleManifest::fromArray($array, $modulePath);

        foreach ($manifest->routeFiles() as $type => $relativePath) {
            if ($type !== 'prefix') {
                ModulePath::resolve($modulePath, $relativePath, directory: false);
            }
        }

        $migrationPath = $manifest->migrationsPath();

        if ($migrationPath !== null) {
            ModulePath::resolve($modulePath, $migrationPath, directory: true);
        }

        return $manifest;
    }
}
