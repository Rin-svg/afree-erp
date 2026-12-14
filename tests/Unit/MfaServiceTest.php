<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Security\MfaService;
use PHPUnit\Framework\TestCase;

final class MfaServiceTest extends TestCase
{
    public function test_totp_matches_the_rfc_6238_sha1_vector(): void
    {
        $service = new MfaService;
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', $service->codeAt($secret, 59));
        $this->assertTrue($service->verifyTotp($secret, '287082', 59));
        $this->assertFalse($service->verifyTotp($secret, '287083', 59));
    }

    public function test_generated_secrets_are_valid_totp_keys(): void
    {
        $service = new MfaService;
        $secret = $service->generateSecret();

        $this->assertSame(32, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
        $this->assertSame(6, strlen($service->codeAt($secret, time())));
    }
}
