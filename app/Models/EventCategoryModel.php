<?php

namespace App\Models;

use CodeIgniter\Model;

final class EventCategoryModel extends Model
{
    protected $table = 'event_categories';
    protected $returnType = 'array';
    protected $allowedFields = [
        'category_name', 'slug', 'description',
    ];
}
