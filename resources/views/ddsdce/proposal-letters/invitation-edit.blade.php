@extends('layouts.app')

@section('title', 'Edit Invitation Letter')

@section('content')
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-6">
    <h4 class="mb-0">DDSDCE Office / Invitation Letter / Edit</h4>
    <div class="d-flex gap-2">
      <a href="{{ route('ddsdce.proposal-letters.invitation.view-pdf', $letter) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
        <i class="icon-base bx bx-show me-1"></i> Preview PDF
      </a>
      <a href="{{ route('ddsdce.proposal-letters.invitation.index') }}" class="btn btn-outline-secondary">
        <i class="icon-base bx bx-arrow-back me-1"></i> Back
      </a>
    </div>
  </div>

  <form action="{{ route('ddsdce.proposal-letters.invitation.update', $letter) }}" method="POST" class="card">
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

      <h6>Recipient (Speaker)</h6>
      <div class="row">
        <div class="col-md-2 mb-6">
          <label for="recipient_salutation" class="form-label">Salutation</label>
          <input type="text" id="recipient_salutation" name="recipient_salutation" class="form-control @error('recipient_salutation') is-invalid @enderror" placeholder="Dr / Sr / Mr" value="{{ old('recipient_salutation', $content['recipient_salutation']) }}" />
          @error('recipient_salutation')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-5 mb-6">
          <label for="recipient_name" class="form-label">Name</label>
          <input type="text" id="recipient_name" name="recipient_name" class="form-control @error('recipient_name') is-invalid @enderror" value="{{ old('recipient_name', $content['recipient_name']) }}" />
          @error('recipient_name')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-5 mb-6">
          <label for="recipient_position" class="form-label">Position / Organisation</label>
          <input type="text" id="recipient_position" name="recipient_position" class="form-control" value="{{ old('recipient_position', $content['recipient_position']) }}" />
        </div>
      </div>

      <h6>Programme</h6>
      <div class="row">
        <div class="col-md-8 mb-6">
          <label for="programme_title" class="form-label">Programme Title</label>
          <input type="text" id="programme_title" name="programme_title" class="form-control @error('programme_title') is-invalid @enderror" value="{{ old('programme_title', $content['programme_title']) }}" />
          @error('programme_title')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-4 mb-6">
          <label for="organizer" class="form-label">Organiser</label>
          <input type="text" id="organizer" name="organizer" class="form-control" value="{{ old('organizer', $content['organizer']) }}" />
        </div>
        <div class="col-md-4 mb-6">
          <label for="event_date" class="form-label">Event Date</label>
          <input type="date" id="event_date" name="event_date" class="form-control" value="{{ old('event_date', $content['event_date']) }}" />
        </div>
        <div class="col-md-4 mb-6">
          <label for="event_time" class="form-label">Time</label>
          <input type="text" id="event_time" name="event_time" class="form-control" placeholder="9.30 a.m. – 4.00 p.m." value="{{ old('event_time', $content['event_time']) }}" />
        </div>
        <div class="col-md-4 mb-6">
          <label for="venue" class="form-label">Venue</label>
          <input type="text" id="venue" name="venue" class="form-control" value="{{ old('venue', $content['venue']) }}" />
        </div>
      </div>

      <h6>Letter Content</h6>
      <div class="mb-6">
        <label for="description" class="form-label">Programme Description <span class="text-body-secondary fw-normal">(paragraph shown after the event details)</span></label>
        <textarea id="description" name="description" rows="4" class="form-control">{{ old('description', $content['description']) }}</textarea>
      </div>
      <div class="mb-6">
        <label for="closing_note" class="form-label">Closing Note</label>
        <textarea id="closing_note" name="closing_note" rows="3" class="form-control">{{ old('closing_note', $content['closing_note']) }}</textarea>
      </div>
      <div class="mb-6">
        <label for="cc_line" class="form-label">CC <span class="text-body-secondary fw-normal">(one recipient per line; leave blank to omit)</span></label>
        <textarea id="cc_line" name="cc_line" rows="3" class="form-control">{{ old('cc_line', $content['cc_line']) }}</textarea>
      </div>

      <div class="mt-4">
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="{{ route('ddsdce.proposal-letters.invitation.index') }}" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </div>
  </form>
@endsection
