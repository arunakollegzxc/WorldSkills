<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        $sql = file_get_contents(database_path('schema/'.($driver === 'sqlite' ? 'sqlite' : 'mysql').'.sql'));
        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }
        DB::unprepared($sql);
        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
        foreach (['event_ratings' => ['event_id', 'events'], 'session_ratings' => ['session_id', 'sessions']] as $table => [$column,$parent]) {
            Schema::create($table, function ($t) use ($column, $parent) {
                $t->increments('id');
                $t->integer('attendee_id');
                $t->integer($column);
                $t->unsignedTinyInteger('rating');
                if ($column === 'event_id') {
                    $t->text('comment')->nullable();
                }
                $t->dateTime('rated_at');
                $t->unique(['attendee_id', $column]);
                $t->foreign('attendee_id')->references('id')->on('attendees');
                $t->foreign($column)->references('id')->on($parent);
            });
            // Enforce the 1..5 domain at the database layer as well as at the API boundary.
            if ($driver === 'sqlite') {
                foreach (['INSERT', 'UPDATE'] as $action) {
                    DB::unprepared("CREATE TRIGGER {$table}_".strtolower($action)." BEFORE {$action} ON {$table} WHEN NEW.rating < 1 OR NEW.rating > 5 BEGIN SELECT RAISE(ABORT, 'Rating must be between 1 and 5'); END;");
                }
            } else {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_range CHECK (rating BETWEEN 1 AND 5)");
            }
        }
    }

    public function down(): void
    {
        foreach (['session_ratings', 'event_ratings', 'session_registrations', 'registrations', 'sessions', 'rooms', 'event_tickets', 'channels', 'events', 'organizers', 'attendees'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
