@extends('layouts.app')

@section('title', 'Academic Sessions')

@section('content')
  <h4 class="mb-6">Administration / Academic Sessions</h4>

  @if (session('status'))
    <div class="alert alert-success alert-dismissible" role="alert">
      {{ session('status') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  @if (session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
      {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-3">
      <h5 class="mb-0">Academic Sessions</h5>

      <div class="d-flex align-items-center gap-3">
        <form action="{{ route('administration.academic-sessions.index') }}" method="GET">
          @include('partials.per-page-select')
        </form>

        <a href="{{ route('administration.academic-sessions.export-pdf') }}" class="btn btn-outline-secondary" title="Export current list to PDF">
          <i class="icon-base bx bxs-file-pdf"></i>
        </a>

        <a href="{{ route('administration.academic-sessions.create') }}" class="btn btn-primary text-nowrap">
          <i class="icon-base bx bx-plus me-1"></i> Add New
        </a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table">
        <thead class="table-light">
          <tr>
            <th>Academic Year</th>
            <th>Semester</th>
            <th>Start Date</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody class="table-border-bottom-0">
          @forelse ($sessions as $session)
            <tr>
              <td>{{ $session->academic_year }}</td>
              <td>Semester {{ $session->semester }}</td>
              <td>
                @if ($session->start_date)
                  {{ $session->start_date->format('j F Y') }}
                @else
                  <span class="badge bg-label-warning">Not set</span>
                @endif
              </td>
              <td>
                <span class="badge {{ $session->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">
                  {{ $session->is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td>
                <div class="d-flex gap-2">
                  <a href="{{ route('administration.academic-sessions.edit', $session) }}" class="btn btn-icon btn-sm btn-text-primary" title="Edit">
                    <i class="icon-base bx bx-edit"></i>
                  </a>
                  <form action="{{ route('administration.academic-sessions.destroy', $session) }}" method="POST"
                    onsubmit="return confirm('Delete {{ $session->label() }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-icon btn-sm btn-text-danger" title="Delete">
                      <i class="icon-base bx bx-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-body-secondary py-6">No academic sessions yet.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($sessions->hasPages())
      <div class="card-footer">
        {{ $sessions->links('pagination::sneat') }}
      </div>
    @endif
  </div>
@endsection
