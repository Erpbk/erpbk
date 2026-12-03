@php
    $isPdf = false;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $voucherNo ?? 'Receipt Voucher' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body>
@include('receipts.partials.voucher_document_body')
<script>
    window.onload = function () {
        window.focus();
        window.print();
    };
</script>
</body>
</html>
