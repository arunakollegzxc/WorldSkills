<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $table = 'events';

    public $timestamps = false;

    protected $guarded = [];

    public function organizer()
    {
        return $this->belongsTo(Organizer::class);
    }

    public function channels()
    {
        return $this->hasMany(Channel::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function registrations()
    {
        return $this->hasManyThrough(Registration::class, Ticket::class, 'event_id', 'ticket_id');
    }

    public function rooms()
    {
        return $this->hasManyThrough(Room::class, Channel::class);
    }

    public function sessions()
    {
        return Session::whereIn('room_id', $this->rooms()->select('rooms.id'));
    }
}
