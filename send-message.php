<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name    = $_POST['name'] ?? '';
    $email   = $_POST['email'] ?? '';
    $message = $_POST['message'] ?? '';

    // 1. Validate that the email address has a valid format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email format. Please enter a valid email address.";
        exit;
    }

    // 2. Clean the name to prevent any header injection attempts
    $name = str_replace(["\r", "\n"], '', $name);

    if (empty($name) || empty($message)) {
        echo "Please fill in all required fields.";
        exit;
    }

    $to      = "dropwinggroups@gmail.com"; // Your email address
    $subject = "New Contact Form Submission from $name";
    
    // 3. IMPORTANT: Use a static 'From' address from your domain.
    //    The user's email goes safely in the 'Reply-To' header.
    $headers = "From: noreply@yourdomain.com\r\n" . // Replace with your domain
               "Reply-To: " . $email . "\r\n" .
               "Content-Type: text/plain; charset=UTF-8";

    $body = "You have received a new message from your website contact form:\n\n";
    $body .= "Name: $name\n";
    $body .= "Email: $email\n";
    $body .= "Message:\n$message\n";

    if (mail($to, subject: $body, headers: $headers)) {
        echo "Thank you! Your message has been sent successfully.";
    } else {
        echo "Failed to send message. Please try again.";
    }
} else {
    echo "Invalid request.";
}
?>