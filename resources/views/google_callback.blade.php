<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Account Connection</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap');

        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f0f4f8; /* Light blue-gray background */
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            text-align: center;
            padding: 20px;
        }
        .container {
            background-color: #ffffff;
            padding: 40px 40px 50px 40px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            max-width: 450px;
            width: 100%;
            border: 1px solid #e0e6ed;
            animation: fadeIn 0.8s ease-out;
        }
        .icon {
            margin: 0 auto 20px auto;
            width: 80px;
            height: 80px;
        }
        .icon.success { color: #1a73e8; }
        .icon.error { color: #d93025; } /* Google's error red */

        h1 {
            font-size: 26px;
            margin-bottom: 15px;
            font-weight: 700;
        }
        h1.success { color: #1a73e8; } /* Bright blue */
        h1.error { color: #d93025; }

        p {
            font-size: 17px;
            line-height: 1.7;
            color: #5f6368; /* Darker gray */
            margin-bottom: 0; /* Adjusted margin since the button is removed */
        }
        p.error-message {
            font-size: 14px;
            color: #80868b;
            background-color: #f7f8fa;
            padding: 10px;
            border-radius: 8px;
            margin-top: 15px;
            word-wrap: break-word;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
<div class="container">
    @if($status == 'success')
        {{-- Success State --}}
        <svg class="icon success" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <h1 class="success">Connection Successful!</h1>
        <p>Your Google Calendar account has been linked successfully. You can now close this window and return to the application.</p>
    @else
        {{-- Error State --}}
        <svg class="icon error" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
        </svg>
        <h1 class="error">Connection Failed</h1>
        <p>We were unable to link your Google Calendar account. Please try again.</p>
        <p class="error-message">Error: {{ $message }}</p>
    @endif
</div>
</body>
</html>
