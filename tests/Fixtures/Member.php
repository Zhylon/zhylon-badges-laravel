<?php

namespace Zhylon\BadgesLaravel\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Member extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function scopeVerified(Builder $query): void
    {
        $query->where('verified', true);
    }
}
