<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Invoice Hotel - {{ $invoice['hotel']['nama'] ?? 'Hotel' }}</title>
<style>
  @page {
    size: A4 portrait;
    margin: 8mm 10mm;
  }

  body {
    margin: 0;
    padding: 0;
    color: #000000;
    background: #ffffff;
  }

  .pdf-folio-sheet {
    width: 100%;
    max-width: 190mm;
    height: 274mm;
    overflow: hidden;
    page-break-inside: avoid;
  }

  .inv-page {
    width: 100%;
  }

  .pdf-page-break {
    page-break-after: always;
  }

  @include('invoice.partials.styles')
</style>
</head>
<body>
  @foreach ($invoice['folios'] as $folio)
    <div class="pdf-folio-sheet {{ !$loop->last ? 'pdf-page-break' : '' }}">
      <div class="inv-page">
        @include('invoice.partials.folio', ['invoice' => $invoice, 'folio' => $folio])
      </div>
    </div>
  @endforeach
</body>
</html>
