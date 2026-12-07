<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Laravel Home</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f4f6f8; color: #333; }
        header { background: #2d3748; color: #fff; padding: 20px; text-align: center; }
        nav a { color: #fff; margin: 0 12px; text-decoration: none; }
        main { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .card { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        footer { text-align: center; padding: 20px; color: #777; }
    </style>
</head>
<body>
    <header>
        <h1>Welcome to My Website</h1>
        <nav>
            <a href="/">Home</a>
            <a href="/login">Login</a>
        </nav>
    </header>

    <main>
        <div class="card">
            <h2>Hello, {{ $name ?? 'Student' }}!</h2>
            <p>This page is built with Laravel and Blade.</p>
        </div>
        <div class="card">
            <h2>About</h2>
            <p>This is my first Laravel project.</p>
        </div>
    </main>

    <footer>&copy; {{ date('Y') }} My Project</footer>
</body>
</html>