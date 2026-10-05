@props(['url'])
<tr>
<td class="header" bgcolor="#151820" style="background-color: #151820;">
<a href="{{ $url }}" target="_blank" rel="noopener" style="display: inline-block;">
<img src="cid:{{ \App\Notifications\Messages\CorexMailMessage::LOGO_CID }}" class="logo" width="32" height="32" alt="">
<span class="brand-name">{{ $slot }}</span>
</a>
</td>
</tr>
