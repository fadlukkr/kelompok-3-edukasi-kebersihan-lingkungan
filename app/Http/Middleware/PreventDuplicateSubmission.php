<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PreventDuplicateSubmission
{
    /**
     * Durasi cooldown default (dalam detik) untuk mencegah pengiriman data ganda.
     */
    public const int DEFAULT_COOLDOWN_SECONDS = 10;

    /**
     * Cegah pengiriman ulang form/request dengan payload identik selama masa cooldown.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, int $cooldownSeconds = self::DEFAULT_COOLDOWN_SECONDS): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $cooldownSeconds = max(1, $cooldownSeconds);
        $cacheKey = $this->buildCacheKey($request);
        $expiresAt = now()->addSeconds($cooldownSeconds)->getTimestamp();

        if (! Cache::add($cacheKey, $expiresAt, $cooldownSeconds)) {
            $storedExpiresAt = Cache::get($cacheKey);
            $remainingSeconds = is_numeric($storedExpiresAt)
                ? max(1, (int) $storedExpiresAt - now()->getTimestamp())
                : $cooldownSeconds;

            $message = "Data yang sama baru saja dikirim. Silakan tunggu {$remainingSeconds} detik sebelum mengirim ulang.";

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                    'cooldown_seconds' => $remainingSeconds,
                ], 429)->header('Retry-After', (string) $remainingSeconds);
            }

            return back()
                ->withInput(Arr::except($request->input(), ['_token', '_method', 'password', 'password_confirmation']))
                ->with('error', $message)
                ->with('cooldown_seconds', $remainingSeconds);
        }

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            Cache::forget($cacheKey);

            throw $e;
        }

        if ($this->shouldReleaseCooldown($request, $response)) {
            Cache::forget($cacheKey);
        }

        return $response;
    }

    /**
     * Bangun kunci cache unik dari identitas pengirim, method, path, dan payload ternormalisasi.
     */
    private function buildCacheKey(Request $request): string
    {
        $fingerprint = [
            'actor' => $this->resolveActorKey($request),
            'method' => $request->method(),
            'path' => $request->path(),
            'payload' => $this->normalizePayload($request->except(['_token', '_method'])),
        ];

        $encoded = json_encode($fingerprint, JSON_UNESCAPED_UNICODE);

        return 'prevent_duplicate_submission:'.hash('sha256', is_string($encoded) ? $encoded : serialize($fingerprint));
    }

    /**
     * Tentukan identitas pengirim agar cooldown terisolasi per akun atau IP.
     */
    private function resolveActorKey(Request $request): string
    {
        if (Auth::guard('admin')->check()) {
            return 'admin:'.Auth::guard('admin')->id();
        }

        if (Auth::guard('web')->check()) {
            return 'web:'.Auth::guard('web')->id();
        }

        if ($request->user() !== null) {
            return 'user:'.class_basename($request->user()).':'.$request->user()->getAuthIdentifier();
        }

        return 'ip:'.($request->ip() ?? 'unknown');
    }

    /**
     * Normalisasi payload secara rekursif agar urutan key konsisten dan file terwakili metadata-nya.
     */
    private function normalizePayload(mixed $value): mixed
    {
        if ($value instanceof UploadedFile) {
            return [
                '__file' => true,
                'name' => $value->getClientOriginalName(),
                'size' => $value->isValid() ? $value->getSize() : 0,
                'mime' => $value->getClientMimeType(),
            ];
        }

        if (is_array($value)) {
            ksort($value);

            foreach ($value as $key => $item) {
                $value[$key] = $this->normalizePayload($item);
            }

            return $value;
        }

        return $value;
    }

    /**
     * Tentukan apakah cooldown harus dilepas karena request gagal diproses atau gagal validasi.
     */
    private function shouldReleaseCooldown(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() >= 400) {
            return true;
        }

        if (property_exists($response, 'exception') && $response->exception instanceof Throwable) {
            return true;
        }

        if ($response->isRedirection() && $request->hasSession()) {
            $newFlashKeys = $request->session()->get('_flash.new', []);

            if (is_array($newFlashKeys) && in_array('errors', $newFlashKeys, true)) {
                $errors = $request->session()->get('errors');

                if ($errors instanceof ViewErrorBag && $errors->any()) {
                    return true;
                }
            }
        }

        return false;
    }
}
