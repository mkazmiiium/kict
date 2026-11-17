@extends('layouts.app')

@section('title', 'Edit Sponsorship Letter')

@section('content')
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-6">
    <h4 class="mb-0">DDSDCE Office / Sponsorship Letter / Edit</h4>
    <div class="d-flex gap-2">
      <a href="{{ route('ddsdce.proposal-letters.sponsorship.view-pdf', $letter) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
        <i class="icon-base bx bx-show me-1"></i> Preview PDF
      </a>
      <a href="{{ route('ddsdce.proposal-letters.sponsorship.index') }}" class="btn btn-outline-secondary">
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

  <form action="{{ route('ddsdce.proposal-letters.sponsorship.update', $letter) }}" method="POST" class="card">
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
          <label class="form-label">Signatory</label>
          <input type="text" class="form-control" readonly value="{{ $dean ? $dean->name.' — '.$dean->designation_en : 'No Dean configured' }}" />
          <div class="form-text">Sponsorship letters are always signed by the Dean.</div>
        </div>
      </div>

      <h6>Recipient</h6>
      <div class="row">
        <div class="col-md-2 mb-6">
          <label for="recipient_salutation" class="form-label">Salutation</label>
          <input type="text" id="recipient_salutation" name="recipient_salutation" class="form-control @error('recipient_salutation') is-invalid @enderror" placeholder="Dr / Sr / Mr" value="{{ old('recipient_salutation', $content['recipient_salutation']) }}" />
          @error('recipient_salutation')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-10 mb-6">
          <label for="recipient_name" class="form-label">Name</label>
          <input type="text" id="recipient_name" name="recipient_name" class="form-control @error('recipient_name') is-invalid @enderror" value="{{ old('recipient_name', $content['recipient_name']) }}" />
          @error('recipient_name')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-12 mb-6">
          <label for="recipient_lines" class="form-label">Position / Address <span class="text-body-secondary fw-normal">(one line per row, printed under the name)</span></label>
          <textarea id="recipient_lines" name="recipient_lines" rows="2" class="form-control">{{ old('recipient_lines', $content['recipient_lines']) }}</textarea>
        </div>
      </div>

      <h6>Programme</h6>
      <div class="row">
        <div class="col-md-6 mb-6">
          <label for="programme_title" class="form-label">Programme Title</label>
          <input type="text" id="programme_title" name="programme_title" class="form-control @error('programme_title') is-invalid @enderror" value="{{ old('programme_title', $content['programme_title']) }}" />
          @error('programme_title')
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
          <label for="date_from" class="form-label">Date From</label>
          <input type="date" id="date_from" name="date_from" class="form-control @error('date_from') is-invalid @enderror" value="{{ old('date_from', $content['date_from']) }}" />
        </div>
        <div class="col-md-3 mb-6">
          <label for="date_to" class="form-label">Date To</label>
          <input type="date" id="date_to" name="date_to" class="form-control @error('date_to') is-invalid @enderror" value="{{ old('date_to', $content['date_to']) }}" />
          @error('date_to')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-6 mb-6">
          <label for="venue" class="form-label">Venue</label>
          <input type="text" id="venue" name="venue" class="form-control" value="{{ old('venue', $content['venue']) }}" />
        </div>
      </div>

      <h6>Letter Content</h6>
      <div class="mb-6">
        <label for="terms" class="form-label">Terms of Approval <span class="text-body-secondary fw-normal">(paragraph shown after the approval statement)</span></label>
        <textarea id="terms" name="terms" rows="4" class="form-control">{{ old('terms', $content['terms']) }}</textarea>
      </div>
      <div class="mb-6">
        <label for="cc_line" class="form-label">CC <span class="text-body-secondary fw-normal">(one recipient per line; leave blank to omit)</span></label>
        <textarea id="cc_line" name="cc_line" rows="3" class="form-control">{{ old('cc_line', $content['cc_line']) }}</textarea>
      </div>

      <div class="mt-4">
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="{{ route('ddsdce.proposal-letters.sponsorship.index') }}" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </div>
  </form>
@endsection
