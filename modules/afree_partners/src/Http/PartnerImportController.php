<?php

declare(strict_types=1);

namespace Afree\Partners\Http;

use Afree\Partners\Application\ImportPartners;
use Afree\Partners\Application\ImportReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Receives the CSV file of a partner import. The use case returns a report of
 * accepted and rejected lines; nothing fails silently.
 */
final class PartnerImportController
{
    use MapsPartnerErrors;

    public function store(Request $request, ImportPartners $importPartners): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048']]);

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages(['file' => 'Le fichier CSV est obligatoire.']);
        }

        /** @var ImportReport $report */
        $report = $this->mapErrors(static fn (): ImportReport => $importPartners((string) $file->get()));

        return new JsonResponse(['data' => $report->toApiArray()]);
    }
}
