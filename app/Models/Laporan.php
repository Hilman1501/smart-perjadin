<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Laporan extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'laporan';
    protected $primaryKey = '_id';

    protected $guarded = [];
}