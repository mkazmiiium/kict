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
    .details-table td {
      padding: 0 8pt 2pt 0;
      vertical-align: top;
    }
    .details-table .lbl {
      width: 90pt;
    }
    .details-table .colon {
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

  @php
    // Typed as "br", "Sr", "Br/Sr." etc. — normalised so the address line
    // reads "BR. NAME" and the greeting reads "Dear Br.," with one full stop.
    $salutation = rtrim(trim((string) $content['recipient_salutation']), '.');
  @endphp

  <div class="block" style="margin-top: 14pt;">
    <strong>{{ strtoupper($salutation) }}. {{ $content['recipient_name'] }}</strong><br />
    @if (! empty($content['recipient_lines']))
      @foreach (preg_split('/\R/', $content['recipient_lines']) as $line)
        @continue(trim($line) === '')
        {{ trim($line) }}<br />
      @endforeach
    @endif
  </div>

  <p>Assalamualaikum wrt. wbt.</p>

  <div class="block">Dear {{ ucwords(strtolower($salutation), '/ ') }}.,</div>

  @if ($content['appointment_type'] === 'accompanying_lecturer')
    <div class="title">APPOINTMENT AS ACCOMPANYING LECTURER</div>

    <div class="block">May this letter find you in the best of health and iman.</div>

    <div class="block justify">
      With reference to the above matter, I would like to appoint you as the accompanying lecturer for the student programme as per the details below:
    </div>

    <table class="details-table block">
      <tr>
        <td class="lbl">Programme</td>
        <td class="colon">:</td>
        <td>{{ $content['programme_title'] }}</td>
      </tr>
      <tr>
        <td class="lbl">Date</td>
        <td class="colon">:</td>
        <td>{{ ! empty($content['event_date']) ? \Carbon\Carbon::parse($content['event_date'])->format('jS F Y') : '-' }}</td>
      </tr>
      <tr>
        <td class="lbl">Venue</td>
        <td class="colon">:</td>
        <td>{{ $content['venue'] ?: '-' }}</td>
      </tr>
      @if (! empty($content['participant_count']))
        <tr>
          <td class="lbl">No. of students</td>
          <td class="colon">:</td>
          <td>{{ $content['participant_count'] }}</td>
        </tr>
      @endif
    </table>
  @else
    <div class="title">APPOINTMENT AS PROGRAMME MANAGER</div>

    <div class="block justify">
      We are pleased to inform you that you have been appointed as programme manager for the {{ $content['programme_title'] }}@if (! empty($content['venue'])) at {{ $content['venue'] }}@endif.
    </div>

    @if (! empty($content['effective_from']))
      <div class="block justify">
        This appointment is effective from {{ \Carbon\Carbon::parse($content['effective_from'])->format('j F') }} to {{ ! empty($content['effective_to']) ? \Carbon\Carbon::parse($content['effective_to'])->format('j F Y') : \Carbon\Carbon::parse($content['effective_from'])->format('j F Y') }}.
      </div>
    @endif
  @endif

  @if (! empty($content['notes']))
    @foreach (preg_split('/\n\s*\n/', trim($content['notes'])) as $paragraph)
      <div class="block justify">{{ trim($paragraph) }}</div>
    @endforeach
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
