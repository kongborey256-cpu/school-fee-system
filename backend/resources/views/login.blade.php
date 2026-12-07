<!DOCTYPE html>
<html>
<head><title>Login</title></head>
<body>
  <h2>School Fee System - Login</h2>
  <form method="POST" action="/login">
    @csrf
    <input type="email" name="email" placeholder="Email" required><br>
    <input type="password" name="password" placeholder="Password" required><br>
    <button type="submit">Login</button>
  </form>
</body>
</html>