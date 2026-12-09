<?php

use App\Services\Accounts;
use Tests\Support\StageOneDatabaseCase;

final class StageSevenSecurityTest extends StageOneDatabaseCase
{
    public function testLoginRateLimiterRejectsNinthAttemptForSameClient(): void
    {
        $octets = unpack('C3', random_bytes(3));
        $client = '10.' . implode('.', $octets);
        $accounts = new Accounts();

        for ($attempt = 0; $attempt < 8; $attempt++) {
            self::assertNull($accounts->login('missing@example.test', 'incorrect-test-password', $client));
        }

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Terlalu banyak percobaan');
        $accounts->login('missing@example.test', 'incorrect-test-password', $client);
    }
}
