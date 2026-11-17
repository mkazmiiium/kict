@extends('layouts.app')

@section('title', 'Add Academic Session')

@section('content')
  <h4 class="mb-6">Administration / Academic Sessions / Add New</h4>

  <div class="card">
    <div class="card-body">
      <form action="{{ route('administration.academic-sessions.store') }}" method="POST">
        @csrf
        @include('administration.academic-sessions.form')
      </form>
    </div>
  </div>
@endsection
