{{--
  Compact Month / Year filter for a single dashboard card. Starts from the
  page-level filter; changing it re-counts only this card (see dashboard JS).
  Expects: $card (a card key accepted by DashboardController::cardCount).
--}}
<div class="d-flex gap-1 no-print" data-card-filter="{{ $card }}">
  <select class="form-select form-select-sm" data-card-month aria-label="Filter month" style="width: auto;">
    <option value="">All months</option>
    @foreach ($monthOptions as $value => $label)
      <option value="{{ $value }}" @selected($filterMonth == $value)>{{ substr($label, 0, 3) }}</option>
    @endforeach
  </select>
  <select class="form-select form-select-sm" data-card-year aria-label="Filter year" style="width: auto;">
    <option value="">All years</option>
    @foreach ($yearOptions as $value)
      <option value="{{ $value }}" @selected($filterYear == $value)>{{ $value }}</option>
    @endforeach
  </select>
</div>
