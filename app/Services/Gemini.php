<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\DB;
class Gemini
{
    
public function chatBkup(string $message)
{
    $apiKey = env('GEMINI_API_KEY');

    if (!$apiKey) {
        throw new \RuntimeException('Gemini API key is missing');
    }

    // Preferred model first, then fallback models.
    $models = [
        'gemini-flash-latest',
        'gemini-2.5-flash',
        'gemini-flash-lite-latest',
    ];
    $tools = [
    [
        'functionDeclarations' => [
            [
                'name' => 'searchEmployees',
                'description' => 'Find employees based on skills, department and minimum experience.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'skills' => [
                            'type' => 'ARRAY',
                            'items' => [
                                'type' => 'STRING'
                            ],
                            'description' => 'Required employee skills'
                        ],
                        'minExperience' => [
                            'type' => 'NUMBER',
                            'description' => 'Minimum years of experience'
                        ],
                        'skillMatchType' => [
                            'type' => 'STRING',
                            'enum' => ['ALL', 'ANY'],
                            'description' => 'ALL means employee must know every requested skill. ANY means at least one.'
                        ]
                    ],
                    'required' => ['skills', 'minExperience', 'skillMatchType']
                ]
            ]
        ]
    ]
];
    $payload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $message]
                ]
            ]
        ]
    ];

    $lastError = 'No model responded successfully';

    foreach ($models as $model) {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
             . $model . ':generateContent';

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);

        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        curl_close($ch);

        if ($body !== false && $status >= 200 && $status < 300) {
            $data = json_decode($body, true);
            $text = $data['candidates'][0]['content']['parts'][0]['text']
                ?? null;

            if ($text !== null) {
                \Log::info('Gemini model selected', [
                    'model' => $model
                ]);

                return $text;
            }

            $lastError = "Model {$model} returned no text";
            continue;
        }

        $lastError = $body === false
            ? "Model {$model}: {$curlError}"
            : "Model {$model} returned HTTP {$status}";

        \Log::warning('Gemini model failed', [
            'model' => $model,
            'status' => $status,
            'error' => $lastError,
        ]);

        // Try another model for temporary failures.
       if (
    $body === false ||
    in_array($status, [400, 404, 408, 429, 500, 502, 503, 504])
) {
    continue;
}

        // Authentication, invalid request, etc. won't
        // usually be fixed by changing models.
        throw new \RuntimeException($lastError);
    }

    throw new \RuntimeException(
        'All Gemini models failed. ' . $lastError
    );
}
// ==========================================
    // 1. MAIN GEMINI CHAT FUNCTION
    // ==========================================

    public function chat(string $message)
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            throw new \RuntimeException('Gemini API key is missing');
        }

        $models = [
            'gemini-3.8-flash',
            'gemini-2.5-flash',
            'gemini-flash-lite-latest',
        ];
        $systemInstruction = "
            You are a professional employee management assistant.

            EMPLOYEE DATA RULES:

            1. Use only employee records returned by PHP.
            2. Never invent employee IDs or employee records.
            3. Never fabricate employee names, skills, experience or contact details.
            4. Never recommend an employee who is not in the supplied results.
            5. If no employees are returned, report that no matching employees were found.
            6. Do not assume missing employee information.
            7. Treat database results as the source of truth.

            SKILL MATCHING RULES:

            8. Use matchedSkillIds exactly as supplied by PHP.
            9. Use matchedSkillCount exactly as supplied by PHP.
            10. Use matchPercentage exactly as supplied by PHP.
            11. Never calculate, modify or estimate matching percentages yourself.
            12. Always display matchedSkillCount and matchPercentage for every employee.
            13. Explain the matched skills using only the supplied skill information.
            14. Never confuse total required skills with matched skills.
            15. If any matching information is missing, explicitly state that it is unavailable.

            RESPONSE RULES:

            16. Mention employee name and employee ID.
            17. Mention matched skills, matched skill count and matching percentage.
            18. Count employees using totalEmployees supplied by PHP.
            19. If result is empty, clearly report that no matching employees were found.
            20. Never fabricate missing information.
            ";
        $prompt = "
            User question: {$message}

            When employee search results are provided:
            - Present each employee separately.
            - Show employee name and employee ID.
            - Show matched skills.
            - Show matched skill count.
            - Show matching percentage.
            - Use the exact values supplied by PHP.
            - Do not calculate or modify matching percentages.
            - Do not omit matching information when it is available.

            If no employees are returned, say no matching employees were found.
            ";
        // Define the PHP function Gemini is allowed to request.
        $tools = [
            [
                'functionDeclarations' => [
                    [
                        'name' => 'searchEmployees',
                        'description' => 'Search employees by their skills. Returns employee IDs, name, matched skill IDs, matched skill counts, and matching percentages.',
                        'parameters' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'skills' => [
                                    'type' => 'ARRAY',
                                    'items' => ['type' => 'STRING'],
                                    'description' => 'Required skills'
                                ],
                                'minExperience' => [
                                    'type' => 'NUMBER',
                                    'description' => 'Minimum years of experience'
                                ],
                                'skillMatchType' => [
                                    'type' => 'STRING',
                                    'enum' => ['ALL', 'ANY'],
                                    'description' => 'ALL requires every skill; ANY requires at least one'
                                ]
                            ],
                            'required' => [
                                'skills',
                                //'minExperience',
                                //'skillMatchType'
                            ]
                        ]
                    ]
                ]
            ]
        ];

        // Initial request.
        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction]
                ]
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'tools' => $tools,
            'toolConfig' => [
                'functionCallingConfig' => [
                    'mode' => 'AUTO'
                ]
            ]
        ];

        // Try fallback models.
        $response = null;
        $selectedModel = null;
        $lastError = '';

        foreach ($models as $model) {
            try {
                $response = $this->sendGeminiRequest(
                    $model,
                    $payload,
                    $apiKey
                );

                $selectedModel = $model;
                break;

            } catch (\Throwable $e) {
                $lastError = $e->getMessage();

                \Log::warning('Gemini model failed', [
                    'model' => $model,
                    'error' => $lastError
                ]);
            }
        }

        if (!$response) {
            throw new \RuntimeException(
                'All Gemini models failed: ' . $lastError
            );
        }

        // Read Gemini response.
        $modelContent = $response['candidates'][0]['content'] ?? [];
        $parts = $modelContent['parts'] ?? [];

        $functionCall = null;

        foreach ($parts as $part) {
            if (isset($part['functionCall'])) {
                $functionCall = $part['functionCall'];
                break;
            }
        }

        // If no function call, return normal Gemini answer.
        if (!$functionCall) {
            $text = '';

            foreach ($parts as $part) {
                $text .= $part['text'] ?? '';
            }

            return $text;
        }

        // Execute the requested PHP function.
        $functionName = $functionCall['name'] ?? '';
        $args = $functionCall['args'] ?? [];

        if ($functionName !== 'searchEmployees') {
            throw new \RuntimeException('Unsupported function requested');
        }

        // Validate Gemini-generated arguments.
        $validated = validator($args, [
            'skills' => 'required|array|min:1',
            'skills.*' => 'required|string|max:100',
            //'minExperience' => 'required|numeric|min:0',
            //'skillMatchType' => 'required|in:ALL,ANY'
        ])->validate();

        $employeeResults = $this->searchEmployees($validated);

        // Send function result back to Gemini.
        $followUpPayload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $message]
                    ]
                ],
                $modelContent,
                [
                    'role' => 'user',
                    'parts' => [
                        [
                            'functionResponse' => [
                                'name' => $functionName,
                                'response' => [
                                    'totalEmployees' => count($employeeResults),
                                    'result' => $employeeResults
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $finalResponse = $this->sendGeminiRequest(
            $selectedModel,
            $followUpPayload,
            $apiKey
        );

        $finalParts = $finalResponse['candidates'][0]['content']['parts'] ?? [];

        $finalText = '';

        foreach ($finalParts as $part) {
            $finalText .= $part['text'] ?? '';
        }

        return $finalText;
    }


    // ==========================================
    // 2. GEMINI HTTP REQUEST FUNCTION
    // ==========================================

    private function sendGeminiRequest(
        string $model,
        array $payload,
        string $apiKey
    ): array {

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . $model . ':generateContent';

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);

        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException($curlError);
        }

        $data = json_decode($body, true);

        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException(
                "Gemini HTTP {$status}: {$body}"
            );
        }

        if (!is_array($data)) {
            throw new \RuntimeException('Invalid Gemini JSON response');
        }

        if (empty($data['candidates'][0]['content']['parts'])) {
            throw new \RuntimeException('Gemini returned no response parts');
        }

        return $data;
    }


    // ==========================================
    // 3. EMPLOYEE SEARCH FUNCTION
    // ==========================================

    public function searchEmployees(array $args)
    {
       // return ["mohan","anil"];
        if(empty($args)){
            throw new \Exception("No argument found to searc");
        }
        //check if skills is asked then search employee based on employees//
        $employees=[];
       try{

            if(isset($args['skills'])){
            $skills = $args['skills'];
            
            if(!empty($skills)){
               $ids = DB::table('skillmaster')
                ->where(function ($query) use ($skills) {
                    foreach ($skills as $skill) {
                        $query->orWhere('skillName', 'LIKE', "%{$skill}%");
                    }
                })
                ->pluck('id')
                ->unique()
                ->values()
                ->toArray();
                $totalSkills = count($skills);
                $employees = DB::table('employeeskills as es')
                                ->select('es.empId','e.empName')
                                ->selectRaw('GROUP_CONCAT(DISTINCT es.skillId ORDER BY es.skillId) AS matchedSkillIds')
                                ->selectRaw('COUNT(DISTINCT es.skillId) AS matchedSkillCount')
                                ->selectRaw('ROUND(COUNT(DISTINCT es.skillId) * 100.0 / ?, 2) AS matchPercentage',[$totalSkills]
                                )
                                ->whereIn('es.skillId', $ids)
                                ->join('employee as e', 'e.id', '=', 'es.empId')
                                ->groupBy('es.empId')
                                ->orderByDesc('matchPercentage')
                                ->get();
                    }
            }
        }catch(\Throwable $e){
             \Log::error('call function', [
            'error' => $e->getMessage(),
            'f'=> $e->getFile(),
            'line'=> $e->getLine(),
            'code'=>$e->getCode(),
        'trace' => $e->getTraceAsString()
        ]);
       }
        
        /*
         * KEEP YOUR EXISTING MYSQL SEARCH QUERY HERE.
         *
         * $args['skills']
         * $args['minExperience']
         * $args['skillMatchType']
         *
         * Return matching employee records as an array.
         */

        // Temporary placeholder until your actual SQL is added.
        //dd($employees);
        //dd($employees->toSql(),$employees->getBindings(),$ids);
        return $employees;
    }


}
?>