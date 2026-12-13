<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendee extends Model
{
    protected $table = 'attendees';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['registration_code', 'login_token'];

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }
}
