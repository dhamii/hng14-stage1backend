<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Profile extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'gender',
        'gender_probability',
        'sample_size',
        'age',
        'age_group',
        'country_id',
        'country_probability',
    ];

    protected $casts = [
        'gender_probability' => 'float',
        'country_probability' => 'float',
        'sample_size' => 'integer',
        'age' => 'integer',
    ];

    public function getKeyType()
    {
        return 'string';
    }

    public $incrementing = false;
}
