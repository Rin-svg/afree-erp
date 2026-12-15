<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Support;

use InvalidArgumentException;

final class NotificationDigestPayload
{
/**
* @param array<string, scalar|null> $context
* @return array<string, mixed>
*/
public function build(
string $ruleCode,
string $recipientEmail,
string $message,
array $context = []
): array {
$cleanRule = trim($ruleCode);
$cleanEmail = trim($recipientEmail);
$cleanMessage = trim($message);

if ($cleanRule === '') {
throw new InvalidArgumentException('Notification rule code is required.');
}

if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
throw new InvalidArgumentException('Recipient email address is invalid.');
}

if ($cleanMessage === '') {
throw new InvalidArgumentException('Notification message cannot be empty.');
}

return [
'rule' => $cleanRule,
'recipient' => $cleanEmail,
'message' => $cleanMessage,
'context' => $context,
];
}
}

