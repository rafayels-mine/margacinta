<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

/**
 * Klien ringan untuk Google AI Studio (Gemini) REST API.
 *
 * Tujuannya cuma memberi USULAN AI pada perhitungan biaya, margin, dan
 * rekomendasi harga. Semua hasil AI harus diperiksa dan diubah/ditolak
 * oleh pengguna sebelum disimpan (BR-07). API tidak boleh menetapkan harga
 * atau mengubah alokasi secara otomatis tanpa persetujuan.
 *
 * API key didapatkan dari Google AI Studio: https://aistudio.google.com/apikey
 * Variabel lingkungan: GEMINI_API_KEY (wajib), GEMINI_MODEL (default gemini-3.5-flash-lite, gratis).
 */
class GeminiService
{
    public function __construct(
        private Client $http,
        private string $apiKey,
        private string $model,
        private string $baseUrl,
        private int $timeout,
    ) {}

    /**
     * Kirim prompt teks ke Gemini dan ambil balasan teksnya.
     *
     * @return string|null Balasan AI, atau null jika API tidak tersedia/gagal.
     */
    public function generate(string $prompt, ?string $systemInstruction = null): ?string
    {
        if ($this->apiKey === '') {
            return null;
        }

        try {
            $payload = [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'temperature' => 0.3,
                    'maxOutputTokens' => 512,
                ],
            ];
            if ($systemInstruction !== null && $systemInstruction !== '') {
                $payload['systemInstruction'] = ['parts' => [['text' => $systemInstruction]]];
            }

            $res = $this->http->post("{$this->baseUrl}/models/{$this->model}:generateContent", [
                'timeout' => $this->timeout,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-goog-api-key' => $this->apiKey,
                ],
                'json' => $payload,
            ]);

            $data = json_decode((string) $res->getBody(), true);
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

            return $text === null || $text === '' ? null : trim($text);
        } catch (RequestException $e) {
            Log::warning('Gemini API gagal: '.$e->getMessage());

            return null;
        } catch (\Throwable $e) {
            Log::warning('Gemini API error: '.$e->getMessage());

            return null;
        }
    }

    /** Apakah AI aktif (api key terisi)? */
    public function aktif(): bool
    {
        return $this->apiKey !== '';
    }

    /** @return array{string|null, string|null} [respons, error] */
    public function generateDenganValidasi(string $prompt): array
    {
        if ($this->apiKey === '') {
            return [null, 'API key Gemini belum diatur (GEMINI_API_KEY).'];
        }

        try {
            $res = $this->http->post("{$this->baseUrl}/models/{$this->model}:generateContent", [
                'timeout' => $this->timeout,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-goog-api-key' => $this->apiKey,
                ],
                'json' => [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'maxOutputTokens' => 512,
                    ],
                ],
            ]);

            $data = json_decode((string) $res->getBody(), true);
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

            return [$text === null || $text === '' ? null : trim($text), null];
        } catch (RequestException $e) {
            $body = $e->hasResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();

            return [null, 'Gagal menghubungi Gemini: '.$body];
        } catch (\Throwable $e) {
            return [null, 'Error Gemini: '.$e->getMessage()];
        }
    }
}
