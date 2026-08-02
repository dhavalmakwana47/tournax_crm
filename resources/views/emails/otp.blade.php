<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Email Verification — {{ config('app.name') }}</title>
    <!--[if mso]>
    <noscript>
        <xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml>
    </noscript>
    <![endif]-->
    <style>
        /* Reset */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; outline: none; text-decoration: none; }

        body {
            background-color: #0f172a;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }

        .email-wrapper {
            width: 100%;
            background-color: #0f172a;
            padding: 40px 16px;
        }

        .email-container {
            max-width: 520px;
            margin: 0 auto;
            background-color: #1e293b;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.07);
        }

        /* Header */
        .email-header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            padding: 36px 40px 28px;
            text-align: center;
            border-bottom: 1px solid rgba(249,115,22,0.2);
        }

        .logo-mark {
            display: inline-block;
            background: linear-gradient(135deg, #f97316, #ea6c0a);
            border-radius: 12px;
            width: 52px;
            height: 52px;
            line-height: 52px;
            font-size: 26px;
            text-align: center;
            margin-bottom: 14px;
        }

        .brand-name {
            font-size: 22px;
            font-weight: 700;
            color: #f1f5f9;
            letter-spacing: 1px;
        }

        .brand-name span {
            color: #f97316;
        }

        /* Body */
        .email-body {
            padding: 36px 40px;
        }

        .greeting {
            font-size: 20px;
            font-weight: 600;
            color: #f1f5f9;
            margin-bottom: 12px;
        }

        .message {
            font-size: 15px;
            color: #94a3b8;
            line-height: 1.7;
            margin-bottom: 32px;
        }

        /* OTP Box */
        .otp-section {
            text-align: center;
            margin-bottom: 32px;
        }

        .otp-label {
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 16px;
        }

        .otp-box {
            display: inline-block;
            background: linear-gradient(135deg, #0f172a, #1a2540);
            border: 2px solid #f97316;
            border-radius: 12px;
            padding: 20px 40px;
            box-shadow: 0 0 30px rgba(249,115,22,0.15), inset 0 1px 0 rgba(255,255,255,0.05);
        }

        .otp-code {
            font-size: 42px;
            font-weight: 800;
            color: #f97316;
            letter-spacing: 14px;
            font-family: 'Courier New', 'Lucida Console', monospace;
            text-shadow: 0 0 20px rgba(249,115,22,0.4);
            padding-right: 14px; /* compensate for letter-spacing on last char */
        }

        /* Expiry pill */
        .expiry-pill {
            display: inline-block;
            background: rgba(249,115,22,0.1);
            border: 1px solid rgba(249,115,22,0.25);
            border-radius: 100px;
            padding: 6px 16px;
            font-size: 13px;
            color: #f97316;
            margin-top: 16px;
        }

        .expiry-pill svg {
            vertical-align: middle;
            margin-right: 5px;
            margin-top: -2px;
        }

        /* Divider */
        .divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.07);
            margin: 28px 0;
        }

        /* Security notice */
        .security-box {
            background: rgba(239,68,68,0.07);
            border: 1px solid rgba(239,68,68,0.2);
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 24px;
        }

        .security-box p {
            font-size: 13px;
            color: #94a3b8;
            line-height: 1.6;
        }

        .security-box strong {
            color: #ef4444;
        }

        /* Steps */
        .steps-title {
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 10px;
            font-size: 14px;
            color: #94a3b8;
            line-height: 1.5;
        }

        .step-num {
            min-width: 22px;
            height: 22px;
            background: rgba(249,115,22,0.12);
            border: 1px solid rgba(249,115,22,0.3);
            border-radius: 50%;
            font-size: 11px;
            font-weight: 700;
            color: #f97316;
            text-align: center;
            line-height: 20px;
            margin-right: 12px;
            margin-top: 1px;
            flex-shrink: 0;
        }

        /* Footer */
        .email-footer {
            background: #0f172a;
            padding: 24px 40px;
            text-align: center;
            border-top: 1px solid rgba(255,255,255,0.05);
        }

        .footer-text {
            font-size: 12px;
            color: #475569;
            line-height: 1.8;
        }

        .footer-text a {
            color: #64748b;
            text-decoration: none;
        }

        .footer-brand {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 6px;
        }

        .footer-brand span { color: #f97316; }

        /* Mobile */
        @media only screen and (max-width: 560px) {
            .email-body   { padding: 28px 24px; }
            .email-header { padding: 28px 24px 22px; }
            .email-footer { padding: 20px 24px; }
            .otp-code     { font-size: 34px; letter-spacing: 10px; }
            .otp-box      { padding: 18px 28px; }
        }
    </style>
</head>
<body>
<div class="email-wrapper">
    <div class="email-container">

        {{-- ── HEADER ── --}}
        <div class="email-header">
            <div class="logo-mark">🏆</div>
            <div class="brand-name">Tourna<span>X</span></div>
        </div>

        {{-- ── BODY ── --}}
        <div class="email-body">

            <p class="greeting">Hi {{ $userName }},</p>

            @php use App\Enums\OtpPurpose; @endphp

            @if($purpose === OtpPurpose::AccountDeletion)
                <p class="message">
                    We received a request to <strong style="color:#ef4444;">permanently delete</strong>
                    your <strong style="color:#f1f5f9;">TournaX</strong> account.
                    Use the one-time password below to confirm. This action
                    <strong style="color:#ef4444;">cannot be undone</strong>.
                </p>
            @elseif($purpose === OtpPurpose::PasswordReset)
                <p class="message">
                    We received a request to reset your <strong style="color:#f1f5f9;">TournaX</strong>
                    account password. Use the one-time password below to proceed.
                </p>
            @else
                <p class="message">
                    Welcome to <strong style="color:#f1f5f9;">TournaX</strong>! To complete your registration,
                    please verify your email address using the one-time password below.
                </p>
            @endif

            {{-- OTP Block --}}
            <div class="otp-section">
                @if($purpose === OtpPurpose::AccountDeletion)
                    <p class="otp-label">Account Deletion Code</p>
                @elseif($purpose === OtpPurpose::PasswordReset)
                    <p class="otp-label">Password Reset Code</p>
                @else
                    <p class="otp-label">Your Verification Code</p>
                @endif
                <div class="otp-box" @if($purpose === OtpPurpose::AccountDeletion) style="border-color:#ef4444; box-shadow:0 0 30px rgba(239,68,68,0.15), inset 0 1px 0 rgba(255,255,255,0.05);" @endif>
                    <div class="otp-code" @if($purpose === OtpPurpose::AccountDeletion) style="color:#ef4444; text-shadow:0 0 20px rgba(239,68,68,0.4);" @endif>
                        {{ $otp }}
                    </div>
                </div>
                <br>
                <span class="expiry-pill">
                    ⏱ Expires in {{ $expiryMinutes }} minutes
                </span>
            </div>

            <hr class="divider">

            {{-- Steps --}}
            @if($purpose === OtpPurpose::AccountDeletion)
                <p class="steps-title">What happens next</p>
                <div class="step">
                    <div class="step-num">1</div>
                    <div>Open the <strong style="color:#f1f5f9;">TournaX</strong> app on your device.</div>
                </div>
                <div class="step">
                    <div class="step-num">2</div>
                    <div>Enter the 6-digit code in the account deletion confirmation screen.</div>
                </div>
                <div class="step">
                    <div class="step-num">3</div>
                    <div>Your account and all associated data will be <strong style="color:#ef4444;">permanently deleted</strong>.</div>
                </div>
            @elseif($purpose === OtpPurpose::PasswordReset)
                <p class="steps-title">How to reset</p>
                <div class="step">
                    <div class="step-num">1</div>
                    <div>Open the <strong style="color:#f1f5f9;">TournaX</strong> app on your device.</div>
                </div>
                <div class="step">
                    <div class="step-num">2</div>
                    <div>Enter the 6-digit code shown above in the password reset screen.</div>
                </div>
                <div class="step">
                    <div class="step-num">3</div>
                    <div>Create your new password to regain access.</div>
                </div>
            @else
                <p class="steps-title">How to verify</p>
                <div class="step">
                    <div class="step-num">1</div>
                    <div>Open the <strong style="color:#f1f5f9;">TournaX</strong> app on your device.</div>
                </div>
                <div class="step">
                    <div class="step-num">2</div>
                    <div>Enter the 6-digit code shown above in the verification screen.</div>
                </div>
                <div class="step">
                    <div class="step-num">3</div>
                    <div>Your account will be activated immediately.</div>
                </div>
            @endif

            <hr class="divider">

            {{-- Security Notice --}}
            <div class="security-box">
                <p>
                    @if($purpose === OtpPurpose::AccountDeletion)
                        <strong>⚠ Warning:</strong> If you did <strong>not</strong> request account deletion,
                        ignore this email and your account will remain safe.
                        Consider changing your password immediately.
                    @else
                        <strong>⚠ Security Notice:</strong> Never share this OTP with anyone.
                        TournaX will <strong>never</strong> ask for your OTP via phone, chat, or email.
                        If you did not request this, please ignore this email — your account is safe.
                    @endif
                </p>
            </div>

        </div>

        {{-- ── FOOTER ── --}}
        <div class="email-footer">
            <p class="footer-brand">Tourna<span>X</span></p>
            <p class="footer-text">
                &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.<br>
                This is an automated message — please do not reply to this email.
            </p>
        </div>

    </div>
</div>
</body>
</html>
