@extends('layouts.app')

@section('title', 'Proposal Letters')

@section('content')
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-6">
    <h4 class="mb-0">DDSDCE Office / Student Proposal / Letters</h4>
    <a href="{{ route('ddsdce.student-proposal.index') }}" class="btn btn-outline-secondary">
      <i class="icon-base bx bx-arrow-back me-1"></i> Back to Inbox
    </a>
  </div>

  <div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-3">
      <div>
        <h5 class="mb-0">{{ $proposal->name }}</h5>
        <p class="mb-0 text-body-secondary small">
          {{ $proposal->venue ?: '—' }} &middot; {{ $proposal->programmeDateLabel() ?? '—' }}
        </p>
      </div>
      <div class="d-flex gap-2">
        <form action="{{ route('ddsdce.proposal-letters.invitation.store', $proposal) }}" method="POST">
          @csrf
          <button type="submit" class="btn btn-outline-primary btn-sm">
            <i class="icon-base bx bx-plus me-1"></i> Invitation Letter
          </button>
        </form>
        <form action="{{ route('ddsdce.proposal-letters.appointment.store', $proposal) }}" method="POST">
          @csrf
          <button type="submit" class="btn btn-outline-primary btn-sm">
            <i class="icon-base bx bx-plus me-1"></i> Appointment Letter
          </button>
        </form>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table">
        <thead class="table-light">
          <tr>
            <th>Letter Type</th>
            <th>Reference No.</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody class="table-border-bottom-0">
          @forelse ($proposal->letters as $letter)
            <tr>
              <td>{{ \App\Models\ProposalLetter::TYPES[$letter->type]['label'] ?? ucfirst($letter->type) }}</td>
              <td>{{ $letter->reference_no }}</td>
              <td>{{ $letter->date->format('d M Y') }}</td>
              <td>
                <div class="d-flex gap-2">
                  <a href="{{ route("ddsdce.proposal-letters.{$letter->type}.view-pdf", $letter) }}" target="_blank" rel="noopener" class="btn btn-icon btn-sm btn-text-secondary" title="View">
                    <i class="icon-base bx bx-show"></i>
                  </a>
                  <a href="{{ route("ddsdce.proposal-letters.{$letter->type}.print", $letter) }}" target="_blank" rel="noopener" class="btn btn-icon btn-sm btn-text-info" title="Print">
                    <i class="icon-base bx bx-printer"></i>
                  </a>
                  @if ($letter->type === 'approval')
                    <a href="{{ route('ddsdce.proposal-letters.approval.edit', $letter) }}" class="btn btn-icon btn-sm btn-text-primary" title="Edit">
                      <i class="icon-base bx bx-edit"></i>
                    </a>
                  @elseif ($letter->type === 'invitation')
                    <a href="{{ route('ddsdce.proposal-letters.invitation.edit', $letter) }}" class="btn btn-icon btn-sm btn-text-primary" title="Edit">
                      <i class="icon-base bx bx-edit"></i>
                    </a>
                  @elseif ($letter->type === 'sponsorship')
                    <a href="{{ route('ddsdce.proposal-letters.sponsorship.edit', $letter) }}" class="btn btn-icon btn-sm btn-text-primary" title="Edit">
                      <i class="icon-base bx bx-edit"></i>
                    </a>
                  @elseif ($letter->type === 'appointment')
                    <a href="{{ route('ddsdce.proposal-letters.appointment.edit', $letter) }}" class="btn btn-icon btn-sm btn-text-primary" title="Edit">
                      <i class="icon-base bx bx-edit"></i>
                    </a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-body-secondary py-6">
                No letters yet. Sponsorship, Invitation, Appointment and Approval letters are generated automatically when the proposal is accepted with their checkboxes ticked — or use the buttons above to add an Invitation or Appointment letter directly.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
