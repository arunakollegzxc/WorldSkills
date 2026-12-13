<?php

namespace App\Http\Controllers;

use App\Models\Attendee;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Session;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendeeApiController extends Controller
{
    private function fail(string $message, int $status = 401)
    {
        abort(response()->json(['message' => $message], $status));
    }

    private function attendee(Request $r, string $message = 'User not logged in'): Attendee
    {
        $token = $r->query('token') ?? $r->bearerToken();
        if (! is_string($token) || ! preg_match('/^[a-f0-9]{32}$/', $token)) {
            $this->fail($message);
        }

        return Attendee::where('login_token', $token)->first() ?? $this->fail($message);
    }

    private function event(string $organizer, string $event): Event
    {
        $o = Organizer::where('slug', $organizer)->first() ?? $this->fail('Organizer not found', 404);

        return $o->events()->where('slug', $event)->first() ?? $this->fail('Event not found', 404);
    }

    private function summary(Event $e): array
    {
        return ['id' => $e->id, 'name' => $e->name, 'slug' => $e->slug, 'date' => $e->date, 'organizer' => $e->organizer->only('id', 'name', 'slug')];
    }

    public function events()
    {
        return response()->json(['events' => Event::with('organizer')->where('date', '>=', today()->toDateString())->orderBy('date')->orderBy('id')->get()->map(fn ($e) => $this->summary($e))]);
    }

    public function detail($organizer, $event)
    {
        $e = $this->event($organizer, $event);
        $e->load('channels.rooms.sessions', 'tickets');

        return response()->json(array_merge($e->only('id', 'name', 'slug', 'date'), [
            'channels' => $e->channels->map(fn ($c) => array_merge($c->only('id', 'name'), ['rooms' => $c->rooms->map(fn ($r) => array_merge($r->only('id', 'name'), ['sessions' => $r->sessions->sortBy('start')->values()->map(fn ($s) => $s->only('id', 'title', 'description', 'speaker', 'start', 'end', 'type', 'cost'))]))])),
            'tickets' => $e->tickets->map(fn ($t) => array_merge($t->only('id', 'name', 'cost'), ['description' => $t->description(), 'available' => $t->available()]))]));
    }

    public function login(Request $r)
    {
        $a = Attendee::where('lastname', $r->input('lastname'))->where('registration_code', $r->input('registration_code'))->first();
        if (! $a || ! $r->filled('lastname') || ! $r->filled('registration_code')) {
            $this->fail('Invalid login');
        }
        $a->login_token = md5($a->username);
        $a->save();

        return response()->json(array_merge($a->only('firstname', 'lastname', 'username', 'email'), ['token' => $a->login_token]));
    }

    public function logout(Request $r)
    {
        $a = $this->attendee($r, 'Invalid token');
        $a->login_token = null;
        $a->save();

        return response()->json(['message' => 'Logout success']);
    }

    public function register(Request $r, $organizer, $event)
    {
        $a = $this->attendee($r);
        $e = $this->event($organizer, $event);
        $d = $r->validate(['ticket_id' => 'required|integer', 'session_ids' => 'sometimes|array', 'session_ids.*' => 'integer|distinct']);
        DB::transaction(function () use ($a, $e, $d) {
            // All purchases for an event use the same row lock: duplicate and last-ticket checks are atomic.
            Event::whereKey($e->id)->lockForUpdate()->first();
            if ($e->registrations()->where('attendee_id', $a->id)->exists()) {
                $this->fail('User already registered');
            }
            $ticket = $e->tickets()->find($d['ticket_id']);
            if (! $ticket || ! $ticket->available()) {
                $this->fail('Ticket is no longer available');
            }
            $ids = $d['session_ids'] ?? [];
            $sessions = $e->sessions()->whereIn('id', $ids)->where('type', 'workshop')->get();
            if ($sessions->count() !== count($ids)) {
                $this->fail('Invalid session selection', 422);
            }
            $registration = Registration::create(['attendee_id' => $a->id, 'ticket_id' => $ticket->id, 'registration_time' => now()]);
            $registration->sessions()->attach($ids);
        });

        return response()->json(['message' => 'Registration successful']);
    }

    public function registrations(Request $r)
    {
        $a = $this->attendee($r);

        return response()->json(['registrations' => $a->registrations()->with('ticket.event.organizer', 'sessions')->orderBy('id')->get()->map(fn ($reg) => ['event' => $this->summary($reg->ticket->event), 'session_ids' => $reg->sessions->sortBy('id')->pluck('id')->values()])]);
    }

    public function eventRating(Request $r, $organizer, $event)
    {
        $a = $this->attendee($r);
        $e = $this->event($organizer, $event);
        if ($e->date > today()->toDateString() || ! $e->registrations()->where('attendee_id', $a->id)->exists()) {
            $this->fail('Event was not attended', 403);
        }
        $d = $r->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:5000']);
        DB::table('event_ratings')->updateOrInsert(['attendee_id' => $a->id, 'event_id' => $e->id], ['rating' => $d['rating'], 'comment' => $d['comment'] ?? null, 'rated_at' => now()]);

        return response()->json(['message' => 'Rating saved']);
    }

    public function sessionRating(Request $r, $session)
    {
        $a = $this->attendee($r);
        $s = Session::findOrFail($session);
        $e = $s->room->channel->event;
        $registration = $e->registrations()->where('attendee_id', $a->id)->first();
        if (! $registration || now()->lt($s->end) || ($s->type === 'workshop' && ! $registration->sessions()->where('sessions.id', $s->id)->exists())) {
            $this->fail('Session was not attended', 403);
        }
        $d = $r->validate(['rating' => 'required|integer|between:1,5']);
        DB::table('session_ratings')->updateOrInsert(['attendee_id' => $a->id, 'session_id' => $s->id], ['rating' => $d['rating'], 'rated_at' => now()]);

        return response()->json(['message' => 'Rating saved']);
    }
}
