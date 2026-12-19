@php($quotaMb = config('hostcon.site_quota_mb'))
{{ $quotaMb % 1024 === 0 ? ($quotaMb / 1024).' GB' : $quotaMb.' MB' }} de almacenamiento Cloud9 por sitio