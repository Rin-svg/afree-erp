<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Infrastructure\Partner;
use Illuminate\Database\ConnectionInterface;

/**
 * Imports partners from a CSV file. Each line is validated separately and is
 * either created (through the CreatePartner use case, never a duplicate of
 * it) or reported as rejected with its line number and the reason. Nothing
 * fails silently: the report always lists every rejected line.
 *
 * Accepted header (case-insensitive, other columns are ignored):
 * name, is_customer, is_supplier, email, phone, tax_number.
 */
final class ImportPartners
{
    private const int MAX_ROWS = 1000;

    private const array TRUE_VALUES = ['1', 'true', 'oui', 'o', 'yes', 'vrai'];

    private const array FALSE_VALUES = ['0', 'false', 'non', 'n', 'no', 'faux', ''];

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CreatePartner $create,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $csv): ImportReport
    {
        $lines = preg_split('/\r\n|\n|\r/', $this->stripBom($csv)) ?: [];
        $header = null;
        /** @var list<array{line: int, cells: list<string|null>}> $dataLines */
        $dataLines = [];

        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            if ($header === null) {
                $header = $this->header($line);

                continue;
            }

            /** @var list<string|null> $cells */
            $cells = str_getcsv($line, escape: '');
            $dataLines[] = ['line' => $index + 1, 'cells' => $cells];
        }

        if ($header === null) {
            throw PartnerInvalid::invalidHeader();
        }

        if (count($dataLines) > self::MAX_ROWS) {
            throw PartnerInvalid::tooManyRows(self::MAX_ROWS);
        }

        return $this->database->transaction(function () use ($header, $dataLines): ImportReport {
            $existing = Partner::query()->pluck('name')
                ->map(static fn (mixed $name): string => mb_strtolower(trim((string) $name)))
                ->all();

            /** @var array<string, true> $seen */
            $seen = array_fill_keys($existing, true);

            $imported = 0;
            $rejected = 0;
            $errors = [];

            foreach ($dataLines as $row) {
                $value = function (string $column) use ($header, $row): string {
                    $position = $header[$column] ?? null;

                    if ($position === null || ! array_key_exists($position, $row['cells'])) {
                        return '';
                    }

                    return trim((string) $row['cells'][$position]);
                };

                $result = $this->rowData(
                    $value('name'),
                    $value('is_customer'),
                    $value('is_supplier'),
                    $value('email'),
                    $value('phone'),
                    $value('tax_number'),
                );

                if ($result['data'] !== null) {
                    $key = mb_strtolower((string) $result['data']['name']);

                    if (isset($seen[$key])) {
                        $result = [
                            'data' => null,
                            'problems' => ["doublon : un partenaire nommé « {$result['data']['name']} » existe déjà"],
                        ];
                    }
                }

                if ($result['data'] === null) {
                    $rejected++;

                    foreach ($result['problems'] as $problem) {
                        $errors[] = ['line' => $row['line'], 'message' => $problem];
                    }

                    continue;
                }

                $this->create->__invoke($result['data']);
                $seen[mb_strtolower((string) $result['data']['name'])] = true;
                $imported++;
            }

            $this->audit->record('partners.partner.imported', null, null, [], [
                'imported' => $imported,
                'rejected' => $rejected,
            ]);

            return new ImportReport($imported, $rejected, $errors);
        });
    }

    /**
     * @return array{data: array<string, mixed>|null, problems: list<string>}
     */
    private function rowData(
        string $rawName,
        string $rawCustomer,
        string $rawSupplier,
        string $email,
        string $phone,
        string $taxNumber,
    ): array {
        $problems = [];

        $name = trim($rawName);

        if ($name === '') {
            $problems[] = 'le nom est obligatoire';
        } elseif (mb_strlen($name) > 255) {
            $problems[] = 'le nom dépasse 255 caractères';
        }

        $customer = $this->boolean($rawCustomer);
        $supplier = $this->boolean($rawSupplier);

        if ($customer === null) {
            $problems[] = 'is_customer doit valoir vrai ou faux';
        }

        if ($supplier === null) {
            $problems[] = 'is_supplier doit valoir vrai ou faux';
        }

        if ($customer === false && $supplier === false) {
            $problems[] = 'un partenaire doit être client et/ou fournisseur';
        }

        if ($email !== '' && filter_var($email, \FILTER_VALIDATE_EMAIL) === false) {
            $problems[] = "adresse e-mail invalide : {$email}";
        }

        if (mb_strlen($phone) > 50) {
            $problems[] = 'le téléphone dépasse 50 caractères';
        }

        if (mb_strlen($taxNumber) > 64) {
            $problems[] = 'le numéro fiscal dépasse 64 caractères';
        }

        if ($problems !== []) {
            return ['data' => null, 'problems' => $problems];
        }

        return [
            'data' => [
                'name' => $name,
                'is_customer' => $customer ?? false,
                'is_supplier' => $supplier ?? false,
                'email' => $email === '' ? null : $email,
                'phone' => $phone === '' ? null : $phone,
                'tax_number' => $taxNumber === '' ? null : $taxNumber,
            ],
            'problems' => [],
        ];
    }

    private function boolean(string $raw): ?bool
    {
        $value = mb_strtolower(trim($raw));

        if (in_array($value, self::TRUE_VALUES, true)) {
            return true;
        }

        if (in_array($value, self::FALSE_VALUES, true)) {
            return false;
        }

        return null;
    }

    /**
     * @return array<string, int> column name => position
     */
    private function header(string $line): array
    {
        $header = [];

        foreach (str_getcsv($line, escape: '') as $position => $cell) {
            $name = mb_strtolower(trim((string) $cell));

            if ($name !== '') {
                $header[$name] = $position;
            }
        }

        if (! array_key_exists('name', $header)) {
            throw PartnerInvalid::invalidHeader();
        }

        return $header;
    }

    private function stripBom(string $csv): string
    {
        return str_starts_with($csv, "\u{FEFF}") ? substr($csv, 3) : $csv;
    }
}
