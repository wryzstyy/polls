@extends('layouts.admin')

@section('title', 'Изменить опрос')

@section('content')
    <div class="card">
        <h2>Изменить опрос</h2>
        @include('admin.polls._form', [
            'poll'   => $poll,
            'mode'   => $mode,
            'action' => route('admin.polls.update', $poll),
        ])
    </div>
@endsection