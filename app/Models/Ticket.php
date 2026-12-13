<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $table = 'event_tickets';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['cost' => 'float', 'special_validity' => 'array'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function description(): ?string
    {
        $v = $this->special_validity;

        return match ($v['type'] ?? null) {
            'date' => 'Available until '.\Carbon\Carbon::parse($v['date'])->format('F j, Y'),'amount' => $v['amount'].' tickets available',default => null
        };
    }

    public function available(): bool
    {
        $v = $this->special_validity;

        return match ($v['type'] ?? null) {
            'date' => now()->lte(\Carbon\Carbon::parse($v['date'])->endOfDay()),'amount' => $this->registrations()->count() < (int) $v['amount'],default => true
        };
    }
}
