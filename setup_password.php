<?php
/**
 * Password Setup Helper
 * Run this file once to generate a new password hash
 * Usage: http://localhost/billing-system/setup_password.php
 */

// Generate password hash for 'admin123'
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Password Hash Generator</h2>";
echo "<p><strong>Password:</strong> admin123</p>";
echo "<p><strong>Hash:</strong> <code>" . htmlspecialchars($hash) . "</code></p>";
echo "<p>Copy this hash and update the users table in your database:</p>";
echo "<pre>UPDATE users SET password = '" . htmlspecialchars($hash) . "' WHERE username = 'admin';</pre>";
echo "<p><strong>Note:</strong> Delete this file after use for security!</p>";
?>
