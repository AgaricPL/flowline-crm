@extends('layouts.canvas')

@section('title', $customer?->name ?? 'Timeline')

@section('scripts')
    @if ($graph)
        @vite('resources/js/flow.jsx')
    @endif
@endsection

@section('content')
    <div class="timeline-page">
        <div class="timeline-picker">
            <form method="GET" action="{{ $customer ? route('timeline.show', $customer) : route('timeline.index') }}">
                <label>
                    Search
                    <input type="search" name="q" value="{{ $query }}" placeholder="Search by name">
                </label>
                <button class="btn" type="submit">Search</button>
            </form>
            <form method="GET" action="{{ route('timeline.index') }}">
                @if ($query !== '')
                    <input type="hidden" name="q" value="{{ $query }}">
                @endif
                <label>
                    Customer
                    <select name="customer" onchange="this.form.requestSubmit()">
                        <option value="">Select a customer</option>
                        @foreach ($customers as $option)
                            <option value="{{ $option->id }}" @selected($customer && $customer->is($option))>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="btn btn--primary" type="submit">Show timeline</button>
            </form>
        </div>
        @if ($graph)
            <div id="flow-root" data-graph="{{ $graph }}"></div>
        @elseif ($query !== '' && $customers->isEmpty())
            <p class="timeline-empty">No customers match that search.</p>
        @else
            <p class="timeline-empty">Select a customer to see their timeline.</p>
        @endif
    </div>
@endsection
