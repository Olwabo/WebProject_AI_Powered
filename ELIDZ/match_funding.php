<?php
include "config.php";
include "ai-config.php";

// Step 1: Get user requirements
$req_id = $_GET['req_id']; // the requirement ID
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user_requirements WHERE id = $req_id"));

// Step 2: Get funders from database
$funders_query = mysqli_query($conn, "SELECT * FROM funders");
$funders = [];

while ($row = mysqli_fetch_assoc($funders_query)) {
    $funders[] = $row;
}

// Convert to JSON for AI
$user_json = json_encode($user);
$funders_json = json_encode($funders);

// Step 3: Prepare AI Request
$url = "https://api.openai.com/v1/chat/completions";

$data = [
    "model" => "gpt-4o-mini",
    "messages" => [
        [
            "role" => "system",
            "content" => "You are an AI that matches SMMEs with funding opportunities based on requirements."
        ],
        [
            "role" => "user",
            "content" => "User Requirements: $user_json \n Funding Opportunities: $funders_json \n\nReturn only the best funders that match the user's criteria, include match reasons."
        ]
    ]
];

// Step 4: Send to OpenAI
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer $OPENAI_API_KEY"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

// Output the AI results
echo "<h2>Best Matches:</h2>";
echo nl2br($response);
?>
