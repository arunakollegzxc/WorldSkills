<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/dump.json'), true);
        DB::transaction(function () use ($data) {
            foreach (['organizers', 'attendees', 'events', 'channels', 'rooms', 'event_tickets', 'sessions', 'registrations', 'session_registrations'] as $table) {
                foreach (array_chunk($data[$table], 50) as $rows) {
                    DB::table($table)->insertOrIgnore($rows);
                }
            }
            foreach ([1, 2] as $id) {
                DB::table('organizers')->where('id', $id)->update(['email' => "demo{$id}@worldskills.org", 'password_hash' => Hash::make("demopass{$id}")]);
            }
        });
    }
}
