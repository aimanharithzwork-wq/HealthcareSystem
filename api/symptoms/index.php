<?php
require_once __DIR__ . '/../../helpers/jwt.php';

cors();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

match (true) {
    $method === 'POST' && $action === 'check'   => checkSymptoms(),
    $method === 'GET'  && $action === 'history' => getHistory(),
    default => jsonResponse(['error' => 'Endpoint not found'], 404)
};

function checkSymptoms(): void {
    $data = getRequestBody();

    if (empty($data['symptoms'])) {
        jsonResponse(['error' => 'Symptoms are required'], 422);
    }

    // Try to get user from token (optional - guests can use symptom checker)
    $headers = getallheaders();
    $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    $payload = null;
    if (str_starts_with($auth, 'Bearer ')) {
        $payload = JWT::decode(substr($auth, 7));
    }

    $symptoms      = trim($data['symptoms']);
    $age           = $data['age'] ?? 'not specified';
    $gender        = $data['gender'] ?? 'not specified';
    $medHistory    = $data['medical_history'] ?? 'none';
    $sessionId     = $data['session_id'] ?? bin2hex(random_bytes(16));

    // Build AI prompt
    $prompt = buildSymptomPrompt($symptoms, $age, $gender, $medHistory);

    // Call OpenAI API
    $aiResult = callOpenAI($prompt);

    if (!$aiResult['success']) {
        // Fallback to rule-based
        $aiResult['data'] = getRuleBasedDiagnosis($symptoms);
    }

    $responseData = $aiResult['data'];

    // Save to DB
    $db = getDBConnection();
    $userId = $payload ? $payload['sub'] : null;
    $aiJson = json_encode($responseData);
    $suggestedSpec = $responseData['recommended_specialist'] ?? null;
    $urgency = $responseData['urgency_level'] ?? 'medium';
    $ageInt = is_numeric($age) ? (int)$age : null;

    $stmt = $db->prepare("INSERT INTO symptom_checks (user_id, session_id, symptoms, age, gender, medical_history, ai_response, suggested_specialization, urgency_level) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param('issiissss', $userId, $sessionId, $symptoms, $ageInt, $gender, $medHistory, $aiJson, $suggestedSpec, $urgency);
    $stmt->execute();

    jsonResponse([
        'session_id' => $sessionId,
        'analysis'   => $responseData,
        'disclaimer' => 'This AI analysis is for informational purposes only and is NOT a substitute for professional medical advice. Please consult a licensed doctor.'
    ]);
}

function buildSymptomPrompt(string $symptoms, mixed $age, string $gender, string $history): string {
    return "You are an expert medical AI assistant. Analyze the following patient symptoms and provide a structured JSON response.

Patient Information:
- Symptoms: $symptoms
- Age: $age
- Gender: $gender
- Medical History: $history

Respond ONLY with a valid JSON object in this exact format:
{
  \"possible_conditions\": [
    {
      \"name\": \"Condition Name\",
      \"probability\": \"High/Medium/Low\",
      \"description\": \"Brief description of the condition\",
      \"symptoms_match\": [\"matching symptom 1\", \"matching symptom 2\"]
    }
  ],
  \"urgency_level\": \"low|medium|high|emergency\",
  \"urgency_message\": \"Clear message about urgency\",
  \"recommended_specialist\": \"Type of doctor to see\",
  \"immediate_actions\": [\"Action 1\", \"Action 2\"],
  \"home_remedies\": [\"Remedy 1\", \"Remedy 2\"],
  \"warning_signs\": [\"Sign to watch for 1\", \"Sign to watch for 2\"],
  \"when_to_seek_emergency\": \"Description of emergency conditions\"
}

Provide 2-4 possible conditions. Be medically accurate but clear. Always recommend seeing a doctor.";
}

function callOpenAI(string $prompt): array {
    $apiKey = OPENAI_API_KEY;
    if ($apiKey === 'YOUR_OPENAI_API_KEY_HERE' || empty($apiKey)) {
        return ['success' => false, 'error' => 'API key not configured'];
    }

    $payload = json_encode([
        'model'       => OPENAI_MODEL,
        'messages'    => [['role' => 'user', 'content' => $prompt]],
        'temperature' => 0.3,
        'max_tokens'  => 1000
    ]);

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            "Authorization: Bearer $apiKey"
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return ['success' => false, 'error' => 'API call failed'];

    $decoded = json_decode($response, true);
    $content = $decoded['choices'][0]['message']['content'] ?? '';

    // Extract JSON from response
    preg_match('/\{.*\}/s', $content, $matches);
    if (empty($matches[0])) return ['success' => false, 'error' => 'Invalid response format'];

    $data = json_decode($matches[0], true);
    if (!$data) return ['success' => false, 'error' => 'JSON parse error'];

    return ['success' => true, 'data' => $data];
}

function getRuleBasedDiagnosis(string $symptoms): array {
    $s = strtolower($symptoms);
    $conditions = [];
    $urgency = 'low';
    $specialist = 'General Practitioner';
    $remedies = ['Rest and stay hydrated', 'Monitor your symptoms', 'Maintain a healthy diet'];
    $actions = ['Schedule an appointment with a doctor', 'Keep track of your symptoms'];
    $warnings = ['Worsening symptoms', 'High fever (above 39°C)', 'Difficulty breathing'];

    if (str_contains($s, 'chest pain') || str_contains($s, 'heart')) {
        $conditions[] = ['name' => 'Cardiac Issue', 'probability' => 'High', 'description' => 'Chest pain can indicate various heart conditions requiring immediate evaluation.', 'symptoms_match' => ['chest pain']];
        $urgency = 'emergency';
        $specialist = 'Cardiologist';
        $actions = ['Call emergency services immediately', 'Do not drive yourself', 'Chew aspirin if not allergic'];
    } elseif (str_contains($s, 'fever') || str_contains($s, 'cough') || str_contains($s, 'cold')) {
        $conditions[] = ['name' => 'Upper Respiratory Infection', 'probability' => 'High', 'description' => 'Common cold or flu-like illness affecting the respiratory tract.', 'symptoms_match' => ['fever', 'cough']];
        $conditions[] = ['name' => 'Influenza (Flu)', 'probability' => 'Medium', 'description' => 'Viral infection causing fever, body aches, and respiratory symptoms.', 'symptoms_match' => ['fever', 'fatigue']];
        $urgency = 'low';
        $remedies = ['Rest and drink plenty of fluids', 'Over-the-counter fever reducers', 'Honey and warm water for cough'];
    } elseif (str_contains($s, 'headache') || str_contains($s, 'migraine')) {
        $conditions[] = ['name' => 'Tension Headache', 'probability' => 'High', 'description' => 'Most common type of headache, often caused by stress or muscle tension.', 'symptoms_match' => ['headache']];
        $conditions[] = ['name' => 'Migraine', 'probability' => 'Medium', 'description' => 'Severe recurring headache often with nausea and sensitivity to light.', 'symptoms_match' => ['headache']];
        $specialist = 'Neurologist';
        $urgency = 'low';
        $remedies = ['Rest in a dark, quiet room', 'Apply cold/warm compress', 'Stay hydrated'];
    } elseif (str_contains($s, 'rash') || str_contains($s, 'skin') || str_contains($s, 'itch')) {
        $conditions[] = ['name' => 'Allergic Reaction', 'probability' => 'High', 'description' => 'Skin reactions can be caused by allergens, foods, or environmental factors.', 'symptoms_match' => ['rash', 'itching']];
        $conditions[] = ['name' => 'Eczema', 'probability' => 'Medium', 'description' => 'Chronic skin condition causing inflammation and itching.', 'symptoms_match' => ['itching', 'rash']];
        $specialist = 'Dermatologist';
        $remedies = ['Avoid scratching', 'Apply hydrocortisone cream', 'Use fragrance-free moisturizer'];
    } else {
        $conditions[] = ['name' => 'Unspecified Condition', 'probability' => 'Low', 'description' => 'Symptoms require in-person evaluation for accurate diagnosis.', 'symptoms_match' => []];
        $urgency = 'medium';
    }

    if (empty($conditions)) {
        $conditions[] = ['name' => 'General Medical Concern', 'probability' => 'Medium', 'description' => 'Your symptoms warrant a consult with a medical professional.', 'symptoms_match' => []];
    }

    $urgencyMessages = [
        'emergency' => '🚨 EMERGENCY: Seek immediate medical attention or call 999!',
        'high'      => '⚠️ HIGH PRIORITY: Please see a doctor today.',
        'medium'    => '📋 MODERATE: Schedule an appointment within 1-2 days.',
        'low'       => '✅ LOW: Monitor symptoms. See a doctor if they persist or worsen.',
    ];

    return [
        'possible_conditions'      => $conditions,
        'urgency_level'            => $urgency,
        'urgency_message'          => $urgencyMessages[$urgency],
        'recommended_specialist'   => $specialist,
        'immediate_actions'        => $actions,
        'home_remedies'            => $remedies,
        'warning_signs'            => $warnings,
        'when_to_seek_emergency'   => 'If symptoms worsen rapidly, you experience difficulty breathing, loss of consciousness, or severe chest pain, call emergency services immediately.',
        'note'                     => 'This analysis is rule-based. Configure OpenAI API key for AI-powered analysis.'
    ];
}

function getHistory(): void {
    $payload = requireAuth();
    $db = getDBConnection();

    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(20, (int)($_GET['limit'] ?? 10));
    $offset = ($page - 1) * $limit;

    $stmt = $db->prepare("SELECT id, symptoms, suggested_specialization, urgency_level, created_at, JSON_UNQUOTE(JSON_EXTRACT(ai_response, '$.urgency_message')) as urgency_message FROM symptom_checks WHERE user_id=? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param('iii', $payload['sub'], $limit, $offset);
    $stmt->execute();

    $history = [];
    while ($row = $stmt->get_result()->fetch_assoc()) $history[] = $row;

    jsonResponse(['history' => $history]);
}
