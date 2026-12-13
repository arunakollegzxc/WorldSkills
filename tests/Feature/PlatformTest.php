<?php

use App\Models\Attendee;
use App\Models\Event;
use App\Models\Session;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed();
});
function organizerSession($test, $id = 1)
{
    return $test->withSession(['organizer_id' => $id]);
}
function loginAttendee($test)
{
    return $test->postJson('/api/v1/login', ['lastname' => 'Yakovich', 'registration_code' => '35DGZX'])->assertOk()->json('token');
}
function futureEvent()
{
    return Event::create(['organizer_id' => 1, 'name' => 'Future Conference', 'slug' => 'future', 'date' => now()->addDays(5)->toDateString()]);
}
it('imports every original entity without losing data', function () {
    expect(DB::table('attendees')->count())->toBe(200);
    expect(DB::table('registrations')->count())->toBe(702);
    expect(DB::table('sessions')->count())->toBe(42);
});
it('requires organizer authentication', function () {
    $this->get('/events')->assertRedirect('/login');
});
it('logs in both demo organizers and rejects attendee credentials', function () {
    foreach ([1, 2] as $id) {
        $this->post('/login', ['email' => "demo{$id}@worldskills.org", 'password' => "demopass{$id}"])->assertRedirect('/events')->assertSessionHas('organizer_id', $id);
        $this->post('/logout')->assertRedirect('/login');
    }
    $this->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'wrong'])->assertSessionHasErrors(['email' => 'Email or password not correct']);
    $this->post('/login', ['email' => 'hyakovich0@va.gov', 'password' => '35DGZX'])->assertSessionHasErrors();
});
it('lists only owned events and renders the templates', function () {
    organizerSession($this)->get('/events')->assertOk()->assertSee('WorldSkills Conference 2019')->assertDontSee('Vuejs Amsterdam');
    foreach (['/events/1', '/events/1/edit', '/events/create', '/events/1/reports', '/events/1/tickets/create', '/events/1/channels/create', '/events/1/rooms/create', '/events/1/sessions/create', '/events/1/sessions/1/edit'] as $url) {
        $this->get($url)->assertOk();
    }
});
it('blocks reads and writes across tenants including nested identifiers', function () {
    organizerSession($this)->get('/events/4')->assertNotFound();
    $this->put('/events/4', ['name' => 'Hacked'])->assertNotFound();
    $this->get('/events/1/sessions/24/edit')->assertNotFound();
    $this->post('/events/1/rooms', ['name' => 'Room', 'channel_id' => 10, 'capacity' => 30])->assertSessionHasErrors('channel_id');
});
it('creates and updates events and scopes unique slugs by organizer', function () {
    organizerSession($this)->post('/events', ['name' => 'Test', 'slug' => 'test', 'date' => '2030-01-01'])->assertRedirect();
    $e = Event::where('slug', 'test')->firstOrFail();
    $this->put('/events/'.$e->id, ['name' => 'Updated', 'slug' => 'test', 'date' => '2030-01-02'])->assertSessionHas('success', 'Event successfully updated');
    $this->post('/events', ['name' => 'Duplicate', 'slug' => 'test', 'date' => '2030-01-01'])->assertSessionHasErrors(['slug' => 'Slug is already used']);
    $this->post('/events', ['name' => 'Invalid', 'slug' => 'UPPER CASE', 'date' => '2030-01-01'])->assertSessionHasErrors('slug');
    organizerSession($this, 2)->post('/events', ['name' => 'Allowed', 'slug' => 'test', 'date' => '2030-01-01'])->assertSessionHasNoErrors();
});
it('creates and updates channels rooms and tickets', function () {
    organizerSession($this)->post('/events/1/channels', ['name' => 'New channel'])->assertSessionHas('success', 'Channel successfully created');
    $c = DB::table('channels')->where('name', 'New channel')->first();
    $this->put('/events/1/channels/'.$c->id, ['name' => 'Renamed'])->assertSessionHasNoErrors();
    $this->post('/events/1/rooms', ['name' => 'New room', 'channel_id' => $c->id, 'capacity' => 25])->assertSessionHas('success', 'Room successfully created');
    $this->post('/events/1/tickets', ['name' => 'Limited', 'cost' => '99.50', 'special_validity' => 'amount', 'amount' => 2])->assertSessionHas('success', 'Ticket successfully created');
    expect(Ticket::where('name', 'Limited')->first()->special_validity)->toBe(['type' => 'amount', 'amount' => 2]);
});
it('rejects room conflicts but allows adjacent sessions', function () {
    $d = ['title' => 'Overlap', 'description' => 'Description', 'speaker' => 'Speaker', 'room_id' => 1, 'start' => '2019-09-23 09:30:00', 'end' => '2019-09-23 09:50:00', 'type' => 'talk'];
    organizerSession($this)->post('/events/1/sessions', $d)->assertSessionHasErrors(['room_id' => 'Room already booked during this time']);
    $d['start'] = '2019-09-23 07:00:00';
    $d['end'] = '2019-09-23 09:00:00';
    $this->post('/events/1/sessions', $d)->assertSessionHas('success', 'Session successfully created');
    $s = Session::where('title', 'Overlap')->first();
    $this->put('/events/1/sessions/'.$s->id, $d)->assertSessionHas('success', 'Session successfully updated');
});
it('ends organizer sessions and sends no-store headers', function () {
    organizerSession($this)->get('/events')->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');
    $this->post('/logout')->assertRedirect('/login');
    $this->get('/events')->assertRedirect('/login');
});
it('lists upcoming events in ascending date order and excludes past data', function () {
    futureEvent();
    Event::create(['organizer_id' => 2, 'name' => 'Tomorrow', 'slug' => 'tomorrow', 'date' => now()->addDay()->toDateString()]);
    $this->getJson('/api/v1/events')->assertOk()->assertJsonCount(2, 'events')->assertJsonPath('events.0.name', 'Tomorrow')->assertJsonStructure(['events' => [['organizer' => ['id', 'name', 'slug']]]]);
});
it('returns full event details and exact missing resource messages', function () {
    $this->getJson('/api/v1/organizers/demo1/events/wsc-2019')->assertOk()->assertJsonPath('channels.0.rooms.0.sessions.0.cost', null)->assertJsonPath('tickets.0.description', null)->assertJsonPath('tickets.1.description', 'Available until June 1, 2019')->assertJsonPath('tickets.2.description', '50 tickets available');
    $this->getJson('/api/v1/organizers/missing/events/nope')->assertNotFound()->assertExactJson(['message' => 'Organizer not found']);
    $this->getJson('/api/v1/organizers/demo2/events/wsc-2019')->assertNotFound()->assertExactJson(['message' => 'Event not found']);
});
it('authenticates attendees and revokes their tokens on logout', function () {
    $this->postJson('/api/v1/login', ['lastname' => 'Wrong', 'registration_code' => 'invalid'])->assertUnauthorized()->assertExactJson(['message' => 'Invalid login']);
    $token = loginAttendee($this);
    expect($token)->toBe(md5('attendee1'));
    $this->getJson('/api/v1/registrations?token='.$token)->assertOk()->assertJsonStructure(['registrations']);
    $this->postJson('/api/v1/logout?token='.$token)->assertOk()->assertExactJson(['message' => 'Logout success']);
    $this->getJson('/api/v1/registrations?token='.$token)->assertUnauthorized();
    $this->postJson('/api/v1/logout?token='.$token)->assertUnauthorized()->assertExactJson(['message' => 'Invalid token']);
});
it('checks ticket limits and prevents duplicate registration', function () {
    $e = futureEvent();
    $t = $e->tickets()->create(['name' => 'One place', 'cost' => 10, 'special_validity' => ['type' => 'amount', 'amount' => 1]]);
    $token = loginAttendee($this);
    $url = '/api/v1/organizers/demo1/events/future/registration?token='.$token;
    $this->postJson($url, ['ticket_id' => $t->id])->assertOk()->assertExactJson(['message' => 'Registration successful']);
    $this->postJson($url, ['ticket_id' => $t->id])->assertUnauthorized()->assertExactJson(['message' => 'User already registered']);
    $other = Attendee::find(2);
    $other->update(['login_token' => md5($other->username)]);
    $this->postJson('/api/v1/organizers/demo1/events/future/registration?token='.$other->login_token, ['ticket_id' => $t->id])->assertUnauthorized()->assertExactJson(['message' => 'Ticket is no longer available']);
});
it('rejects expired foreign tickets and invalid workshop selection atomically', function () {
    $e = futureEvent();
    $t = $e->tickets()->create(['name' => 'Expired', 'cost' => 0, 'special_validity' => ['type' => 'date', 'date' => now()->subDay()->toDateString()]]);
    $token = loginAttendee($this);
    $url = '/api/v1/organizers/demo1/events/future/registration?token='.$token;
    $this->postJson($url, ['ticket_id' => $t->id])->assertUnauthorized();
    $this->postJson($url, ['ticket_id' => 1])->assertUnauthorized();
    $t->update(['special_validity' => null]);
    $this->postJson($url, ['ticket_id' => $t->id, 'session_ids' => [6]])->assertUnprocessable();
    expect($e->registrations()->count())->toBe(0);
    $this->postJson('/api/v1/organizers/demo1/events/future/registration', ['ticket_id' => $t->id])->assertUnauthorized()->assertExactJson(['message' => 'User not logged in']);
});
it('registers only selected workshops and returns ordered registrations', function () {
    $e = futureEvent();
    $c = $e->channels()->create(['name' => 'Channel']);
    $room = $c->rooms()->create(['name' => 'Room', 'capacity' => 10]);
    $s = $room->sessions()->create(['title' => 'Workshop', 'description' => 'Practice', 'speaker' => 'Teacher', 'start' => $e->date.' 09:00:00', 'end' => $e->date.' 10:00:00', 'type' => 'workshop', 'cost' => 20]);
    $t = $e->tickets()->create(['name' => 'Standard', 'cost' => 50]);
    $token = loginAttendee($this);
    $this->postJson('/api/v1/organizers/demo1/events/future/registration?token='.$token, ['ticket_id' => $t->id, 'session_ids' => [$s->id]])->assertOk();
    $response = $this->getJson('/api/v1/registrations?token='.$token)->assertOk()->json('registrations');
    expect(end($response)['session_ids'])->toBe([$s->id]);
});
it('stores normalized ratings only for attended past events and sessions', function () {
    $token = loginAttendee($this);
    $reg = \App\Models\Registration::create(['attendee_id' => 1, 'ticket_id' => 1, 'registration_time' => now()]);
    $e = $reg->ticket->event;
    $url = '/api/v1/organizers/'.$e->organizer->slug.'/events/'.$e->slug.'/ratings?token='.$token;
    $this->postJson($url, ['rating' => 6])->assertUnprocessable();
    $this->postJson($url, ['rating' => 4, 'comment' => 'Good event'])->assertOk();
    $this->postJson($url, ['rating' => 5, 'comment' => 'Updated'])->assertOk();
    expect(DB::table('event_ratings')->count())->toBe(1);
    $s = $e->sessions()->where('type', 'talk')->first();
    $this->postJson('/api/v1/sessions/'.$s->id.'/ratings?token='.$token, ['rating' => 5])->assertOk();
    $future = futureEvent();
    $this->postJson('/api/v1/organizers/demo1/events/future/ratings?token='.$token, ['rating' => 5])->assertForbidden();
});
