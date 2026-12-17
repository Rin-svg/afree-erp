<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web;

/** Petit utilitaire pour normaliser les champs facultatifs des formulaires web. */
final class SaveEmployeeInput
{
    /**
     * Remplace les chaînes vides par null pour les champs facultatifs.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        foreach ($input as $key => $value) {
            if ($value === '') {
                $input[$key] = null;
            }
        }

        if (isset($input['children']) && is_array($input['children'])) {
            $children = [];
            foreach ($input['children'] as $child) {
                if (! is_array($child)) {
                    continue;
                }
                if (trim((string) ($child['first_name'] ?? '')) === '') {
                    continue;
                }
                foreach ($child as $field => $value) {
                    if ($value === '') {
                        $child[$field] = null;
                    }
                }
                $children[] = $child;
            }
            $input['children'] = $children;
        }

        return $input;
    }
}
