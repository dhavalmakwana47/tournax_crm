<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isApproved ? 'Participation Accepted' : 'Participation Update' }} — {{ config('app.name') }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background-color: #0f172a;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: #e2e8f0;
        }
        .email-wrapper {
            width: 100%;
            background-color: #0f172a;
            padding: 36px 16px;
        }
        .email-container {
            max-width: 560px;
            margin: 0 auto;
            background-color: #181b20;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #2a2f38;
        }
        .email-header {
            background-color: #111317;
            padding: 28px 32px;
            text-align: center;
            border-bottom: 1px solid #2a2f38;
        }
        .brand-name {
            font-size: 22px;
            font-weight: 800;
            color: #f4f4f5;
            letter-spacing: 0.5px;
        }
        .brand-name span {
            color: #3b6fd8;
        }
        .status-badge {
            display: inline-block;
            margin-top: 12px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .status-approved {
            background-color: rgba(16, 185, 129, 0.16);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #6ee7b7;
        }
        .status-rejected {
            background-color: rgba(239, 68, 68, 0.16);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
        }
        .email-body {
            padding: 32px;
        }
        .greeting {
            font-size: 18px;
            font-weight: 700;
            color: #f4f4f5;
            margin-bottom: 12px;
        }
        .intro {
            font-size: 14px;
            line-height: 1.65;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
        .info-card {
            background-color: #111317;
            border: 1px solid #2a2f38;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
        }
        .info-row {
            width: 100%;
            font-size: 13px;
            padding: 6px 0;
        }
        .info-label {
            color: #94a3b8;
            font-weight: 600;
        }
        .info-val {
            color: #f4f4f5;
            font-weight: 700;
            text-align: right;
        }
        .reason-box {
            background-color: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.35);
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 22px;
            font-size: 13px;
            color: #fecaca;
            line-height: 1.55;
        }
        .cta-btn {
            display: inline-block;
            background-color: #3b6fd8;
            color: #ffffff !important;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            padding: 12px 22px;
            border-radius: 10px;
            margin-right: 8px;
        }
        .secondary-link {
            display: inline-block;
            color: #93c5fd;
            font-size: 12px;
            text-decoration: underline;
            margin-top: 14px;
        }
        .email-footer {
            padding: 20px 32px;
            background-color: #111317;
            border-top: 1px solid #2a2f38;
            font-size: 12px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <div class="brand-name">Tourna<span>X</span></div>
                <div class="status-badge {{ $isApproved ? 'status-approved' : 'status-rejected' }}">
                    {{ $isApproved ? 'Participation Accepted' : 'Participation Declined' }}
                </div>
            </div>

            <div class="email-body">
                <div class="greeting">Hello {{ $captainName }},</div>

                @if ($isApproved)
                    <p class="intro">
                        Great news! Your squad <strong>{{ $teamName }}</strong>@if ($shortName) [{{ $shortName }}]@endif has been officially <strong>accepted</strong> into <strong>{{ $tournamentName }}</strong>. Your team and {{ $playerCount }} roster player(s) are now listed in the tournament lineup.
                    </p>
                @else
                    <p class="intro">
                        Thank you for applying to <strong>{{ $tournamentName }}</strong>. Unfortunately, your participation request for <strong>{{ $teamName }}</strong>@if ($shortName) [{{ $shortName }}]@endif was declined by the organiser.
                    </p>
                @endif

                <div class="info-card">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="info-row info-label">Reference Code</td>
                            <td class="info-row info-val" style="font-family: monospace; color: #93c5fd;">{{ $referenceCode }}</td>
                        </tr>
                        <tr>
                            <td class="info-row info-label">Squad</td>
                            <td class="info-row info-val">{{ $teamName }}@if ($shortName) [{{ $shortName }}]@endif</td>
                        </tr>
                        <tr>
                            <td class="info-row info-label">Players Submitted</td>
                            <td class="info-row info-val">{{ $playerCount }}</td>
                        </tr>
                        <tr>
                            <td class="info-row info-label">Tournament</td>
                            <td class="info-row info-val">{{ $tournamentName }}</td>
                        </tr>
                    </table>
                </div>

                @if (! $isApproved && $rejectionReason)
                    <div class="reason-box">
                        <strong>Organiser Note:</strong><br>
                        {{ $rejectionReason }}
                    </div>
                @endif

                <div>
                    <a href="{{ $tournamentUrl }}" class="cta-btn">
                        {{ $isApproved ? 'View Tournament Page' : 'View Tournament Details' }}
                    </a>
                </div>

                <div>
                    <a href="{{ $statusLookupUrl }}" class="secondary-link">
                        Check live request status ({{ $referenceCode }})
                    </a>
                </div>
            </div>

            <div class="email-footer">
                &copy; {{ date('Y') }} {{ config('app.name') }}. Automated tournament notification.
            </div>
        </div>
    </div>
</body>
</html>

