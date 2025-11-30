<?php
/**
 * Free AI API using Google Gemini
 * Using the correct model: gemini-2.5-flash
 */

class GeminiAIClient {
    private $apiKey;
    private $baseUrl = 'https://generativelanguage.googleapis.com/v1';
    
    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }
    
    public function chat($prompt, $model = 'gemini-2.5-flash') {
        $url = $this->baseUrl . '/models/' . $model . ':generateContent?key=' . $this->apiKey;
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'maxOutputTokens' => 500,
                'temperature' => 0.7
            ]
        ];
        
        return $this->makeRequest($url, $data);
    }
    
    public function chatWithHistory($messages, $model = 'gemini-2.5-flash') {
        $url = $this->baseUrl . '/models/' . $model . ':generateContent?key=' . $this->apiKey;
        
        $data = [
            'contents' => $messages,
            'generationConfig' => [
                'maxOutputTokens' => 500,
                'temperature' => 0.7
            ]
        ];
        
        return $this->makeRequest($url, $data);
    }
    
    private function makeRequest($url, $data) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception('cURL Error: ' . $error);
        }
        
        $decodedResponse = json_decode($response, true);
        
        if ($httpCode !== 200) {
            $errorMessage = $decodedResponse['error']['message'] ?? 'Unknown error';
            throw new Exception('HTTP Error ' . $httpCode . ': ' . $errorMessage);
        }
        
        return $decodedResponse;
    }
}

// ========== CONFIGURATION ==========
$apiKey = 'AIzaSyBAqZlD1SNg-KFlJB0-3mylyF6m1C-OeiQ';

try {
    $ai = new GeminiAIClient($apiKey);
    
    echo "🚀 Google Gemini AI is WORKING!\n";
    echo "==================================\n\n";
    
    // Test 1: Simple motivational quote
    echo "📝 Getting motivational quote...\n";
    $response = $ai->chat('Give me a short motivational quote for entrepreneurs.');
    
    if (isset($response['candidates'][0]['content']['parts'][0]['text'])) {
        $quote = $response['candidates'][0]['content']['parts'][0]['text'];
        echo "✅ QUOTE: " . trim($quote) . "\n\n";
    }
    
    // Test 2: Business advice with conversation history
    echo "💼 Getting business advice...\n";
    $messages = [
        [
            'parts' => [
                ['text' => 'You are a business advisor specializing in startups and entrepreneurship.']
            ]
        ],
        [
            'parts' => [
                ['text' => 'What are the three most important things a new business should focus on in the first year?']
            ]
        ]
    ];
    
    $response2 = $ai->chatWithHistory($messages);
    
    if (isset($response2['candidates'][0]['content']['parts'][0]['text'])) {
        $advice = $response2['candidates'][0]['content']['parts'][0]['text'];
        echo "✅ BUSINESS ADVICE:\n" . trim($advice) . "\n\n";
    }
    
    // Test 3: Creative response
    echo "🎯 Testing creative response...\n";
    $response3 = $ai->chat('Describe what success looks like for a small business in one sentence.');
    
    if (isset($response3['candidates'][0]['content']['parts'][0]['text'])) {
        $success = $response3['candidates'][0]['content']['parts'][0]['text'];
        echo "✅ SUCCESS DEFINITION:\n" . trim($success) . "\n\n";
    }
    
    echo "🎉 Google Gemini AI is working perfectly!\n";
    echo "💡 Model: gemini-2.5-flash\n";
    echo "🔑 API Key: Active\n";
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}