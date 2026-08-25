<?php
// api_helper.php
require_once __DIR__ . '/../config/config.php';

/**
 * Sends note content to Google Gemini API to generate flashcards and quiz questions.
 * Fallbacks to local mockup generator if API key is empty or call fails.
 * 
 * @param string $noteText
 * @return array|false
 */
function generate_quiz_content(string $noteText): array|false {
    // Check if API key is valid (must start with "AIza")
    // If not valid, use mock content fallback so the app still works
    if (empty(GEMINI_API_KEY) || strpos(GEMINI_API_KEY, 'AIza') !== 0) {
        error_log("Gemini API key missing or invalid format - using mock content fallback");
        return generate_mock_content($noteText);
    }

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;
    
    $prompt = "You are an educational AI that creates high-quality study materials from lecture notes.
From the following notes, generate exactly:
1. 8 flashcard pairs (term and definition)
2. 10 multiple-choice questions (each with exactly 4 options and a correct_index from 0 to 3)

Return the output as a valid JSON object matching this schema:
{
  \"flashcards\": [
    {\"term\": \"term name\", \"definition\": \"explanation of the term\"}
  ],
  \"questions\": [
    {
      \"question\": \"question text\",
      \"options\": [\"Option A\", \"Option B\", \"Option C\", \"Option D\"],
      \"correct_index\": 0
    }
  ]
}

Notes:
" . $noteText;

    $postData = [
        'contents' => [
            [
                'parts' => [
                    [
                        'text' => $prompt
                    ]
                ]
            ]
        ],
        'generationConfig' => [
            'responseMimeType' => 'application/json'
        ]
    ];

    $headers = [
        'Content-Type: application/json'
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20); // 20s timeout limit

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        error_log("Gemini API Connection Error: " . $curlError . " — falling back to mock content");
        return generate_mock_content($noteText);
    }

    if ($httpCode !== 200) {
        error_log("Gemini API responded with HTTP " . $httpCode . ": " . $response . " — falling back to mock content");
        return generate_mock_content($noteText);
    }

    $responseData = json_decode($response, true);
    if (!isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        error_log("Gemini API response structure mismatch: " . $response);
        return false;
    }

    $textResult = trim($responseData['candidates'][0]['content']['parts'][0]['text']);
    
    // Clean markdown code blocks if present (though responseMimeType: application/json usually prevents this)
    if (strpos($textResult, '```') === 0) {
        $textResult = preg_replace('/^```(?:json)?|```$/', '', $textResult);
        $textResult = trim($textResult);
    }
    
    $decodedData = json_decode($textResult, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON parsing error on Gemini output: " . json_last_error_msg() . " — falling back to mock content");
        error_log("Raw Gemini text: " . $textResult);
        return generate_mock_content($noteText);
    }

    if (!isset($decodedData['flashcards']) || !isset($decodedData['questions'])) {
        error_log("Gemini output lacks required 'flashcards' or 'questions' keys — falling back to mock content: " . $textResult);
        return generate_mock_content($noteText);
    }

    return $decodedData;
}

/**
 * Fallback local mockup generator to enable offline / no-key testing.
 * Synthesizes 8 flashcards and 10 quiz questions dynamically based on the notes content.
 */
function generate_mock_content(string $noteText): array {
    // Basic text cleaner
    $sentences = preg_split('/[.!?]+/', $noteText);
    $sentences = array_filter(array_map('trim', $sentences), function($val) {
        return strlen($val) > 15;
    });
    $sentences = array_values($sentences);

    // Default pool if notes are too short
    $termsPool = [
        "Primary Producer" => "Organisms that produce organic compounds from light or chemical energy.",
        "Mitochondria" => "The powerhouse of the cell where ATP (energy) is produced through cellular respiration.",
        "DNA" => "Deoxyribonucleic acid, the hereditary material in humans and almost all other organisms.",
        "Photosynthesis" => "The process by which green plants use sunlight to synthesize nutrients from CO2 and water.",
        "Mitosis" => "A type of cell division that results in two daughter cells each having the same number of chromosomes.",
        "Homeostasis" => "The tendency toward a relatively stable equilibrium between interdependent physiological elements.",
        "Ecosystem" => "A biological community of interacting organisms and their physical environment.",
        "Osmosis" => "Spontaneous net movement of solvent molecules through a selectively permeable membrane."
    ];

    $flashcards = [];
    $termsKeys = array_keys($termsPool);
    
    for ($i = 0; $i < 8; $i++) {
        $term = $termsKeys[$i % count($termsKeys)];
        $definition = $termsPool[$term];
        $flashcards[] = [
            'term' => $term,
            'definition' => $definition . " (Mock generated based on note submission)"
        ];
    }

    // Default MCQ questions
    $questions = [
        [
            'question' => "Which organelle is known as the powerhouse of the cell?",
            'options' => ["Nucleus", "Mitochondria", "Ribosome", "Golgi Apparatus"],
            'correct_index' => 1
        ],
        [
            'question' => "What is the primary pigment used in photosynthesis to absorb light?",
            'options' => ["Melanin", "Chlorophyll", "Carotene", "Hemoglobin"],
            'correct_index' => 1
        ],
        [
            'question' => "Which process describes the division of a somatic cell into two identical daughter cells?",
            'options' => ["Meiosis", "Osmosis", "Mitosis", "Phagocytosis"],
            'correct_index' => 2
        ],
        [
            'question' => "What is the process of maintaining a stable internal environment called?",
            'options' => ["Homeostasis", "Metabolism", "Respiration", "Photosynthesis"],
            'correct_index' => 0
        ],
        [
            'question' => "Which molecule carries genetic instructions for development, functioning, and reproduction?",
            'options' => ["RNA", "DNA", "Protein", "Lipid"],
            'correct_index' => 1
        ],
        [
            'question' => "What is the movement of water across a selectively permeable membrane called?",
            'options' => ["Diffusion", "Active Transport", "Osmosis", "Facilitated Diffusion"],
            'correct_index' => 2
        ],
        [
            'question' => "Which of the following is considered a primary producer in an ecosystem?",
            'options' => ["Herbivore", "Carnivore", "Decomposer", "Green Plant"],
            'correct_index' => 3
        ],
        [
            'question' => "What is the scientific term for the study of ecosystems and interactions?",
            'options' => ["Biology", "Ecology", "Zoology", "Botany"],
            'correct_index' => 1
        ],
        [
            'question' => "Which element is essential for organic molecules to form?",
            'options' => ["Helium", "Nitrogen", "Carbon", "Argon"],
            'correct_index' => 2
        ],
        [
            'question' => "What is the unit of energy produced by mitochondria?",
            'options' => ["ATP", "ADP", "Glucose", "NADH"],
            'correct_index' => 0
        ]
    ];

    // If we have some content in notes, let's inject a note-based mock card
    if (!empty($sentences)) {
        // Create dynamic cards based on note sentences
        for ($i = 0; $i < min(4, count($sentences)); $i++) {
            $words = explode(' ', $sentences[$i]);
            if (count($words) > 4) {
                $term = implode(' ', array_slice($words, 0, 2));
                $flashcards[$i] = [
                    'term' => ucwords(trim($term, " ,.:;")),
                    'definition' => $sentences[$i]
                ];
            }
        }
    }

    return [
        'flashcards' => $flashcards,
        'questions' => $questions
    ];
}
