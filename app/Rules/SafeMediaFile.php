<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class SafeMediaFile implements ValidationRule
{
    /**
     * Reject executable, markup/SVG, and double-extension filenames (e.g. shell.php.jpg).
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $originalName = strtolower($value->getClientOriginalName());

        // Block dangerous extensions anywhere in the filename segments (catches double extensions)
        if (preg_match('/\.(php\d*|phtml|phar|html|htm|xhtml|svg|svgz|js|mjs|cjs|exe|sh|bash|cgi|pl|py|asp|aspx|jsp|htaccess)(\.|$)/i', $originalName)) {
            $fail('Invalid or unsafe file extension.');
            return;
        }

        $mime = strtolower((string) $value->getMimeType());
        $clientMime = strtolower((string) $value->getClientMimeType());
        $blockedMimes = [
            'image/svg+xml',
            'text/html',
            'application/xhtml+xml',
            'application/javascript',
            'text/javascript',
            'application/x-php',
            'text/x-php',
            'application/x-httpd-php',
        ];

        if (in_array($mime, $blockedMimes, true) || in_array($clientMime, $blockedMimes, true)) {
            $fail('This file type is not allowed for security reasons.');
        }
    }
}
