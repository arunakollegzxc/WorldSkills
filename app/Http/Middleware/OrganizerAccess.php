<?php

namespace App\Http\Middleware;

use App\Models\Organizer;
use Closure;
use Illuminate\Http\Request;

class OrganizerAccess
{
    public function handle(Request $request, Closure $next)
    {
        $organizer = Organizer::find($request->session()->get('organizer_id'));
        if (! $organizer) {
            return redirect()->route('login');
        }
        view()->share('organizer', $organizer);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');

        return $response;
    }
}
