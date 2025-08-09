<?php
session_start();
// Security check...
if (!isset($_SESSION['admin_id'])) {
    // ...
    exit();
}

// 1. Include the new config file to get the key
require_once __DIR__ . '/config/api_config.php';

// 2. Use the key from the config file
$apiKey = GEMINI_API_KEY;


// The official Google AI API endpoint...
$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $apiKey;

// ...rest of your script
// Get the property details sent from the button click
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE); //convert JSON into array

// Create a professional prompt for the AI
$prompt = "You are a professional real estate copywriter. Write a compelling, attractive, and professional property description of about 80-100 words. Be creative and persuasive. Here are the details:\n";
$prompt .= "Property Type: " . ($input['type'] ?? 'Property') . "\n";
$prompt .= "Configuration: " . ($input['config'] ?? '') . "\n";
$prompt .= "Location: " . ($input['location'] ?? '') . "\n";
$prompt .= "Size: " . ($input['size'] ?? '') . "\n";
$prompt .= "Status: " . ($input['status'] ?? '') . "\n";
$prompt .= "Project Name: " . ($input['project_name'] ?? '');

// Prepare the data payload for the Google AI API
$data = [
    'contents' => [
        [
            'parts' => [
                ['text' => $prompt]
            ]
        ]
    ]
];
$json_data = json_encode($data);

// Use cURL to make the secure server-to-server API call
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Recommended for local/shared hosts

$response = curl_exec($ch);
curl_close($ch);

// Decode the response from Google AI
$result = json_decode($response, true);

// Extract and send back just the generated text
if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
    // Set the header to indicate plain text
    header('Content-Type: text/plain');
    echo $result['candidates'][0]['content']['parts'][0]['text'];
} else {
    // If something went wrong, send an error message
    http_response_code(500);
    echo "Error: Could not generate description. Please check your API Key in the backend file. Response: " . $response;
}
?>