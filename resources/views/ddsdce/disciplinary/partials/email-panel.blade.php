{{--
  Copy-and-paste panel for emailing the student manually from webmail.

  Expects: $panelId, $title, $to, $subject, $bodyView, $record (for the body),
  $salutationTitle, $sentAt, $markSentRoute, $sendRoute, $sentLabel,
  $attachPhotos (bool), $photos.
--}}
<div class="card mt-6" id="{{ $panelId }}">
  <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <h5 class="mb-0"><i class="icon-base bx bx-envelope me-1"></i>{{ $title }}</h5>
    @if ($sentAt)
      <span class="badge bg-label-success">{{ $sentLabel }} {{ $sentAt->format('d M Y, g:i A') }}</span>
    @else
      <span class="badge bg-label-warning">Not sent yet</span>
    @endif
  </div>

  <div class="card-body">
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <label class="form-label">To</label>
        <div class="input-group">
          <input type="text" class="form-control" id="{{ $panelId }}_to" value="{{ $to }}" readonly
            placeholder="No email address — edit the record to add one" />
          <button type="button" class="btn btn-outline-primary" data-copy-text="#{{ $panelId }}_to" @disabled(! $to)>
            <i class="icon-base bx bx-copy"></i> Copy
          </button>
        </div>
      </div>
      <div class="col-md-6">
        <label class="form-label">Subject</label>
        <div class="input-group">
          <input type="text" class="form-control" id="{{ $panelId }}_subject" value="{{ $subject }}" readonly />
          <button type="button" class="btn btn-outline-primary" data-copy-text="#{{ $panelId }}_subject">
            <i class="icon-base bx bx-copy"></i> Copy
          </button>
        </div>
      </div>
    </div>

    <label class="form-label d-flex align-items-center justify-content-between">
      <span>Email Body</span>
      <button type="button" class="btn btn-sm btn-primary" data-copy-html="#{{ $panelId }}_body">
        <i class="icon-base bx bx-copy"></i> Copy Email Body
      </button>
    </label>
    <div id="{{ $panelId }}_body" class="email-preview">
      @include($bodyView, ['disciplinaryRecord' => $record, 'salutationTitle' => $salutationTitle])
    </div>

    @if ($attachPhotos && $photos->isNotEmpty())
      <div class="mt-4">
        <label class="form-label d-block">Attachments <span class="text-body-secondary">— download, then attach to your email</span></label>
        <div class="d-flex flex-wrap gap-2">
          @foreach ($photos as $photo)
            <a href="{{ $photo->url() }}" class="btn btn-outline-secondary btn-sm"
              download="photo-evidence-{{ $loop->iteration }}.{{ pathinfo($photo->path, PATHINFO_EXTENSION) }}">
              <i class="icon-base bx bx-download me-1"></i>Photo {{ $loop->iteration }}
            </a>
          @endforeach
        </div>
      </div>
    @endif
  </div>

  <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
    <form action="{{ $markSentRoute }}" method="POST"
      onsubmit="return confirm('Confirm you have sent this email to the student?');">
      @csrf
      <button type="submit" class="btn btn-success">
        <i class="icon-base bx bx-check me-1"></i>{{ $sentAt ? 'Mark as Sent Again' : 'Mark as Sent' }}
      </button>
    </form>

    @if ($to)
      <form action="{{ $sendRoute }}" method="POST"
        onsubmit="return confirm('Send this email from the system to {{ $to }}{{ $attachPhotos && $photos->isNotEmpty() ? ', with the photos attached' : '' }}?');">
        @csrf
        <button type="submit" class="btn btn-outline-secondary">
          <i class="icon-base bx bx-send me-1"></i>Send via System Email (optional)
        </button>
      </form>
    @endif
  </div>
</div>
