<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * SanitizeInput middleware
 *
 * - Trims and normalizes whitespace in all string inputs
 * - Strips HTML tags to mitigate XSS
 * - Skips sensitive fields (passwords) and file uploads
 *
 * Applied globally (configured in bootstrap/app.php) to sanitize all web inputs.
 */
class SanitizeInput
{
    /**
     * Keys that should not be sanitized (left exactly as provided).
     * Adjust this list as needed.
     *
     * @var array<string>
     */
    protected array $excludeKeys = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',

        // CSRF and method spoofing tokens must never be altered
        '_token',
        '_method',
        'X-CSRF-TOKEN',
        'csrf-token',

        // common file inputs
        'avatar',
        'photo',
        'file',
        'upload',
        
        // Name field - preserve exactly as typed to allow normal spacing
        'name',
    ];

    /**
     * Keys that should only be lightly sanitized (trim and strip tags, but preserve spaces).
     *
     * @var array<string>
     */
    protected array $lightSanitizeKeys = [
        'address',
        'sitio',
    ];

    public function handle(Request $request, Closure $next)
    {
        // Skip sanitization for logout POST to avoid CSRF token issues
        if ($request->isMethod('post') && $request->routeIs('logout')) {
            return $next($request);
        }

        if ($this->shouldSanitize($request)) {
            $sanitized = $this->sanitizeArray($request->all());
            $request->merge($sanitized);
        }

        return $next($request);
    }

    protected function shouldSanitize(Request $request): bool
    {
        // Always sanitize web requests (GET/POST/PUT/PATCH/DELETE)
        // You could narrow this down by Content-Type or route if needed.
        return true;
    }

    /**
     * Recursively sanitize input arrays.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function sanitizeArray(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array($key, $this->excludeKeys, true)) {
                // Leave sensitive values unchanged
                continue;
            }

            if ($value instanceof UploadedFile) {
                // Do not touch file uploads
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->sanitizeArray($value);
                continue;
            }

            if (is_string($value)) {
                // Use light sanitization for fields that need to preserve spacing
                if (in_array($key, $this->lightSanitizeKeys, true)) {
                    $data[$key] = $this->lightSanitizeString($value);
                } else {
                    $data[$key] = $this->sanitizeString($value);
                }
            }
        }

        return $data;
    }

    /**
     * Sanitize a string: normalize spaces, remove control chars, trim, and strip HTML tags.
     */
    protected function sanitizeString(string $value): string
    {
        // Replace non-breaking space with a normal space
        $value = str_replace("\xC2\xA0", ' ', $value);

        // Remove control characters (except whitespace)
        $clean = preg_replace('/[^\PC\s]/u', '', $value);
        if ($clean !== null) {
            $value = $clean;
        }

        // Collapse multiple whitespace into a single space
        $collapsed = preg_replace('/\s+/u', ' ', $value);
        if ($collapsed !== null) {
            $value = $collapsed;
        }

        $value = trim($value);

        // Strip HTML tags to reduce XSS vectors (Blade escapes output by default, this is defense-in-depth)
        $value = strip_tags($value);

        return $value;
    }

    /**
     * Light sanitization: remove control chars, trim, and strip HTML tags, but preserve normal spacing.
     * Used for fields like names and addresses where spacing matters.
     */
    protected function lightSanitizeString(string $value): string
    {
        // Replace non-breaking space with a normal space
        $value = str_replace("\xC2\xA0", ' ', $value);

        // Remove control characters (except whitespace)
        $clean = preg_replace('/[^\PC\s]/u', '', $value);
        if ($clean !== null) {
            $value = $clean;
        }

        // Only normalize line breaks and tabs to spaces, but preserve regular spaces
        $normalized = preg_replace('/[\r\n\t]+/u', ' ', $value);
        if ($normalized !== null) {
            $value = $normalized;
        }

        $value = trim($value);

        // Strip HTML tags to reduce XSS vectors
        $value = strip_tags($value);

        return $value;
    }
}
