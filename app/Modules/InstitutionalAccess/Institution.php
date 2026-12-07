<?php

namespace App\Modules\InstitutionalAccess;

use Illuminate\Database\Eloquent\Model;

final class Institution extends Model
{
    protected $fillable = ['code', 'name'];
}
