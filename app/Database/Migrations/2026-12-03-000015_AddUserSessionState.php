<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddUserSessionState extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'session_version' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', ['session_version', 'last_login_at']);
    }
}
