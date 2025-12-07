<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/icon2.png" type="image/icon type">
    <title>Loading...</title>
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            font-family: Arial, sans-serif;
        }
        #loading-screen, #success-screen {
            display: none;
            text-align: center;
        }

        #loading-screen.active {
            display: block;
        }

        #success-screen.active {
            display: block;
        }

        .spinner {
            border: 8px solid #f3f3f3;
            border-top: 8px solid #3498db;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .message2 {
            font-size: 18px;
            color: #333;
            display: none;
        }
    </style>
</head>
<body>

<div id="loading-screen" class="active">
        <div class="spinner"></div>
        <p class="message">Loading...</p>
    </div>

    <script>
        // Show the loading spinner first
        const loadingScreen = document.getElementById('loading-screen');

        // After another 2 seconds, redirect to the home page
        setTimeout(() => {
            window.location.href = 'registar/admin_dashboard.php'; // Adjust the path as necessary
        }, 1100); // Total 4 seconds
    </script>

</body>
</html>