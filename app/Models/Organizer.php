<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organizer extends Model
{
    protected $table = 'organizers';

    public $timestamps = false;

    protected $guarded = [];

    public function events()
    {
        return $this->hasMany(Event::class);
    }
}
