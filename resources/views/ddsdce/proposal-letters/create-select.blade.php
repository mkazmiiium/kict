@extends('layouts.app')

@section('title', 'New '.$label)

@php
  $statusBadges = \App\Models\Proposal::STATUS_BADGES;
  $statusLabels = \App\Models\Proposal::STATUS_LABELS;
@endphp

@section('content')
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-6">
    <h4 class="mb-0">DDSDCE Office / {{ $label }} / New</h4>
    <a href="{{ route("ddsdce.proposal-letters.{$type}.index") }}" class="btn btn-outline-secondary">
      <i class="icon-base bx bx-arrow-back me-1"></i> Back
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <h5 class="mb-0">Select a Proposal</h5>
      <p class="mb-0 text-body-secondary small">Choose which proposal this {{ strtolower($label) }} is for. It will be created with details pre-filled from that proposal — you can edit everything afterwards.</p>
    </div>
    <div class="card-body pb-0">
      <form action="{{ route("ddsdce.proposal-letters.{$type}.create") }}" method="GET" class="d-flex align-items-center">
        <input
          type="text"
          name="search"
          class="form-control"
          placeholder="Search proposal name, venue, organizer..."
          value="{{ $search }}" />
        <button type="submit" class="btn btn-outline-secondary ms-2">
          <i class="icon-base bx bx-search"></i>
        </button>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table">
        <thead class="table-light">
          <tr>
            <th>Proposal Name</th>
            <th>Status</th>
            <th>Venue</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody class="table-border-bottom-0">
          @forelse ($proposals as $proposal)
            <tr>
              <td>{{ $proposal->name }}</td>
              <td><span class="badge {{ $statusBadges[$proposal->status] ?? 'bg-label-secondary' }}">{{ $statusLabels[$proposal->status] ?? ucfirst($proposal->status) }}</span></td>
              <td>{{ $proposal->venue ?: '—' }}</td>
              <td>
                <form action="{{ route("ddsdce.proposal-letters.{$type}.store", $proposal) }}" method="POST">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-primary">
                    <i class="icon-base bx bx-plus me-1"></i> Create {{ $label }}
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-body-secondary py-6">No proposals found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($proposals->hasPages())
      <div class="card-footer">
        {{ $proposals->links('pagination::sneat') }}
      </div>
    @endif
  </div>
@endsection
