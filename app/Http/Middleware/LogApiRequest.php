<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\LineFormatter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Writes one line per API call to {path}/YYYY/MM/DD/success.log or error.log
 * (status 400 and above). Runs outside the routes, so unknown URLs and calls
 * rejected before a controller are logged too.
 */
class LogApiRequest
{
    /**
     * The only fields whose value is written. Anything else, including fields
     * added later or misspelled by the client, may be personal data or a secret.
     */
    private const VISIBLE_FIELDS = [
        'name', 'device_name',
        'idclasa', 'idgrupa', 'clasa', 'grupa', 'stoc', 'page', 'per_page',
        'nrcmd', 'pj', 'idjudet', 'idprod', 'cant', 'pret',
    ];

    private const MASK = '***';

    private const MAX_TEXT_LENGTH = 255;

    private const MAX_DATA_BYTES = 16384;

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);

        $response = $next($request);

        if (config('logging.api.enabled') && $request->is('api/v*') && ! $request->isMethod('OPTIONS')) {
            // A full disk or a locked file must not turn a placed order into an error.
            try {
                $this->write($request, $response, intdiv(hrtime(true) - $startedAt, 1_000_000));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $response;
    }

    private function write(Request $request, Response $response, int $milliseconds): void
    {
        $status = $response->getStatusCode();
        $failed = $status >= 400;
        $name = $failed ? 'error' : 'success';
        $guard = Auth::guard('sanctum');

        $context = [
            // hasUser() does not query: the database may be the reason the call failed.
            'user_id' => $guard->hasUser() ? $guard->user()->getAuthIdentifier() : null,
            'ip' => $request->ip(),
            'request' => $this->limit($this->mask($request->all())),
        ];

        if ($failed) {
            $context['response'] = $this->limit($this->errorDetails($response));
        }

        // Built per call: a date in config/logging.php would be frozen by config:cache.
        Log::build([
            'driver' => 'single',
            'name' => $name,
            'path' => config('logging.api.path').'/'.now()->format('Y/m/d')."/{$name}.log",
            'level' => 'debug',
            'locking' => true,
            'formatter' => LineFormatter::class,
            'formatter_with' => [
                'dateFormat' => 'Y-m-d H:i:s',
                'allowInlineLineBreaks' => false,
                'ignoreEmptyContextAndExtra' => true,
            ],
        ])->log(
            $failed ? 'error' : 'info',
            sprintf('%s /%s %d %dms', $request->method(), $this->shorten($request->path()), $status, $milliseconds),
            $context,
        );
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function mask(array $data): array
    {
        foreach ($data as $key => $value) {
            $data[$key] = match (true) {
                is_array($value) => $this->mask($value),
                $value === null, $value === '' => $value,
                ! in_array($key, self::VISIBLE_FIELDS, true) => self::MASK,
                is_string($value) => $this->shorten($value),
                is_scalar($value) => $value,
                default => self::MASK,
            };
        }

        return $data;
    }

    /**
     * The message of a server error can hold SQL with personal data, so only its
     * origin is written; the details are in laravel.log.
     *
     * @return array<string, mixed>
     */
    private function errorDetails(Response $response): array
    {
        if ($response->getStatusCode() >= 500) {
            $exception = $response->exception ?? null;

            return $exception instanceof Throwable
                ? ['exception' => $exception::class, 'at' => $exception->getFile().':'.$exception->getLine()]
                : [];
        }

        $body = json_decode((string) $response->getContent(), true);

        return is_array($body) ? array_intersect_key($body, ['message' => true, 'errors' => true]) : [];
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>|string
     */
    private function limit(array $data): array|string
    {
        $json = (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        return strlen($json) > self::MAX_DATA_BYTES
            ? mb_strcut($json, 0, self::MAX_DATA_BYTES).'...'
            : $data;
    }

    private function shorten(string $text): string
    {
        return mb_strlen($text) > self::MAX_TEXT_LENGTH
            ? mb_substr($text, 0, self::MAX_TEXT_LENGTH).'...'
            : $text;
    }
}
