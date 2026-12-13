<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Room;
use App\Models\Session;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizerController extends Controller
{
    private function owner(Request $r): Organizer
    {
        return Organizer::findOrFail($r->session()->get('organizer_id'));
    }

    private function event(Request $r, $id): Event
    {
        return $this->owner($r)->events()->findOrFail($id);
    }

    public function index(Request $r)
    {
        $events = $this->owner($r)->events()->withCount('registrations')->orderBy('date')->get();

        return view('events.index', compact('events'));
    }

    public function show(Request $r, $event)
    {
        $event = $this->event($r, $event);
        $event->load('tickets', 'channels.rooms.sessions');

        return view('events.show', compact('event'));
    }

    public function eventForm(Request $r, $event = null)
    {
        $event = $event ? $this->event($r, $event) : null;

        return view('events.form', compact('event'));
    }

    public function saveEvent(Request $r, $event = null)
    {
        $model = $event ? $this->event($r, $event) : new Event;
        DB::transaction(function () use ($r, $model) {
            // Serialize slug checks per organizer without changing the supplied schema.
            Organizer::whereKey($this->owner($r)->id)->lockForUpdate()->first();
            $data = $r->validate(['name' => 'required|string|max:45', 'date' => 'required|date_format:Y-m-d', 'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:45', Rule::unique('events')->where('organizer_id', $this->owner($r)->id)->ignore($model->id)]], ['slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'", 'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'", 'slug.unique' => 'Slug is already used']);
            $model->fill($data);
            $model->organizer_id = $this->owner($r)->id;
            $model->save();
        });

        return redirect('/events/'.$model->id)->with('success', 'Event successfully '.($event ? 'updated' : 'created'));
    }

    private function related(Event $event, string $kind, $id = null)
    {
        $q = match ($kind) {
            'channels' => $event->channels(),'rooms' => $event->rooms(),'sessions' => $event->sessions(),'tickets' => $event->tickets(),default => abort(404)
        };

        return $id ? $q->findOrFail($id) : new (match ($kind) {
            'channels' => Channel::class,'rooms' => Room::class,'sessions' => Session::class,'tickets' => Ticket::class
        });
    }

    public function resourceForm(Request $r, $event, $kind, $id = null)
    {
        $event = $this->event($r, $event);
        $item = $this->related($event, $kind, $id);

        return view('resources.form', compact('event', 'kind', 'item'));
    }

    public function saveResource(Request $r, $event, $kind, $id = null)
    {
        $event = $this->event($r, $event);
        $item = $this->related($event, $kind, $id);
        DB::transaction(function () use ($r, $event, $kind, $item) {
            Event::whereKey($event->id)->lockForUpdate()->first();
            $rules = match ($kind) {
                'channels' => ['name' => 'required|string|max:45'],
                'rooms' => ['name' => 'required|string|max:45', 'capacity' => 'required|integer|min:1', 'channel_id' => ['required', 'integer', Rule::in($event->channels()->pluck('id')->all())]],
                'tickets' => ['name' => 'required|string|max:45', 'cost' => 'required|numeric|min:0|max:9999999.99', 'special_validity' => 'nullable|in:date,amount', 'amount' => 'required_if:special_validity,amount|nullable|integer|min:1', 'valid_until' => 'required_if:special_validity,date|nullable|date_format:Y-m-d'],
                'sessions' => ['title' => 'required|string|max:255', 'description' => 'required|string', 'speaker' => 'required|string|max:45', 'room_id' => ['required', 'integer', Rule::in($event->rooms()->pluck('rooms.id')->all())], 'start' => 'required|date', 'end' => 'required|date|after:start', 'type' => 'required|in:talk,workshop', 'cost' => 'nullable|numeric|min:0|max:9999999.99'],
            };
            $d = $r->validate($rules);
            if ($kind === 'sessions') {
                $d['start'] = \Carbon\Carbon::parse($d['start'])->format('Y-m-d H:i:s');
                $d['end'] = \Carbon\Carbon::parse($d['end'])->format('Y-m-d H:i:s');
                if (substr($d['start'], 0, 10) !== $event->date || substr($d['end'], 0, 10) !== $event->date) {
                    throw ValidationException::withMessages(['start' => 'Session must take place on the event date']);
                }
                if (Session::where('room_id', $d['room_id'])->when($item->exists, fn ($q) => $q->where('id', '!=', $item->id))->where('start', '<', $d['end'])->where('end', '>', $d['start'])->exists()) {
                    throw ValidationException::withMessages(['room_id' => 'Room already booked during this time']);
                }
                $d['cost'] = $d['type'] === 'talk' ? null : ($d['cost'] ?? null);
            }
            if ($kind === 'tickets') {
                $d['special_validity'] = match ($d['special_validity'] ?? null) {
                    'date' => ['type' => 'date', 'date' => $d['valid_until']],'amount' => ['type' => 'amount', 'amount' => (int) $d['amount']],default => null
                };
                unset($d['amount'],$d['valid_until']);
            }
            if (in_array($kind, ['channels', 'tickets'])) {
                $d['event_id'] = $event->id;
            }
            $item->fill($d)->save();
        });
        $label = match ($kind) {
            'channels' => 'Channel','rooms' => 'Room','sessions' => 'Session','tickets' => 'Ticket'
        };

        return redirect('/events/'.$event->id)->with('success', $label.' successfully '.($id ? 'updated' : 'created'));
    }

    public function report(Request $r, $event)
    {
        $event = $this->event($r, $event);
        $total = $event->registrations()->count();
        $rows = $event->sessions()->with('room.channel')->orderBy('start')->get()->map(fn ($s) => ['title' => $s->title, 'room' => $s->room->name, 'capacity' => $s->room->capacity, 'participants' => $s->type === 'talk' ? $total : $s->registrations()->count()]);

        return view('reports.index', compact('event', 'rows'));
    }
}
