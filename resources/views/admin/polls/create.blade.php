@extends('layouts.admin')

@section('title', 'Новый опрос')

@section('content')
    <div class="card">
        <h2>Новый опрос</h2>
        @include('admin.polls._form', [
            'poll'   => new App\Models\Poll(),
            'mode'   => 'full',
            'action' => route('admin.polls.store'),
        ])
    </div>
@endsection