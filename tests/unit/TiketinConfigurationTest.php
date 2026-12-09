<?php

use CodeIgniter\Test\CIUnitTestCase;

final class TiketinConfigurationTest extends CIUnitTestCase
{
    public function testStorefrontAndTransactionDefaults(): void
    {
        $app = config('App');
        self::assertSame('Asia/Jakarta', $app->appTimezone);
        self::assertSame('id', $app->defaultLocale);
        self::assertSame('IDR', config('Tiketin')->currency);
        self::assertSame(15, config('Tiketin')->bookingExpiryMinutes);
        self::assertFalse(config('Routing')->autoRoute);
        self::assertSame(['webhooks/payment'], config('Filters')->globals['before']['csrf']['except']);
    }
}
