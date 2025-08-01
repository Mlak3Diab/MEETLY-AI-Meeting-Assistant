    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verified Successfully</title>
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
        }
        .container {
            background-color: #ffffff;
            padding: 50px 40px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            max-width: 450px;
            border: 1px solid #e0e6ed;
            animation: fadeIn 0.8s ease-out;
        }
        h1 {
            color: #1a73e8; /* Bright blue */
            font-size: 28px;
            margin-bottom: 15px;
            font-weight: 700;
        }
        p {
            font-size: 18px;
            line-height: 1.8;
            color: #5f6368; /* Darker gray */
            margin-bottom: 0; /* Adjusted margin since the button is removed */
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
    <h1>Email Verified Successfully!</h1>
    <p>You can now close this window and log in to your application.</p>
</div>
</body>
</html>
