@extends('layouts.app')

@section('title', 'Edit Approval Letter')

@section('content')
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-6">
    <h4 class="mb-0">DDSDCE Office / Approval Letter / Edit</h4>
    <div class="d-flex gap-2">
      <a href="{{ route('ddsdce.proposal-letters.approval.view-pdf', $letter) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
        <i class="icon-base bx bx-show me-1"></i> Preview PDF
      </a>
      <a href="{{ route('ddsdce.proposal-letters.approval.index') }}" class="btn btn-outline-secondary">
        <i class="icon-base bx bx-arrow-back me-1"></i> Back
      </a>
    </div>
  </div>

  @if (session('status'))
    <div class="alert alert-success alert-dismissible" role="alert">
      {{ session('status') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <form action="{{ route('ddsdce.proposal-letters.approval.update', $letter) }}" method="POST" class="card">
    @csrf
    @method('PUT')

    <div class="card-header">
      <h5 class="mb-0">{{ $letter->reference_no }}</h5>
      <p class="mb-0 text-body-secondary small">For proposal: {{ $letter->proposal->name }}</p>
    </div>

    <div class="card-body">
      <div class="row">
        <div class="col-md-4 mb-6">
          <label for="reference_no" class="form-label">Reference No.</label>
          <input type="text" id="reference_no" class="form-control" readonly value="{{ $letter->reference_no }}" />
        </div>
        <div class="col-md-4 mb-6">
          <label for="date" class="form-label">Letter Date</label>
          <input type="date" id="date" name="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date', $letter->date->format('Y-m-d')) }}" />
          @error('date')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-4 mb-6">
          <label for="signatory_id" class="form-label">Signatory</label>
          <select id="signatory_id" name="signatory_id" class="form-select @error('signatory_id') is-invalid @enderror">
            @foreach ($signatories as $signatory)
              <option value="{{ $signatory->id }}" @selected((int) old('signatory_id', $letter->signatory_id) === $signatory->id)>
                {{ $signatory->name }} — {{ $signatory->designation_en }}
              </option>
            @endforeach
          </select>
          @error('signatory_id')
            <div class="invalid-feedback d-block">{{ $message }}</div>
          @enderror
        </div>
      </div>

      <h6>Recipient</h6>
      <div class="row">
        <div class="col-md-5 mb-6">
          <label for="recipient_name" class="form-label">Name</label>
          <input type="text" id="recipient_name" name="recipient_name" class="form-control @error('recipient_name') is-invalid @enderror" value="{{ old('recipient_name', $content['recipient_name']) }}" />
          @error('recipient_name')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-3 mb-6">
          <label for="recipient_matric" class="form-label">Matric No.</label>
          <input type="text" id="recipient_matric" name="recipient_matric" class="form-control @error('recipient_matric') is-invalid @enderror" value="{{ old('recipient_matric', $content['recipient_matric']) }}" />
        </div>
        <div class="col-md-4 mb-6">
          <label for="recipient_position" class="form-label">Position</label>
          <input type="text" id="recipient_position" name="recipient_position" class="form-control" value="{{ old('recipient_position', $content['recipient_position']) }}" />
        </div>
      </div>

      <h6>Programme</h6>
      <div class="row">
        <div class="col-md-6 mb-6">
          <label for="programme_name" class="form-label">Name of Programme</label>
          <input type="text" id="programme_name" name="programme_name" class="form-control @error('programme_name') is-invalid @enderror" value="{{ old('programme_name', $content['programme_name']) }}" />
          @error('programme_name')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-6 mb-6">
          <label for="society_name" class="form-label">Organising Body</label>
          <input type="text" id="society_name" name="society_name" class="form-control @error('society_name') is-invalid @enderror" value="{{ old('society_name', $content['society_name']) }}" />
          @error('society_name')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-3 mb-6">
          <label for="programme_date" class="form-label">Start Date</label>
          <input type="date" id="programme_date" name="programme_date" class="form-control @error('programme_date') is-invalid @enderror" value="{{ old('programme_date', $content['programme_date']) }}" />
          @error('programme_date')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-3 mb-6">
          <label for="programme_end_date" class="form-label">End Date</label>
          <input type="date" id="programme_end_date" name="programme_end_date" class="form-control @error('programme_end_date') is-invalid @enderror" value="{{ old('programme_end_date', $content['programme_end_date'] ?? null) }}" />
          <div class="form-text">Leave blank for a one-day programme.</div>
          @error('programme_end_date')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-6 mb-6">
          <label for="venue" class="form-label">Venue</label>
          <input type="text" id="venue" name="venue" class="form-control" value="{{ old('venue', $content['venue']) }}" />
        </div>
      </div>

      <h6>Conditions</h6>
      <div class="mb-6">
        <label for="conditions" class="form-label">One condition per line. Labels a), b), c) … are added automatically.</label>
        <textarea id="conditions" name="conditions" rows="10" class="form-control @error('conditions') is-invalid @enderror">{{ old('conditions', implode("\n", $content['conditions'] ?? [])) }}</textarea>
        @error('conditions')
          <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
      </div>

      <div class="mt-4">
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="{{ route('ddsdce.proposal-letters.approval.index') }}" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </div>
  </form>
@endsection
