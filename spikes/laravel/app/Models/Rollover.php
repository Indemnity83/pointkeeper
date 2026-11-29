<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rollover extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'household_date';

    protected $keyType = 'string';

    protected $guarded = [];
}
