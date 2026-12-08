@extends('layouts.canvas')

@section('title', $process->name)

@section('scripts')
    @vite('resources/js/process-editor/main.jsx')
@endsection

@section('content')
    <div
        id="process-editor"
        data-state="{{ json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
        data-endpoints="{{ json_encode($endpoints, JSON_THROW_ON_ERROR) }}"
    ></div>
@endsection
