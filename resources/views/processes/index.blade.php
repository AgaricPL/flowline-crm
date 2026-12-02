@extends('layouts.canvas')

@section('title', 'Processes')

@section('scripts')
    @vite('resources/js/process-upload.js')
@endsection

@section('content')
    <section class="page" data-process-upload>
        <header class="page__head">
            <h1>Processes</h1>
            <div class="page__actions">
                <form method="POST" action="{{ route('processes.blank') }}">
                    @csrf
                    <button class="btn btn--primary" type="submit">New process</button>
                </form>
                <form method="POST" action="{{ route('processes.store') }}" enctype="multipart/form-data">
                    @csrf
                    <label class="btn">
                        Import
                        <input class="page__file" type="file" name="file" accept=".yaml,.yml,.json">
                    </label>
                </form>
            </div>
        </header>
        <div class="page__errors" data-upload-errors></div>
        <div class="page__card">
            @if ($processes->isEmpty())
                <p class="page__empty">No processes yet. Start one, or import a YAML or JSON file.</p>
            @else
                <table class="page__table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Format</th>
                            <th>Updated</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($processes as $process)
                            <tr>
                                <td><a href="{{ route('processes.edit', $process) }}">{{ $process->name }}</a></td>
                                <td>{{ $process->original_format->value }}</td>
                                <td>{{ $process->updated_at?->format('Y-m-d H:i') }}</td>
                                <td><a href="{{ route('processes.edit', $process) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
