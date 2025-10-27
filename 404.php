<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>404 Not Found</title>
<style>
  /* Reset */
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  body, html {
    height: 100%;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
  }

  .container {
    max-width: 500px;
    padding: 2rem;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 15px;
    box-shadow: 0 0 40px rgba(118, 75, 162, 0.6);
    animation: fadeIn 1.5s ease forwards;
  }

  h1 {
    font-size: 8rem;
    font-weight: 900;
    margin-bottom: 1rem;
    animation: pulse 2s infinite;
  }

  p {
    font-size: 1.25rem;
    margin-bottom: 2rem;
  }

  a {
    text-decoration: none;
    color: #fff;
    background-color: #764ba2;
    padding: 0.75rem 2rem;
    border-radius: 50px;
    font-weight: 600;
    transition: background-color 0.3s ease;
    box-shadow: 0 0 15px rgba(118, 75, 162, 0.7);
  }

  a:hover {
    background-color: #5a3575;
  }

  /* Animations */
  @keyframes pulse {
    0%, 100% {
      transform: scale(1);
      text-shadow: 0 0 20px #fff;
    }
    50% {
      transform: scale(1.1);
      text-shadow: 0 0 30px #b19cd9;
    }
  }

  @keyframes fadeIn {
    from {opacity: 0;}
    to {opacity: 1;}
  }
</style>
</head>
<body>
  <div class="container">
    <h1>404</h1>
    <p>Oops! The page you are looking for does not exist.</p>
    <a href="http://localhost/electionss">Go to Homepage</a>
  </div>
</body>
</html>
