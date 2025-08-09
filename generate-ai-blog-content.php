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
// Get the blog title sent from the button click
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);
$blogTitle = $input['title'] ?? 'a real estate topic';

// Create a professional prompt for the AI to write a blog post
$prompt = "You are a helpful and engaging blog writer for a real estate website. Write a short, informative, and SEO-friendly blog post of about 3-4 paragraphs. Use headings and bullet points if appropriate. The title of the blog post is: '" . $blogTitle . "'.";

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

// Use cURL to make the API call
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
curl_close($ch);

// Decode the response
$result = json_decode($response, true);

// Extract and send back the generated text
if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
    header('Content-Type: text/plain');
    echo $result['candidates'][0]['content']['parts'][0]['text'];
} else {
    http_response_code(500);
    echo "Error: Could not generate blog content. Please check your API Key. Response: " . $response;
}
?>