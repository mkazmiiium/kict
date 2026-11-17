@extends('layouts.app')

@section('title', 'Edit Academic Session')

@section('content')
  <h4 class="mb-6">Administration / Academic Sessions / Edit — {{ $session->label() }}</h4>

  <div class="card">
    <div class="card-body">
      <form action="{{ route('administration.academic-sessions.update', $session) }}" method="POST">
        @csrf
        @method('PUT')
        @include('administration.academic-sessions.form')
      </form>
    </div>
  </div>
@endsection
