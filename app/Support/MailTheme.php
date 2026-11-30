<?php

namespace App\Support;

/**
 * Colours, fonts and text direction for the HTML emails. Email clients ignore
 * most CSS, so the templates use tables and inline styles; they unpack these
 * values with @php extract(\App\Support\MailTheme::vars($isRtl)) @endphp.
 */
class MailTheme
{
    public static function vars(bool $isRtl): array
    {
        return [
            'dir' => $isRtl ? 'rtl' : 'ltr',
            'start' => $isRtl ? 'right' : 'left',
            'end' => $isRtl ? 'left' : 'right',
            'font' => $isRtl
                ? "Tahoma, 'Segoe UI', Arial, sans-serif"
                : "-apple-system, 'Segoe UI', Helvetica, Arial, sans-serif",
            'headingFont' => $isRtl
                ? "Tahoma, 'Segoe UI', Arial, sans-serif"
                : "Georgia, 'Times New Roman', serif",
            'dark' => '#1F1D20',
            'muted' => '#6B5F4E',
            'line' => '#EDE8DD',
            'bg' => '#F4EEE4',
            'panel' => '#FBF8F3',
            'accent' => '#C34F2E',
            'gold' => '#B08D57',
            'goldLight' => '#E2C79A',
        ];
    }
}
