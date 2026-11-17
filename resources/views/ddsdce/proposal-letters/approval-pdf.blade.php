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
    .greeting-ar {
      display: block;
      height: 22pt;
      margin: 13pt 0 13pt;
    }
    .thanks-ar {
      height: 14pt;
      width: 26pt;
      vertical-align: -3pt;
    }
    .justify {
      text-align: justify;
    }
    .title {
      font-weight: bold;
      margin: 13pt 0 13pt;
    }
    .programme-table td {
      padding: 0 8pt 2pt 0;
      vertical-align: top;
    }
    .programme-table .lbl {
      width: 108pt;
    }
    .programme-table .colon {
      width: 10pt;
    }
    .programme-table .value {
      font-weight: bold;
    }
    .conditions {
      margin: 0 0 13pt;
    }
    .conditions td {
      vertical-align: top;
      padding: 0 0 2pt 0;
    }
    .conditions .lbl {
      width: 18pt;
    }
    .signature {
      margin-top: 10px;
    }
    .signature .name-wrap {
      display: inline-block;
    }
    .signature .signature-image-wrap {
      margin-bottom: -28px;
      text-align: center;
    }
    .signature-image {
      height: 110px;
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
    {{ $content['recipient_name'] }}@if (! empty($content['recipient_matric'])) / {{ $content['recipient_matric'] }}@endif<br />
    @if (! empty($content['recipient_position'])){{ $content['recipient_position'] }}<br />@endif
    {{ $content['programme_name'] }}<br />
    {{ $content['society_name'] }}
  </div>

  <p>Assalamualaikum wrt. wbt.</p>

  <!-- <img
    class="greeting-ar"
    src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/img/templates/approval-greeting-ar.png'))) }}" /> -->

  <div class="block">Dear Br. / Sr.,</div>

  <div class="title">APPROVAL OF STUDENT’S PROGRAMME</div>

  <div class="block justify">
    We are delighted to inform you that the Kulliyyah has approved your proposal to organise the following programme:
  </div>

  <table class="programme-table block">
    <tr>
      <td class="lbl">Name of programme</td>
      <td class="colon">:</td>
      <td class="value">{{ $content['programme_name'] }}</td>
    </tr>
    <tr>
      <td class="lbl">Date</td>
      <td class="colon">:</td>
      <td class="value">{{ \App\Models\ProposalLetter::formatDateRange($content['programme_date'] ?? null, $content['programme_end_date'] ?? null, false) ?? '-' }}</td>
    </tr>
    <tr>
      <td class="lbl">Venue</td>
      <td class="colon">:</td>
      <td class="value">{{ $content['venue'] ?: '-' }}</td>
    </tr>
  </table>

  <div class="block">Please be informed that this approval is subject to the following conditions:</div>

  <table class="conditions">
    @foreach ($content['conditions'] as $index => $condition)
      <tr>
        <td class="lbl">{{ chr(97 + $index) }})</td>
        <td class="justify">{{ $condition }}</td>
      </tr>
    @endforeach
  </table>

  <div class="block">
    Thank you, Wassalam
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
</body>
</html>
