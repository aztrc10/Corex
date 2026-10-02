@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" target="_blank" rel="noopener" style="display: inline-block;">
<img src="cid:{{ \App\Notifications\Messages\CorexMailMessage::LOGO_CID }}" class="logo" width="40" height="40" alt="">
<span class="brand-name">{{ $slot }}</span>
</a>
</td>
</tr>
