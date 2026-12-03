<?php

namespace Tests\Support;

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

abstract class StageOneDatabaseCase extends CIUnitTestCase
{
    private static bool $migrated = false;

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('testing', ENVIRONMENT);
        self::assertSame('tests', config(Database::class)->defaultGroup);
        $this->db = Database::connect('tests');
        self::assertSame('db_tiketin_landing_test', $this->db->query('SELECT DATABASE() AS name')->getRow()->name);

        if (! self::$migrated) {
            $runner = Services::migrations(null, $this->db, false)->setNamespace('App');
            self::assertTrue($runner->latest('tests'));
            self::$migrated = true;
        }

        $this->db->resetTransStatus();
        $this->db->transBegin();
        $this->seedDemo();
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $this->db->transRollback();
        }
        parent::tearDown();
    }

    protected function seedDemo(): void
    {
        Database::seeder('tests')->setSilent(true)->call(DatabaseSeeder::class);
    }

    protected function event(string $slug = 'gema-panggung-surabaya'): array
    {
        return $this->db->table('events')->getWhere(['slug' => $slug])->getRowArray();
    }
}
