<!doctype html>
<html>
<head>
  <meta charset="utf-8" />
  <style>
    @page {
      size: A4;
      margin: 0;
    }
    body {
      font-family: Arial, sans-serif;
      font-size: 11pt;
      line-height: 1.18;
      color: #000;
      padding: 95pt 88pt 40pt 72pt;
    }
    .letter-bg {
      position: fixed;
      top: 0;
      left: 0;
      width: 595pt;
      height: 842pt;
      z-index: -1;
    }
    .footer-address {
      position: fixed;
      right: 88pt;
      bottom: 30pt;
      font-size: 7pt;
      line-height: 1.35;
      text-align: right;
      white-space: nowrap;
    }
    .ref-table td {
      padding: 0 8pt 0 0;
      vertical-align: top;
    }
    .ref-label {
      width: 90pt;
    }
    .block {
      margin: 0 0 13pt;
    }
    .justify {
      text-align: justify;
    }
    .title {
      font-weight: bold;
      margin: 13pt 0 13pt;
    }
    .event-table td {
      padding: 0 8pt 2pt 0;
      vertical-align: top;
      font-weight: bold;
    }
    .event-table .lbl {
      width: 90pt;
    }
    .event-table .colon {
      width: 10pt;
    }
    .signature {
      margin-top: 10px;
    }
    .signature .name-wrap {
      display: inline-block;
    }
    .signature .signature-image-wrap {
      margin-bottom: -20px;
      text-align: center;
    }
    .signature-image {
      height: 100px;
    }
    .signature .name {
      font-weight: bold;
      text-transform: uppercase;
      white-space: nowrap;
    }
    .signature .designation,
    .signature .kulliyyah {
      margin-bottom: 2px;
    }
  </style>
</head>
<body>
  <img
    class="letter-bg"
    src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('assets/img/templates/approval-letter-bg.jpg'))) }}" />

  <div class="footer-address">
    Kulliyyah of Information and Communication Technology (KICT)<br />
    International Islamic University Malaysia (IIUM)<br />
    Jalan Gombak, 53100 Kuala Lumpur.<br />
    Contact No.: 0364215601 / 0364215603
  </div>

  <table class="ref-table block">
    <tr>
      <td class="ref-label">Our Reference</td>
      <td>:</td>
      <td>{{ $letter->reference_no }}</td>
    </tr>
    <tr>
      <td class="ref-label">Date</td>
      <td>:</td>
      <td>{{ $letter->date->format('jS F Y') }}</td>
    </tr>
  </table>

  <div class="block" style="margin-top: 14pt;">
    <strong>{{ $content['recipient_salutation'] }}. {{ $content['recipient_name'] }}</strong><br />
    @if (! empty($content['recipient_position'])){{ $content['recipient_position'] }}@endif
  </div>

  <p>Assalamualaikum wrt. wbt.</p>

  <div class="block">Dear {{ $content['recipient_salutation'] }},</div>

  <div class="title">INVITATION AS SPEAKER FOR STUDENT PROGRAMME: {{ strtoupper($content['programme_title']) }}</div>

  <div class="block justify">
    May this letter reach you in the best of health and Iman by the grace of Allah Subhanahu Wata'ala.
  </div>

  <div class="block justify">
    We are pleased to invite you as speaker for {{ $content['programme_title'] }}@if (! empty($content['organizer'])) organised by {{ $content['organizer'] }}@endif.
  </div>

  <div class="block">The details of the event are as follows:</div>

  <table class="event-table block">
    <tr>
      <td class="lbl">Date/Day</td>
      <td class="colon">:</td>
      <td>{{ ! empty($content['event_date']) ? \Carbon\Carbon::parse($content['event_date'])->format('jS F Y \/ l') : '-' }}</td>
    </tr>
    <tr>
      <td class="lbl">Time</td>
      <td class="colon">:</td>
      <td>{{ $content['event_time'] ?: '-' }}</td>
    </tr>
    <tr>
      <td class="lbl">Venue</td>
      <td class="colon">:</td>
      <td>{{ $content['venue'] ?: '-' }}</td>
    </tr>
  </table>

  @if (! empty($content['description']))
    <div class="block justify">{{ $content['description'] }}</div>
  @endif

  @if (! empty($content['closing_note']))
    <div class="block justify">{{ $content['closing_note'] }}</div>
  @endif

  <div class="block">
    Thank you, Wassalam.
  </div>

  <div class="signature">
    <div class="name-wrap">
      @if ($letter->signatory->signature_path && file_exists(public_path($letter->signatory->signature_path)))
        <div class="signature-image-wrap">
          <img
            class="signature-image"
            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path($letter->signatory->signature_path))) }}" />
        </div>
      @endif
      <div class="name">{{ $letter->signatory->name }}</div>
    </div>
    <div class="designation">{{ $letter->signatory->designation_en }}</div>
    <div class="kulliyyah">Kulliyyah of Information and Communication Technology</div>
    <div class="kulliyyah">International Islamic University Malaysia</div>
  </div>

  @php
    $ccLines = collect(preg_split('/\R/', (string) ($content['cc_line'] ?? '')))
        ->map(fn ($line) => trim($line))
        ->filter()
        ->values();
  @endphp
  @if ($ccLines->isNotEmpty())
    <table class="block" style="margin-top: 13pt; font-size: 9pt;">
      @foreach ($ccLines as $index => $line)
        <tr>
          <td style="width: 18pt; vertical-align: top;">{{ $index === 0 ? 'cc:' : '' }}</td>
          <td style="vertical-align: top;">{{ $line }}</td>
        </tr>
      @endforeach
    </table>
  @endif
</body>
</html>
