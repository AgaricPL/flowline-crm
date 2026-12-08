@extends('layouts.canvas')

@section('title', $customer->name)

@section('scripts')
    @vite('resources/js/flow.jsx')
@endsection

@section('content')
    <div id="flow-root" data-graph="{{ $graph }}"></div>
@endsection
