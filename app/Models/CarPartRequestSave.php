<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarPartRequestSave extends Model
{
    protected $table = 'car_part_request_saves';

    protected $fillable = ['car_part_request_id', 'user_id'];
}
