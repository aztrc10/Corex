<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>{{ config('app.name') }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="dark">
<meta name="supported-color-schemes" content="dark">
<style>
:root {
color-scheme: dark;
supported-color-schemes: dark;
}

@media only screen and (max-width: 600px) {
.inner-body {
width: 100% !important;
}

.header {
padding: 20px 24px !important;
}

.inner-body .content-cell {
padding: 30px 24px !important;
}

.footer {
width: 100% !important;
}
}
</style>
{!! $head ?? '' !!}
</head>
<body bgcolor="#090a0c" style="background-color: #090a0c; color: #c2c6d7;">
@isset($preheader)
<div style="display: none; max-height: 0; overflow: hidden; mso-hide: all; font-size: 1px; line-height: 1px; color: #090a0c; opacity: 0;">{!! $preheader !!}</div>
@endisset

<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation" bgcolor="#090a0c" style="background-color: #090a0c;">
<tr>
<td align="center" bgcolor="#090a0c" style="background-color: #090a0c;">
<table class="content" width="100%" cellpadding="0" cellspacing="0" role="presentation" bgcolor="#090a0c" style="background-color: #090a0c;">
<!-- Email Body -->
<tr>
<td class="body" width="100%" cellpadding="0" cellspacing="0" style="border: hidden !important; background-color: #090a0c;" bgcolor="#090a0c">
<table class="inner-body" align="center" width="560" cellpadding="0" cellspacing="0" role="presentation" bgcolor="#111318" style="background-color: #111318;">
{!! $header ?? '' !!}

<!-- Body content -->
<tr>
<td class="content-cell" bgcolor="#111318" style="background-color: #111318; color: #c2c6d7;">
{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
</tr>
</table>
</td>
</tr>

{!! $footer ?? '' !!}
</table>
</td>
</tr>
</table>
</body>
</html>
