<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meet AI Assistant Linking Code</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f4f8; /* Light blue-gray background */
            margin: 0;
            padding: 0;
            line-height: 1.6;
            color: #333333;
        }
        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
            text-align: left;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #e0eaf3; /* Light blue border */
            padding-bottom: 20px;
        }
        .header h1 {
            color: #004d99; /* Dark blue */
            font-size: 28px;
            margin: 0;
        }
        .content {
            padding-top: 20px;
            color: #555555;
        }
        .code-block {
            background-color: #e6f0fa; /* Lightest blue background */
            border: 1px dashed #a0c4e2; /* Dashed blue border */
            padding: 20px;
            margin: 30px 0;
            border-radius: 8px;
            text-align: center;
        }
        .code-block .code {
            font-size: 32px;
            font-weight: bold;
            letter-spacing: 3px;
            color: #003366; /* Very dark blue */
            user-select: all;
        }
        .instruction-list {
            padding-left: 20px;
            list-style-position: inside;
        }
        .instruction-list li {
            margin-bottom: 10px;
        }
        .footer {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #e0eaf3;
            margin-top: 20px;
            font-size: 12px;
            color: #888888;
        }
        .footer a {
            color: #0066cc; /* Link blue */
            text-decoration: none;
        }
    </style>
</head>
<body>
<div class="email-container">
    <div class="header">
        <h1>Meet AI Assistant</h1>
    </div>
    <div class="content">
        <p>Hello,</p>
        <p>Your account has been successfully created. To link your Chrome extension, please use the following one-time code:</p>
        <div class="code-block">
            <span class="code">{{ $linkingCode }}</span>
        </div>
        <p><strong>How to use this code:</strong></p>
        <ol class="instruction-list">
            <li>Open the Meet AI Assistant extension popup in your browser.</li>
            <li>Paste this code into the designated field.</li>
            <li>Click "Activate" to complete the linking process.</li>
        </ol>
        <p>This code is valid for 10 minutes only.</p>
    </div>
    <div class="footer">
        <p>&copy; {{ date('Y') }} Meet AI Assistant. All rights reserved.</p>
        <p>Visit our website: <a href="https://your-website.com">https://your-website.com</a></p>
    </div>
</div>
</body>
</html>
