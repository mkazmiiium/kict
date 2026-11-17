@extends('layouts.app')

@section('title', 'Edit Appointment Letter')

@section('content')
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-6">
    <h4 class="mb-0">DDSDCE Office / Appointment Letter / Edit</h4>
    <div class="d-flex gap-2">
      <a href="{{ route('ddsdce.proposal-letters.appointment.view-pdf', $letter) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
        <i class="icon-base bx bx-show me-1"></i> Preview PDF
      </a>
      <a href="{{ route('ddsdce.proposal-letters.appointment.index') }}" class="btn btn-outline-secondary">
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

  <form action="{{ route('ddsdce.proposal-letters.appointment.update', $letter) }}" method="POST" class="card">
    @csrf
    @method('PUT')

    <div class="card-header">
      <h5 class="mb-0">{{ $letter->reference_no }}</h5>
      <p class="mb-0 text-body-secondary small">For proposal: {{ $letter->proposal->name }}</p>
    </div>

    <div class="card-body">
      <div class="row">
        <div class="col-md-3 mb-6">
          <label for="reference_no" class="form-label">Reference No.</label>
          <input type="text" id="reference_no" class="form-control" readonly value="{{ $letter->reference_no }}" />
        </div>
        <div class="col-md-3 mb-6">
          <label for="date" class="form-label">Letter Date</label>
          <input type="date" id="date" name="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date', $letter->date->format('Y-m-d')) }}" />
          @error('date')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>
        <div class="col-md-3 mb-6">
          <label class="form-label">Signatory</label>
          <input type="text" class="form-control" readonly value="{{ $dean ? $dean->name.' — '.$dean->designation_en : 'No Dean configured' }}" />
          <div class="form-text">Appointment letters are always signed by the Dean. No signature image is attached — signed manually on the printed copy.</div>
        </div>
        <div class="col-md-3 mb-6">
          <label for="appointment_type" class="form-label">Appointment Type</label>
          <select id="appointment_type" name="appointment_type" class="form-select">
            <option value="programme_manager" @selected(old('appointment_type', $content['appointment_type']) === 'programme_manager')>Programme Manager</option>
            <option value="accompanying_lecturer" @selected(old('appointment_type', $content['appointment_type']) === 'accompanying_lecturer')>Accompanying Lecturer</option>
          </select>
        </div>
      </div>

      <h6>Recipient (Appointee)</h6>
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
          <label for="recipient_lines" class="form-label">Address Lines <span class="text-body-secondary fw-normal">(one per line)</span></label>
          <textarea id="recipient_lines" name="recipient_lines" rows="3" class="form-control">{{ old('recipient_lines', $content['recipient_lines']) }}</textarea>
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
          <label for="venue" class="form-label">Venue</label>
          <input type="text" id="venue" name="venue" class="form-control" value="{{ old('venue', $content['venue']) }}" />
        </div>
      </div>

      <div id="programme-manager-fields" class="row">
        <div class="col-md-4 mb-6">
          <label for="effective_from" class="form-label">Effective From</label>
          <input type="date" id="effective_from" name="effective_from" class="form-control" value="{{ old('effective_from', $content['effective_from']) }}" />
        </div>
        <div class="col-md-4 mb-6">
          <label for="effective_to" class="form-label">Effective To</label>
          <input type="date" id="effective_to" name="effective_to" class="form-control" value="{{ old('effective_to', $content['effective_to']) }}" />
        </div>
      </div>

      <div id="accompanying-lecturer-fields" class="row">
        <div class="col-md-4 mb-6">
          <label for="event_date" class="form-label">Event Date</label>
          <input type="date" id="event_date" name="event_date" class="form-control" value="{{ old('event_date', $content['event_date']) }}" />
        </div>
        <div class="col-md-4 mb-6">
          <label for="participant_count" class="form-label">No. of Students</label>
          <input type="text" id="participant_count" name="participant_count" class="form-control" value="{{ old('participant_count', $content['participant_count']) }}" />
        </div>
      </div>

      <h6>Letter Content</h6>
      <div class="mb-6">
        <label for="notes" class="form-label">Body Paragraphs <span class="text-body-secondary fw-normal">(separate paragraphs with a blank line)</span></label>
        <textarea id="notes" name="notes" rows="6" class="form-control">{{ old('notes', $content['notes']) }}</textarea>
      </div>
      <div class="mb-6">
        <label for="cc_line" class="form-label">CC <span class="text-body-secondary fw-normal">(one recipient per line; leave blank to omit)</span></label>
        <textarea id="cc_line" name="cc_line" rows="3" class="form-control">{{ old('cc_line', $content['cc_line']) }}</textarea>
      </div>

      <div class="mt-4">
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="{{ route('ddsdce.proposal-letters.appointment.index') }}" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </div>
  </form>
@endsection

@push('page-js')
  <script>
    (function () {
      var typeSelect = document.getElementById('appointment_type');
      var pmFields = document.getElementById('programme-manager-fields');
      var alFields = document.getElementById('accompanying-lecturer-fields');
      var notesField = document.getElementById('notes');
      var notesDefaults = @json(\App\Models\Proposal::appointmentNotesDefaults());

      function syncVisibility() {
        var isPm = typeSelect.value === 'programme_manager';
        pmFields.style.display = isPm ? '' : 'none';
        alFields.style.display = isPm ? 'none' : '';
      }

      // Only replace the Body Paragraphs when the type is actually changed by
      // the user (not on page load) — so the saved/custom wording is never
      // silently overwritten just by opening the form.
      typeSelect.addEventListener('change', function () {
        syncVisibility();
        notesField.value = notesDefaults[typeSelect.value] || '';
      });

      syncVisibility();
    })();
  </script>
@endpush
