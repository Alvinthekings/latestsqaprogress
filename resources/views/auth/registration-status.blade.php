<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Status - PIGGY Bank</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #FFB6C1 0%, #FF9898 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .status-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            max-width: 500px;
            width: 100%;
            text-align: center;
        }

        .status-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #FF9898 0%, #FF7B7B 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 32px;
            color: white;
        }

        .status-title {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 16px;
        }

        .status-message {
            font-size: 16px;
            color: #718096;
            margin-bottom: 32px;
            line-height: 1.6;
        }

        .email-info {
            background: rgba(255, 152, 152, 0.1);
            border: 1px solid rgba(255, 152, 152, 0.3);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 32px;
        }

        .email-info strong {
            color: #FF7B7B;
            font-weight: 600;
        }

        .status-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #FF9898;
            color: white;
        }

        .btn-primary:hover {
            background: #FF7B7B;
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-secondary:hover {
            background: #cbd5e0;
            color: #4a5568;
            text-decoration: none;
        }

        .pending-info {
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            text-align: left;
        }

        .pending-info h4 {
            color: #1e40af;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pending-info ul {
            color: #374151;
            font-size: 14px;
            line-height: 1.6;
            margin: 0;
            padding-left: 20px;
        }

        .pending-info li {
            margin-bottom: 8px;
        }

        .contact-info {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 12px;
            padding: 16px;
            margin-top: 24px;
        }

        .contact-info h5 {
            color: #065f46;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .contact-info p {
            color: #374151;
            font-size: 13px;
            margin: 0;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .alert-info {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .status-container {
                padding: 32px 24px;
                margin: 10px;
            }

            .status-title {
                font-size: 24px;
            }

            .status-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="status-container">
        <div class="status-icon">
            <i class="fas fa-clock"></i>
        </div>

        <h1 class="status-title">Registration Pending</h1>
        
        <!-- Alert Messages -->
        @if(session('success'))
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        <p class="status-message">
            Thank you for your interest in PIGGY Bank! Your registration has been submitted and is currently under review by our team.
        </p>

        @if(session('user_email'))
            <div class="email-info">
                <p>Registration submitted for: <strong>{{ session('user_email') }}</strong></p>
            </div>
        @endif

        <div class="pending-info">
            <h4><i class="fas fa-info-circle"></i> What happens next?</h4>
            <ul>
                <li>Our admin team will review your registration details</li>
                <li>We'll verify your information and initial deposit requirements</li>
                <li>You'll receive an email notification once approved</li>
                <li>After approval, you can sign in and start using your account</li>
            </ul>
        </div>

        <div class="status-actions">
            <a href="{{ route('signin') }}" class="btn btn-secondary">
                <i class="fas fa-sign-in-alt"></i>
                Sign In
            </a>
            <a href="{{ route('register') }}" class="btn btn-primary">
                <i class="fas fa-user-plus"></i>
                New Registration
            </a>
        </div>

        <div class="contact-info">
            <h5>Need Help?</h5>
            <p>Contact our support team at support@piggybank.com or call +63 (2) 123-4567 if you have any questions about your registration.</p>
        </div>
    </div>
</body>
</html>