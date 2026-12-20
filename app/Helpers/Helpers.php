<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    /**
     * Retrieve a cached application setting by key.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::get($key, $default);
        } catch (\Throwable $e) {
            return $default;
        }
    }
}

if (! function_exists('format_ngn')) {
    /**
     * Format a Nigerian Naira amount (whole Naira, not kobo).
     */
    function format_ngn(int|float|string|null $amount, bool $includeDecimals = false): string
    {
        if ($amount === null || $amount === '' || ! is_numeric($amount)) {
            return '₦0';
        }

        return '₦' . number_format((float) $amount, $includeDecimals ? 2 : 0);
    }
}

if (! function_exists('normalize_ng_phone')) {
    /**
     * Normalize a Nigerian phone number to E.164 format (+234...).
     */
    function normalize_ng_phone(?string $phone): string
    {
        if (! $phone) {
            return '';
        }

        $digits = preg_replace('/[^\d]/', '', $phone);
        if (! $digits) {
            return '';
        }

        if (str_starts_with($digits, '234') && strlen($digits) >= 13) {
            return '+' . $digits;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '+234' . substr($digits, 1);
        }

        if (strlen($digits) === 10 && in_array($digits[0], ['7', '8', '9'], true)) {
            return '+234' . $digits;
        }

        return '+' . $digits;
    }
}

if (! function_exists('whatsapp_url')) {
    /**
     * Build a wa.me link using a normalized phone number and optional pre-filled message.
     */
    function whatsapp_url(?string $phone, string $message = ''): string
    {
        $fallback = (string) setting('contact.whatsapp', '+234 800 000 0000');
        $normalized = preg_replace('/[^\d]/', '', normalize_ng_phone($phone ?: $fallback ?: '+2348000000000'));
        $query = $message !== '' ? '?text=' . rawurlencode($message) : '';

        return "https://wa.me/{$normalized}{$query}";
    }
}

if (! function_exists('notification_recipients')) {
    /**
     * Return validated notification email recipients for a setting key,
     * falling back to the public contact email and logging a warning if empty.
     *
     * @return array<int, string>
     */
    function notification_recipients(string $settingKey = 'notifications.request_emails'): array
    {
        $raw = Setting::getArray($settingKey, []);
        $valid = array_values(array_unique(array_filter(
            array_map(fn ($e) => trim((string) $e), $raw),
            fn ($e) => $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)
        )));

        if (! empty($valid)) {
            return $valid;
        }

        $fallback = trim((string) Setting::get('contact.email', ''));
        if ($fallback !== '' && filter_var($fallback, FILTER_VALIDATE_EMAIL)) {
            \Illuminate\Support\Facades\Log::warning("Setting '{$settingKey}' is empty; falling back to contact.email ({$fallback}).");

            return [$fallback];
        }

        \Illuminate\Support\Facades\Log::warning("No valid notification email configured for '{$settingKey}' or 'contact.email'.");

        return [];
    }
}
