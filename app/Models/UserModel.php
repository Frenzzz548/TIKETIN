<?php

namespace App\Models;

use CodeIgniter\Model;

final class UserModel extends Model
{
    protected $table = 'users';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'role_id', 'name', 'email', 'password', 'phone', 'status', 'last_login_at',
    ];
}
