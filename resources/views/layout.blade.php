<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title', 'Event Platform') · WorldSkills</title><link href="{{ asset('assets/css/bootstrap.css') }}" rel="stylesheet"><link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet"><link href="{{ asset('assets/css/platform.css') }}" rel="stylesheet"></head>
<body>
<nav class="navbar navbar-dark fixed-top bg-dark flex-md-nowrap p-0 shadow"><a class="navbar-brand col-sm-3 col-md-2 mr-0" href="/events">Event Platform</a><span class="navbar-organizer w-100">{{ $organizer->name ?? 'WorldSkills' }}</span>@isset($organizer)<form method="post" action="/logout" class="px-3">@csrf<button class="btn btn-link text-nowrap text-light">Sign out</button></form>@endisset</nav>
<div class="container-fluid"><div class="row">
@isset($organizer)<nav class="col-md-2 d-none d-md-block bg-light sidebar"><div class="sidebar-sticky"><ul class="nav flex-column"><li><a class="nav-link" href="/events">Manage Events</a></li></ul>@if(isset($event) && $event)<h6 class="sidebar-heading px-3 mt-4 text-muted">{{ $event->name }}</h6><a class="nav-link" href="/events/{{ $event->id }}">Overview</a><h6 class="sidebar-heading px-3 mt-4 text-muted">Reports</h6><a class="nav-link" href="/events/{{ $event->id }}/reports">Room capacity</a>@endif</div></nav>@endisset
<main class="{{ isset($organizer) ? 'col-md-9 ml-sm-auto col-lg-10' : 'col-md-6 mx-auto' }} px-4">
@isset($organizer)<div class="d-md-none py-3"><a href="/events">Manage Events</a>@if(isset($event) && $event) · <a href="/events/{{ $event->id }}">Overview</a> · <a href="/events/{{ $event->id }}/reports">Room capacity</a>@endif</div>@endisset
@if(session('success'))<div class="alert alert-success mt-3" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger mt-3" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')</main></div></div>
<script>window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});</script>
@stack('scripts')</body></html>
