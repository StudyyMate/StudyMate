<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use ZipArchive;

class GeminiQuizService
{
    /**
     * Generate tepat 10 soal kuis pilihan ganda berformat JSON dari file PDF/DOCX/DOC
     * menggunakan Google Gemini API.
     *
     * - PDF  : dikirim langsung ke Gemini API melalui inline_data (base64).
     * - DOCX : diekstrak teksnya terlebih dahulu lewat ZipArchive PHP bawaan, lalu dikirim ke Gemini API.
     * - DOC  : ekstraksi teks fallback untuk dokumen teks sederhana.
     *
     * @return array{judul_kuis: string, soal: array<int, array<string, mixed>>}
     */
    public function generateQuizFromFile(UploadedFile $file, string $fallbackTitle = 'Kuis Evaluasi Belajar'): array
    {
        $apiKey = (string) config('services.gemini.key');
        $model  = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');

        if (trim($apiKey) === '') {
            throw new RuntimeException('Konfigurasi GEMINI_API_KEY belum diisi pada file .env.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $cleanFallbackTitle = trim($originalName) !== '' ? 'Kuis ' . $originalName : $fallbackTitle;

        $prompt = $this->buildPrompt($cleanFallbackTitle);
        $parts = [];

        if ($extension === 'pdf') {
            $rawBytes = file_get_contents($file->getRealPath());
            if ($rawBytes === false || $rawBytes === '') {
                throw new RuntimeException('File PDF tidak dapat dibaca.');
            }

            $parts[] = [
                'inline_data' => [
                    'mime_type' => 'application/pdf',
                    'data'      => base64_encode($rawBytes),
                ],
            ];
            $parts[] = ['text' => $prompt];
        } elseif ($extension === 'docx') {
            $extractedText = $this->extractDocxText($file->getRealPath());
            if (mb_strlen(trim($extractedText)) < 50) {
                throw new RuntimeException('Isi teks pada file DOCX terlalu sedikit atau tidak dapat diekstrak.');
            }

            $trimmedText = mb_substr($extractedText, 0, 35000);
            $parts[] = [
                'text' => $prompt . "\n\n=== ISI MATERI PEMBELAJARAN ===\n" . $trimmedText,
            ];
        } elseif ($extension === 'doc') {
            $extractedText = $this->extractLegacyDocText($file->getRealPath());
            if (mb_strlen(trim($extractedText)) < 80) {
                throw new RuntimeException('Format .doc lama sulit dibaca. Silakan simpan ulang sebagai PDF atau DOCX lalu unggah kembali.');
            }

            $trimmedText = mb_substr($extractedText, 0, 35000);
            $parts[] = [
                'text' => $prompt . "\n\n=== ISI MATERI PEMBELAJARAN ===\n" . $trimmedText,
            ];
        } else {
            throw new RuntimeException('Format berkas tidak didukung. Gunakan file PDF, DOC, atau DOCX.');
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        // Perpanjang batas eksekusi PHP untuk pemrosesan PDF besar & retry otomatis jika Gemini 503
        @set_time_limit(180);

        $payload = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => $parts,
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.4,
                'responseMimeType' => 'application/json',
                'responseSchema'   => [
                    'type'       => 'OBJECT',
                    'properties' => [
                        'judul_kuis' => ['type' => 'STRING'],
                        'soal'       => [
                            'type'  => 'ARRAY',
                            'items' => [
                                'type'       => 'OBJECT',
                                'properties' => [
                                    'topic'  => ['type' => 'STRING'],
                                    'weight' => [
                                        'type' => 'STRING',
                                        'enum' => ['Mudah', 'Sedang', 'Sulit'],
                                    ],
                                    'text' => ['type' => 'STRING'],
                                    'code' => [
                                        'type'     => 'STRING',
                                        'nullable' => true,
                                    ],
                                    'opts' => [
                                        'type'  => 'ARRAY',
                                        'items' => ['type' => 'STRING'],
                                    ],
                                    'ans' => ['type' => 'INTEGER'],
                                ],
                                'required' => ['topic', 'weight', 'text', 'opts', 'ans'],
                            ],
                        ],
                    ],
                    'required' => ['judul_kuis', 'soal'],
                ],
            ],
        ];

        $maxAttempts = 3;
        $retryDelays = [2, 4];
        $response = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = Http::timeout(75)
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                        'Content-Type'   => 'application/json',
                    ])
                    ->post($endpoint, $payload);
            } catch (\Throwable $e) {
                Log::warning("Gemini API connection error (attempt {$attempt}/{$maxAttempts}): " . $e->getMessage());
                if ($attempt < $maxAttempts) {
                    sleep($retryDelays[$attempt - 1] ?? 2);
                    continue;
                }
                throw new RuntimeException('Gagal terhubung ke layanan AI. Periksa koneksi internet dan coba lagi.');
            }

            // Retry otomatis jika server Gemini sedang sibuk / overload (503, 502, 504, 500)
            if (in_array($response->status(), [500, 502, 503, 504], true)) {
                Log::warning("Gemini API transient error HTTP {$response->status()} (attempt {$attempt}/{$maxAttempts})", [
                    'body' => mb_substr($response->body(), 0, 300),
                ]);
                if ($attempt < $maxAttempts) {
                    sleep($retryDelays[$attempt - 1] ?? 2);
                    continue;
                }
                throw new RuntimeException('Server AI Gemini sedang sibuk sementara (HTTP ' . $response->status() . '). Silakan tunggu beberapa detik lalu coba lagi.');
            }

            break;
        }

        if ($response->status() === 429) {
            Log::warning('Gemini API rate limit exceeded: ' . $response->body());
            throw new RuntimeException('Batas permintaan AI sementara tercapai. Silakan tunggu beberapa saat lalu coba lagi.');
        }

        if (!$response->successful()) {
            Log::error('Gemini API HTTP error', [
                'status' => $response->status(),
                'body'   => mb_substr($response->body(), 0, 500),
            ]);
            throw new RuntimeException('Gagal memproses materi dengan AI (HTTP ' . $response->status() . '). Silakan coba lagi.');
        }

        $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (!is_string($rawText) || trim($rawText) === '') {
            Log::error('Gemini API empty candidate response', ['json' => $response->json()]);
            throw new RuntimeException('AI tidak mengembalikan soal kuis. Pastikan materi dapat dibaca lalu coba lagi.');
        }

        // Bersihkan kemungkinan markdown fence jika ada
        $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($rawText));
        $decoded = json_decode((string) $cleanJson, true);

        if (!is_array($decoded) || !isset($decoded['soal']) || !is_array($decoded['soal'])) {
            Log::error('Gemini API invalid JSON payload', ['raw' => mb_substr($rawText, 0, 500)]);
            throw new RuntimeException('Format soal dari AI tidak valid. Silakan coba unggah ulang materi.');
        }

        $normalizedQuestions = $this->normalizeQuestions($decoded['soal']);
        if (count($normalizedQuestions) < 1) {
            throw new RuntimeException('AI gagal menghasilkan soal kuis yang valid dari materi ini.');
        }

        $judulKuis = trim((string) ($decoded['judul_kuis'] ?? ''));
        if ($judulKuis === '') {
            $judulKuis = $cleanFallbackTitle;
        }

        return [
            'judul_kuis' => mb_substr($judulKuis, 0, 255),
            'soal'       => $normalizedQuestions,
        ];
    }

    /**
     * Susun instruksi prompt untuk Gemini menghasilkan tepat 10 soal pilihan ganda.
     */
    protected function buildPrompt(string $fallbackTitle): string
    {
        return <<<PROMPT
Kamu adalah asisten evaluasi belajar untuk mahasiswa Indonesia (StudyMate).
Analisis materi pembelajaran yang diberikan dan buatkan TEPAT 10 soal kuis pilihan ganda dalam Bahasa Indonesia yang menguji pemahaman konsep dari materi tersebut.

Aturan wajib:
1. Jumlah soal HARUS tepat 10 butir (tidak kurang, tidak lebih).
2. Setiap soal memiliki tepat 4 pilihan jawaban pada array "opts" (urutan A, B, C, D) tanpa awalan huruf "A." / "B.".
3. Field "ans" adalah indeks jawaban benar berbasis 0 (0 untuk pilihan pertama, 1 kedua, 2 ketiga, 3 keempat).
4. Field "topic" berisi sub-topik singkat (2-4 kata).
5. Field "weight" bernilai salah satu dari: "Mudah", "Sedang", atau "Sulit" (seimbangkan tingkat kesulitannya).
6. Field "code" hanya diisi jika soal memang membutuhkan potongan kode/rumus singkat; jika tidak, isi null.
7. Field "judul_kuis" berisi judul kuis singkat yang relevan dengan materi (fallback: "{$fallbackTitle}").
8. Semua soal harus benar-benar bersumber dari materi yang diberikan, jelas, akurat, dan tidak ambigu.
PROMPT;
    }

    /**
     * Ekstrak teks bersih dari file DOCX menggunakan ZipArchive PHP bawaan.
     */
    protected function extractDocxText(string $filePath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File DOCX rusak atau tidak dapat dibuka.');
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xmlContent === false) {
            throw new RuntimeException('Struktur file DOCX tidak valid.');
        }

        $xmlContent = str_replace(['</w:p>', '</w:tr>'], ["\n", "\n"], $xmlContent);
        $xmlContent = str_replace('</w:tc>', ' | ', $xmlContent);
        $plain = strip_tags($xmlContent);
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $plain = preg_replace("/[ \t]+/", ' ', $plain);
        $plain = preg_replace("/\n{3,}/", "\n\n", (string) $plain);

        return trim((string) $plain);
    }

    /**
     * Ekstraksi teks fallback sederhana untuk file .doc (format biner lama).
     */
    protected function extractLegacyDocText(string $filePath): string
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            return '';
        }

        // Ambil segmen teks ASCII/UTF-8 yang dapat dibaca
        preg_match_all('/[\x20-\x7E\r\n]{8,}/', $raw, $matches);
        $text = implode("\n", $matches[0] ?? []);
        $text = preg_replace("/\s+/", ' ', $text);

        return trim((string) $text);
    }

    /**
     * Validasi dan normalisasi daftar soal JSON dari Gemini.
     *
     * @param array<int, mixed> $rawQuestions
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeQuestions(array $rawQuestions): array
    {
        $normalized = [];

        foreach ($rawQuestions as $item) {
            if (!is_array($item)) {
                continue;
            }

            $text = trim((string) ($item['text'] ?? ''));
            $opts = $item['opts'] ?? [];
            $ans  = isset($item['ans']) ? (int) $item['ans'] : -1;

            if ($text === '' || !is_array($opts) || count($opts) < 4) {
                continue;
            }

            $cleanOpts = array_values(array_map(
                fn ($opt) => trim((string) $opt),
                array_slice($opts, 0, 4)
            ));

            if (in_array('', $cleanOpts, true)) {
                continue;
            }

            if ($ans < 0 || $ans > 3) {
                $ans = 0;
            }

            $weight = (string) ($item['weight'] ?? 'Sedang');
            if (!in_array($weight, ['Mudah', 'Sedang', 'Sulit'], true)) {
                $weight = 'Sedang';
            }

            $code = $item['code'] ?? null;
            if (!is_string($code) || trim($code) === '' || strtolower(trim($code)) === 'null') {
                $code = null;
            }

            $normalized[] = [
                'topic'  => trim((string) ($item['topic'] ?? 'Materi Belajar')) ?: 'Materi Belajar',
                'weight' => $weight,
                'text'   => $text,
                'code'   => $code,
                'opts'   => $cleanOpts,
                'ans'    => $ans,
            ];

            if (count($normalized) === 10) {
                break;
            }
        }

        return $normalized;
    }
}
