@extends('layout')
@section('content')
@php
$singular=substr($kind,0,-1);
@endphp
<h1 class="h2 pt-4 pb-3 border-bottom">{{ $item->exists?'Edit':'Create new' }} {{ $singular }}</h1>
@if(($kind==='rooms' && !$event->channels()->exists()) || ($kind==='sessions' && !$event->rooms()->exists()))<div class="alert alert-info">Create {{ $kind==='rooms'?'a channel':'a room' }} first in the <a href="/events/{{ $event->id }}">event overview</a>.</div>@else
<form class="editor" method="post" action="/events/{{ $event->id }}/{{ $kind }}{{ $item->exists?'/'.$item->id:'' }}">@csrf @if($item->exists) @method('PUT') @endif
@php
$fields=match($kind){'channels'=>['name'=>'text'],'rooms'=>['name'=>'text','channel_id'=>'select','capacity'=>'number'],'tickets'=>['name'=>'text','cost'=>'number','special_validity'=>'select','amount'=>'number','valid_until'=>'date'],'sessions'=>['title'=>'text','description'=>'textarea','speaker'=>'text','room_id'=>'select','start'=>'datetime-local','end'=>'datetime-local','type'=>'select','cost'=>'number']};
@endphp
@foreach($fields as $field=>$type)
@php
$value=old($field,$item->$field);
if($kind==='tickets') {$v=$item->special_validity; $value=old($field,match($field){'special_validity'=>$v['type']??'','amount'=>$v['amount']??'','valid_until'=>$v['date']??'',default=>$item->$field});}
if($type==='datetime-local' && $value)$value=str_replace(' ','T',substr($value,0,16));
$options=match($field){'channel_id'=>$event->channels()->pluck('name','id')->all(),'room_id'=>$event->rooms()->pluck('rooms.name','rooms.id')->all(),'type'=>['talk'=>'Talk','workshop'=>'Workshop'],'special_validity'=>[''=>'None','date'=>'Purchaseable till date','amount'=>'Limited amount'],default=>[]};
@endphp
<div class="form-group" @if(in_array($field,['amount','valid_until'])) data-rule="{{ $field==='amount'?'amount':'date' }}" @endif><label for="{{ $field }}">{{ match($field){'channel_id'=>'Channel','room_id'=>'Room','special_validity'=>'Special validity','valid_until'=>'Tickets can be sold until','amount'=>'Maximum amount of tickets to be sold',default=>ucfirst($field)} }}</label>
@if($type==='select')<select class="form-control" id="{{ $field }}" name="{{ $field }}">@foreach($options as $key=>$label)<option value="{{ $key }}" @selected((string)$value===(string)$key)>{{ $label }}</option>@endforeach</select>
@elseif($type==='textarea')<textarea class="form-control" id="{{ $field }}" name="{{ $field }}" required rows="4">{{ $value }}</textarea>
@else<input class="form-control" id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value }}" @if($type==='number') min="{{ in_array($field,['capacity','amount'])?1:0 }}" step="{{ $field==='cost'?'0.01':1 }}" @endif @if(!in_array($field,['cost','amount','valid_until']) || ($field==='cost' && $kind==='tickets')) required @endif>@endif
@error($field)<small class="text-danger">{{ $message }}</small>@enderror</div>@endforeach
<button class="btn btn-primary">Save {{ $singular }}</button> <a class="btn btn-outline-secondary" href="/events/{{ $event->id }}">Cancel</a></form>@endif
@endsection
@push('scripts')<script>const validity=document.getElementById('special_validity');if(validity){const update=()=>document.querySelectorAll('[data-rule]').forEach(el=>{el.hidden=el.dataset.rule!==validity.value;el.querySelector('input').disabled=el.hidden;el.querySelector('input').required=!el.hidden});validity.addEventListener('change',update);update()}</script>@endpush
