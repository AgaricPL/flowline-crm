@extends('layouts.canvas')

@section('title', 'Processes')

@section('scripts')
    @vite('resources/js/process-upload.js')
@endsection

@section('content')
    <section class="process-upload">
        <h1>Processes</h1>
        <form data-process-upload method="POST" action="{{ route('processes.store') }}" enctype="multipart/form-data">
            @csrf
            <label>
                Process file
                <input type="file" name="file" accept=".yaml,.yml,.json">
            </label>
            <button type="submit">Upload</button>
            <div data-upload-errors></div>
        </form>
        <ul>
            @foreach ($processes as $process)
                <li>
                    <a href="{{ route('processes.edit', $process) }}">{{ $process->name }}</a>
                    <span>{{ $process->original_format->value }}</span>
                    <time>{{ $process->updated_at?->toDateTimeString() }}</time>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
