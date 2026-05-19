<!DOCTYPE html>
<html>
<head>
    <title>Employee Account Credentials</title>
</head>
<body>
    <h1>Welcome to Our Company!</h1>
    
    <p>Dear {{ $user->first_name }},</p>
    
    <p>Your employee account has been created. Here are your login credentials:</p>
    
    <ul>
        <li><strong>Employee ID:</strong> {{ $user->employee_id }}</li>
        <li><strong>Email:</strong> {{ $user->email }}</li>
        <li><strong>Password:</strong> {{ $password }}</li>
    </ul>
    
    <p>Please log in and change your password after your first login.</p>
    
    <p>Best regards,<br>Admin Team</p>
</body>
</html> 