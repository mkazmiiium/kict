@extends('layouts.app')

@section('title', 'View Disciplinary Record')

@php
  $statusBadges = [
      'pending' => 'bg-label-warning',
      'cancelled' => 'bg-label-success',
      'escalated' => 'bg-label-danger',
  ];
@endphp

@section('content')
  <h4 class="mb-6">DDSDCE Office / Disciplinary / View — {{ $disciplinaryRecord->student->name }}</h4>

  @if (session('status'))
    <div class="alert alert-success alert-dismissible" role="alert">
      {{ session('status') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  @if (session('warning'))
    <div class="alert alert-warning alert-dismissible" role="alert">
      <i class="icon-base bx bx-error me-1"></i>{{ session('warning') }}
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
    <div class="card-body">
      <dl class="row mb-0">
        <dt class="col-sm-3">Date</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->date->format('d M Y') }}</dd>

        <dt class="col-sm-3">Matric No.</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->student->matric_no }}</dd>

        <dt class="col-sm-3">Name</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->student->name }}</dd>

        <dt class="col-sm-3">Kulliyyah</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->student->department->kulliyyah->name_en ?? '—' }}</dd>

        <dt class="col-sm-3">Department</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->student->department->name_en ?? '—' }}</dd>

        <dt class="col-sm-3">Program</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->student->program->name_en ?? '—' }}</dd>

        <dt class="col-sm-3">Offense</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->offense->name ?? '—' }}</dd>

        <dt class="col-sm-3">Location</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->location }}</dd>

        <dt class="col-sm-3">Remarks</dt>
        <dd class="col-sm-9" style="white-space: pre-line;">{{ $disciplinaryRecord->remarks ?: '—' }}</dd>

        <dt class="col-sm-3">Photos</dt>
        <dd class="col-sm-9">
          @if ($disciplinaryRecord->photos->isEmpty())
            —
          @else
            <div class="d-flex flex-wrap gap-3">
              @foreach ($disciplinaryRecord->photos as $photo)
                <a href="{{ $photo->url() }}" target="_blank" rel="noopener">
                  <img src="{{ $photo->url() }}" alt="Photo evidence" style="width: 110px; height: 110px; object-fit: cover; border-radius: 0.375rem; border: 1px solid var(--bs-border-color);" />
                </a>
              @endforeach
            </div>
          @endif
        </dd>

        <dt class="col-sm-3">Status</dt>
        <dd class="col-sm-9">
          <span class="badge {{ $statusBadges[$disciplinaryRecord->status] }}">{{ ucfirst($disciplinaryRecord->status) }}</span>
          @if ($disciplinaryRecord->isOverdue())
            <span class="badge bg-label-danger">Overdue</span>
          @endif
        </dd>

        <dt class="col-sm-3">Due Date</dt>
        <dd class="col-sm-9">
          @if ($disciplinaryRecord->notified_at)
            {{ $disciplinaryRecord->due_date->format('d M Y') }}
          @else
            <span class="text-body-secondary">Starts when the notice is marked as sent (14 days)</span>
          @endif
        </dd>

        <dt class="col-sm-3">Email</dt>
        <dd class="col-sm-9">
          @if ($disciplinaryRecord->recipientEmail())
            {{ $disciplinaryRecord->recipientEmail() }}
          @else
            <span class="badge bg-label-warning">No email address</span>
          @endif
        </dd>

        <dt class="col-sm-3">Notice Sent</dt>
        <dd class="col-sm-9">
          @if ($disciplinaryRecord->notified_at)
            {{ $disciplinaryRecord->notified_at->format('d M Y, g:i A') }}
          @else
            <span class="text-warning">Not sent yet — see "Email to Student" below</span>
          @endif
        </dd>

        @if ($disciplinaryRecord->status === 'cancelled')
          <dt class="col-sm-3">Resolved</dt>
          <dd class="col-sm-9">{{ $disciplinaryRecord->resolved_at?->format('d M Y, g:i A') }}</dd>
        @endif

        <dt class="col-sm-3">Recorded By</dt>
        <dd class="col-sm-9">{{ $disciplinaryRecord->creator->name ?? '—' }} on {{ $disciplinaryRecord->created_at->format('d M Y') }}</dd>
      </dl>
    </div>
    <div class="card-footer d-flex gap-2">
      @if ($disciplinaryRecord->status === 'pending')
        <a href="{{ route('ddsdce.disciplinary.edit', $disciplinaryRecord) }}" class="btn btn-primary">Edit</a>

        <form action="{{ route('ddsdce.disciplinary.cancel', $disciplinaryRecord) }}" method="POST"
          onsubmit="return confirm('Mark this record as cancelled (student improved)? You can then copy the case-closed email to send to the student.');">
          @csrf
          <button type="submit" class="btn btn-success">Cancel (Improved)</button>
        </form>

      @endif
      <a href="{{ route('ddsdce.disciplinary.index') }}" class="btn btn-outline-secondary">Back to list</a>
    </div>
  </div>
  @if ($disciplinaryRecord->status === 'pending')
    @include('ddsdce.disciplinary.partials.email-panel', [
        'panelId' => 'notice_email',
        'title' => 'Email to Student — Disciplinary Notice',
        'to' => $disciplinaryRecord->recipientEmail(),
        'subject' => $noticeSubject,
        'bodyView' => 'emails.disciplinary.partials.notice-body',
        'record' => $emailPreviewRecord,
        'sentAt' => $disciplinaryRecord->notified_at,
        'sentLabel' => 'Sent',
        'markSentRoute' => route('ddsdce.disciplinary.notice.mark-sent', $disciplinaryRecord),
        'sendRoute' => route('ddsdce.disciplinary.notice.send', $disciplinaryRecord),
        'attachPhotos' => true,
        'photos' => $disciplinaryRecord->photos,
    ])
  @elseif ($disciplinaryRecord->status === 'cancelled')
    @include('ddsdce.disciplinary.partials.email-panel', [
        'panelId' => 'closure_email',
        'title' => 'Email to Student — Case Closed',
        'to' => $disciplinaryRecord->recipientEmail(),
        'subject' => $closureSubject,
        'bodyView' => 'emails.disciplinary.partials.cancelled-body',
        'record' => $disciplinaryRecord,
        'sentAt' => $disciplinaryRecord->closure_notified_at,
        'sentLabel' => 'Sent',
        'markSentRoute' => route('ddsdce.disciplinary.closure.mark-sent', $disciplinaryRecord),
        'sendRoute' => route('ddsdce.disciplinary.closure.send', $disciplinaryRecord),
        'attachPhotos' => false,
        'photos' => $disciplinaryRecord->photos,
    ])
  @endif
@endsection

@push('page-css')
  <style>
    .email-preview {
      font-family: Arial, sans-serif;
      font-size: 14px;
      color: #000;
      background: #fff;
      border: 1px solid var(--bs-border-color);
      border-radius: 0.375rem;
      padding: 1rem 1.25rem;
    }
    .email-preview p:last-child { margin-bottom: 0; }
  </style>
@endpush

@push('page-js')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      function flash(button) {
        const original = button.innerHTML;
        button.innerHTML = '<i class="icon-base bx bx-check"></i> Copied';
        setTimeout(() => { button.innerHTML = original; }, 1500);
      }

      // Copy by selecting the element: keeps bold/line breaks when pasted
      // into webmail, and works on plain http (unlike the Clipboard API).
      function copyBySelection(el) {
        const selection = window.getSelection();
        const range = document.createRange();
        range.selectNodeContents(el);
        selection.removeAllRanges();
        selection.addRange(range);
        const ok = document.execCommand('copy');
        selection.removeAllRanges();
        return ok;
      }

      document.querySelectorAll('[data-copy-text]').forEach((button) => {
        button.addEventListener('click', async () => {
          const input = document.querySelector(button.dataset.copyText);
          try {
            await navigator.clipboard.writeText(input.value);
          } catch (e) {
            input.select();
            document.execCommand('copy');
          }
          flash(button);
        });
      });

      document.querySelectorAll('[data-copy-html]').forEach((button) => {
        button.addEventListener('click', async () => {
          const el = document.querySelector(button.dataset.copyHtml);
          try {
            await navigator.clipboard.write([new ClipboardItem({
              'text/html': new Blob([el.innerHTML], { type: 'text/html' }),
              'text/plain': new Blob([el.innerText], { type: 'text/plain' }),
            })]);
          } catch (e) {
            copyBySelection(el);
          }
          flash(button);
        });
      });
    });
  </script>
@endpush

