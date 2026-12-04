@extends('caelrik.layout')

@section('title', 'Diagram')

@section('content')
    <ul class="text-body-secondary small">
        <li><strong>Add</strong>: the Add a step button. Choose the step it comes after, and the steps it leads to.</li>
        <li><strong>Change and link</strong>: click a step, or its pencil in Steps as text. Check a step under
            Leads to to draw an arrow to it, uncheck it to remove the arrow, and give the arrow a label.</li>
        <li><strong>Delete</strong>: the Delete button of the same form, after a confirmation.</li>
    </ul>

    <x-caelrik :component="$diagram" />

    <form method="post" action="{{ route('caelrik.diagram.reset') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-secondary">Start again</button>
    </form>

    <x-caelrik :component="$notification" />
@endsection
