<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Support;

use InvalidArgumentException;

final class CsvExportFormatter
{
private const UTF8_BOM = "\xEF\xBB\xBF";

/**
* @param list<string> $headers
* @param list<list<scalar|null>> $rows
*/
public function format(array $headers, array $rows, string $delimiter = ';'): string
{
if (strlen($delimiter) !== 1) {
throw new InvalidArgumentException('CSV delimiter must be a single character.');
}

$handle = fopen('php://temp', 'r+');
if ($handle === false) {
throw new InvalidArgumentException('Unable to open temporary stream for CSV export.');
}

fwrite($handle, self::UTF8_BOM);
fputcsv($handle, $headers, $delimiter, '"', '\\');

foreach ($rows as $row) {
fputcsv($handle, $row, $delimiter, '"', '\\');
}

rewind($handle);
$content = stream_get_contents($handle);
fclose($handle);

return $content === false ? self::UTF8_BOM : $content;
}
}
