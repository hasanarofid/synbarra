<?php

namespace App\Services\EnglishCoach;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CoachEvaluatorService
{
    /**
     * Evaluate a professional English response (Business Chat or Assessment open prompt).
     *
     * @return array{score: int, your_response: string, better_response: string, why_points: array<int, string>}
     */
    public function evaluateResponse(
        string $prompt,
        string $userResponse,
        string $contextType = 'business_chat',
        string $userLevel = 'intermediate'
    ): array {
        $cleaned = trim($userResponse);
        $geminiKey = (string) config('services.gemini.key');
        $geminiModel = (string) config('services.gemini.model', 'gemini-flash-latest');

        if ($geminiKey !== '' && strlen($cleaned) > 3) {
            try {
                $aiResult = $this->callGemini($geminiKey, $geminiModel, $prompt, $cleaned, $contextType, $userLevel);
                if ($aiResult !== null) {
                    return $aiResult;
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini Coach evaluation fallback triggered', ['error' => $e->getMessage()]);
            }
        }

        return $this->heuristicEvaluate($prompt, $cleaned, $contextType);
    }

    /**
     * @return array{score: int, your_response: string, better_response: string, why_points: array<int, string>}|null
     */
    private function callGemini(
        string $apiKey,
        string $model,
        string $prompt,
        string $userResponse,
        string $contextType,
        string $userLevel
    ): ?array {
        $instruction = "You are Synbarra Speak, an AI English Coach for real-world work (freelancers, programmers, PMs, remote workers). "
            . "Evaluate the learner's reply to the client/work prompt below.\n"
            . "Context: {$contextType} | Learner level: {$userLevel}\n"
            . "Client/Prompt: \"{$prompt}\"\n"
            . "Learner Response: \"{$userResponse}\"\n\n"
            . "Return ONLY valid JSON with keys:\n"
            . "- score: integer 0-100 based on grammar, professional tone, clarity, and relevance.\n"
            . "- better_response: natural, polite, work-ready English version of what the learner meant to say.\n"
            . "- why_points: array of 2 concise bullet points in Bahasa Indonesia explaining why the better_response sounds more natural/professional.";

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $response = Http::timeout(12)->post($url, [
            'contents' => [
                ['parts' => [['text' => $instruction]]],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.3,
            ],
        ]);

        if (! $response->successful()) {
            return null;
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        $decoded = json_decode($text, true);
        if (! is_array($decoded) || ! isset($decoded['score'], $decoded['better_response'])) {
            return null;
        }

        $whyPoints = is_array($decoded['why_points'] ?? null)
            ? array_values(array_map('strval', array_slice($decoded['why_points'], 0, 3)))
            : ['Gunakan kalimat yang lebih ringkas, sopan, dan langsung menjawab kebutuhan client.'];

        return [
            'score' => max(10, min(100, (int) $decoded['score'])),
            'your_response' => $userResponse,
            'better_response' => trim((string) $decoded['better_response']),
            'why_points' => $whyPoints,
        ];
    }

    /**
     * Deterministic fallback evaluator when Gemini key is absent or unavailable.
     *
     * @return array{score: int, your_response: string, better_response: string, why_points: array<int, string>}
     */
    private function heuristicEvaluate(string $prompt, string $userResponse, string $contextType): array
    {
        $wordCount = str_word_count($userResponse);
        $lower = strtolower($userResponse);

        $score = 45;
        if ($wordCount >= 6) {
            $score += 15;
        }
        if ($wordCount >= 12) {
            $score += 12;
        }
        if (preg_match('/\b(hi|hello|thank|thanks|please|could|would|timeline|scope|estimate|week|update)\b/', $lower)) {
            $score += 12;
        }
        if (preg_match('/^[A-Z]/', $userResponse) && preg_match('/[.!?]$/', $userResponse)) {
            $score += 6;
        }
        $score = min(92, max(25, $score));

        $betterResponse = match ($contextType) {
            'business_chat' => 'Hi! Thank you for reaching out. Based on your requirements, the estimated timeline is 2 to 3 weeks. I would be happy to share a detailed milestone breakdown once we confirm the scope.',
            'client_meeting' => 'Thank you for bringing that up. Adding a new module will extend the timeline by about 3 to 4 days. Would you like me to prioritize the core release first or adjust the deadline?',
            default => 'The development is progressing well. We expect to complete the current milestone by next week and will keep you updated.',
        };

        $whyPoints = [
            'Mulai dengan apresiasi singkat ("Thank you for reaching out") agar nada chat terasa profesional.',
            'Sertakan estimasi atau langkah selanjutnya secara spesifik agar client mudah mengambil keputusan.',
        ];

        return [
            'score' => $score,
            'your_response' => $userResponse,
            'better_response' => $betterResponse,
            'why_points' => $whyPoints,
        ];
    }
}
