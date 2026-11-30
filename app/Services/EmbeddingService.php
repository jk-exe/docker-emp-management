<?php

namespace App\Services;

class EmbeddingService
{
    public function embed(string $text): array
    {
        $apiKey = getenv('GEMINI_API_KEY');

        if (!$apiKey) {
            throw new \RuntimeException(
                'GEMINI_API_KEY is missing'
            );
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . 'gemini-embedding-001:embedContent?key='
            . urlencode($apiKey);

        $payload = [
            'model' => 'models/gemini-embedding-001',
            'content' => [
                'parts' => [
                    ['text' => $text]
                ]
            ],
            'taskType' => 'RETRIEVAL_DOCUMENT',
            'outputDimensionality' => 768
        ];

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60,
        ]);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);

            throw new \RuntimeException(
                'Embedding request failed: ' . $error
            );
        }

        curl_close($ch);

        $data = json_decode($response, true);

        if (
            $status !== 200 ||
            !isset($data['embedding']['values']) ||
            !is_array($data['embedding']['values'])
        ) {
            throw new \RuntimeException(
                'Gemini embedding API error: ' . $response
            );
        }

        return $data['embedding']['values'];
    }
    public function search(string $question)
    {
    
        if ($question === '') {
            return response()->json([
                'status' => false,
                'message' => 'Question is required'
            ], 422);
        }

        $apiKey = env('GEMINI_API_KEY');
        $model = env(
            'GEMINI_EMBEDDING_MODEL',
            'gemini-embedding-001'
        );

        $qdrantUrl = rtrim(
            env('QDRANT_URL', 'http://host.docker.internal:6333'),
            '/'
        );

        $collection = env(
            'QDRANT_COLLECTION',
            'employees'
        );

        /*
         * 1. Convert the user's question into an embedding.
         */
        $payload = [
            'content' => [
                'parts' => [
                    ['text' => $question]
                ]
            ],
            'taskType' => 'RETRIEVAL_QUERY',
            'outputDimensionality' => 768
        ];

        $embeddingResponse = $this->postJson(
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:embedContent?key={$apiKey}",
            $payload
        );
        //dd($embeddingResponse);
        if (empty($embeddingResponse['embedding']['values'])) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to generate question embedding',
                'details' => $embeddingResponse
            ], 502);
        }

        $vector = $embeddingResponse['embedding']['values'];
        //print_r($vector);
        /*
         * 2. Search Qdrant using the question vector.
         */
        $searchResponse = $this->postJson(
            "{$qdrantUrl}/collections/{$collection}/points/search",
            [
                'vector' => $vector,
                'limit' => 5,
                'with_payload' => true
            ]
        );

        if (isset($searchResponse['status'])
            && $searchResponse['status'] === 'error') {
            return response()->json([
                'status' => false,
                'message' => 'Qdrant search failed',
                'details' => $searchResponse
            ], 502);
        }

        return response()->json([
            'status' => true,
            'question' => $question,
            'total' => count($searchResponse['result'] ?? []),
            'results' => $searchResponse['result'] ?? []
        ]);
    }

    private function postJson($url, array $data)
    {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $statusCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        curl_close($ch);

        if ($response === false) {
            return [
                'status' => 'error',
                'message' => $error
            ];
        }

        $decoded = json_decode($response, true);

        if ($statusCode < 200 || $statusCode >= 300) {
            return [
                'status' => 'error',
                'http_code' => $statusCode,
                'message' => $decoded ?? $response
            ];
        }

        return is_array($decoded)
            ? $decoded
            : [
                'status' => 'error',
                'message' => 'Invalid JSON response'
            ];
    }
}
