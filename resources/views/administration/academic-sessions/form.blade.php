@php
    $session = $session ?? null;
@endphp

<div class="row">
  <div class="col-md-3 mb-6">
    <label for="semester" class="form-label">Semester</label>
    <select id="semester" name="semester" class="form-select @error('semester') is-invalid @enderror" required>
      <option value="">Select…</option>
      @foreach ([1, 2, 3] as $semester)
        <option value="{{ $semester }}" {{ (int) old('semester', $session->semester ?? '') === $semester ? 'selected' : '' }}>
          Semester {{ $semester }}
        </option>
      @endforeach
    </select>
    @error('semester')
      <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-3 mb-6">
    <label for="academic_year" class="form-label">Academic Year</label>
    <input
      type="text"
      id="academic_year"
      name="academic_year"
      class="form-control @error('academic_year') is-invalid @enderror"
      placeholder="e.g. 2026/2027"
      value="{{ old('academic_year', $session->academic_year ?? '') }}"
      required />
    @error('academic_year')
      <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-3 mb-6">
    <label for="start_date" class="form-label">Start Date</label>
    <input
      type="date"
      id="start_date"
      name="start_date"
      class="form-control @error('start_date') is-invalid @enderror"
      value="{{ old('start_date', $session?->start_date?->format('Y-m-d') ?? '') }}" />
    <div class="form-text">First day of the semester per the academic calendar. Quoted in LOA letters as the resume date.</div>
    @error('start_date')
      <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-3 mb-6 d-flex align-items-center">
    <div class="form-check">
      <input
        type="checkbox"
        id="is_active"
        name="is_active"
        value="1"
        class="form-check-input"
        {{ old('is_active', $session->is_active ?? true) ? 'checked' : '' }} />
      <label for="is_active" class="form-check-label">Active</label>
    </div>
  </div>
</div>

<button type="submit" class="btn btn-primary">Save</button>
<a href="{{ route('administration.academic-sessions.index') }}" class="btn btn-outline-secondary">Cancel</a>
