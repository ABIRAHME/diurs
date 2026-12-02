# Research paper summarizer setup

The home page summarizer sends valid PDF and TXT uploads to Google's Gemini API using the server-side `gemini-3.5-flash-lite` model, with `gemini-3.5-flash` as an overload fallback. The original file is never copied into the project; PHP's temporary upload is unlinked after processing. A structured-analysis cache stores the report and coverage checklist for 30 days under `storage/research-ai/`, keyed by the SHA-256 hash of the uploaded file. It never stores the uploaded document.

## API key

Add this to the server's `.env` file (the project root `.env` is already excluded from Git):

```dotenv
GEMINI_API_KEY=your_google_ai_studio_api_key
APP_RATE_LIMIT_SECRET=use_a_long_random_secret_here
```

Create a key in Google AI Studio and keep it server-side. Do not put it in JavaScript, a public directory, or a committed file. If Apache does not load `.env` automatically, this app's `config/bootstrap.php` reads the project root `.env` file. On other hosts, process environment variables can be used instead. Use a long random `APP_RATE_LIMIT_SECRET` to make the IP-hash identifiers resistant to guessing. Restart PHP-FPM/Apache after changing process environment variables.

## PHP and web server limits

Use PHP 8.2 or newer with `fileinfo`, `curl`, and `mbstring` enabled. This checkout's `.htaccess` sets the upload and timeout values for its current Apache `mod_php` setup. If deploying on PHP-FPM or Nginx, remove the `.htaccess` `php_value` lines and set the same values in the PHP-FPM pool or server `php.ini`; Nginx also needs a matching request-body limit:

```ini
file_uploads = On
upload_max_filesize = 10M
post_max_size = 12M
max_file_uploads = 5
max_execution_time = 180
memory_limit = 256M
```

`post_max_size` is higher than 10 MB to leave room for multipart form data. Keep the reverse proxy/web server request-body limit at 12 MB or higher. The application still rejects files over 10 MiB. Storage must be writable by the PHP worker; `storage/.htaccess` denies direct HTTP access to the cached summaries and rate-limit records. On Nginx, also deny requests to `/storage/` at the server level, because `.htaccess` is Apache-only.

## Abuse controls and caching

The endpoint requires the site's session CSRF token, a one-time addition challenge issued by the home page, and an empty honeypot field. It enforces a 60-second session cooldown, a 60-second IP cooldown, and a maximum of five requests per IP per hour. IP addresses are only stored as keyed hashes in the private rate-limit directory. Matching file content reuses the structured analysis for 30 days; cache entries never contain the uploaded document. A new prompt/cache version should use a new cache filename prefix when the analysis format changes.

The browser displays an informational notice before upload. Users should not upload confidential or unpublished research unless they have permission to share it with Google's Gemini API.
