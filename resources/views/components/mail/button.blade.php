@props(['href', 'dark' => false])
{{-- Button as a padded link inside a table cell, so it keeps its shape in Outlook. --}}
<table role="presentation" cellpadding="0" cellspacing="0" style="display:inline-table;">
    <tr>
        <td style="border-radius:999px; background:{{ $dark ? '#1F1D20' : '#C34F2E' }};">
            <a href="{{ $href }}" style="display:inline-block; padding:15px 32px; border-radius:999px; color:#FFFFFF; font-size:15px; font-weight:bold; text-decoration:none;">{{ $slot }}</a>
        </td>
    </tr>
</table>
