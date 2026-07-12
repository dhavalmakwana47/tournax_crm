@extends('layouts.public')

@section('title', 'Privacy Policy')

@section('styles')
<style>
    .container { max-width: 900px; }
    .policy-content { padding: 7rem 0 4rem; }
    .policy-title { font-size: 2.5rem; font-weight: 800; color: #f1f5f9; margin-bottom: 1rem; }
    .policy-updated { font-size: .85rem; color: #64748b; margin-bottom: 2.5rem; }
    .section-title { font-size: 1.4rem; font-weight: 700; color: #f1f5f9; margin-top: 2.5rem; margin-bottom: 1rem; }
    .section-title:first-of-type { margin-top: 0; }
    .policy-text { font-size: .95rem; color: #94a3b8; line-height: 1.8; margin-bottom: 1rem; }
    .policy-text ul { padding-left: 1.5rem; margin-top: .75rem; margin-bottom: 1rem; }
    .policy-text li { color: #94a3b8; margin-bottom: .5rem; }
    .highlight { color: var(--accent); font-weight: 600; }
</style>
@endsection

@section('content')
{{-- ── Policy Content ── --}}
<div class="policy-content">
    <div class="container">
        <h1 class="policy-title">Privacy Policy</h1>
        <p class="policy-updated">Last updated: {{ date('F j, Y') }}</p>

        <p class="policy-text">
            At <span class="highlight">TournaX</span>, we take your privacy seriously. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our tournament management platform. Please read this policy carefully.
        </p>

        <h2 class="section-title">1. Information We Collect</h2>
        <p class="policy-text">
            We collect several types of information to provide and improve our services:
        </p>
        <p class="policy-text">
            <strong>Personal Information:</strong>
            <ul>
                <li>Name, email address, and username when you register an account</li>
                <li>Profile information (avatar, bio, gaming aliases)</li>
                <li>Contact information for tournament notifications</li>
                <li>Payment information (processed securely through third-party providers)</li>
            </ul>
        </p>
        <p class="policy-text">
            <strong>Tournament & Game Data:</strong>
            <ul>
                <li>Team memberships and player statistics</li>
                <li>Tournament participation history and match results</li>
                <li>Leaderboard rankings and performance metrics</li>
                <li>In-game profiles and gaming platform connections</li>
            </ul>
        </p>
        <p class="policy-text">
            <strong>Technical Information:</strong>
            <ul>
                <li>IP address and device information</li>
                <li>Browser type and operating system</li>
                <li>Usage data and analytics</li>
                <li>Cookies and similar tracking technologies</li>
            </ul>
        </p>

        <h2 class="section-title">2. How We Use Your Information</h2>
        <p class="policy-text">
            We use the collected information for various purposes:
        </p>
        <p class="policy-text">
            <strong>To Provide and Maintain Our Service:</strong>
            <ul>
                <li>Creating and managing your user account</li>
                <li>Processing tournament registrations and team management</li>
                <li>Displaying leaderboards and player statistics</li>
                <li>Facilitating match scheduling and notifications</li>
            </ul>
        </p>
        <p class="policy-text">
            <strong>To Communicate With You:</strong>
            <ul>
                <li>Sending tournament updates and match schedules</li>
                <li>Team invitations and membership notifications</li>
                <li>Important platform announcements and security alerts</li>
                <li>Customer support and service-related communications</li>
            </ul>
        </p>
        <p class="policy-text">
            <strong>To Improve Our Service:</strong>
            <ul>
                <li>Analyzing usage patterns and user behavior</li>
                <li>Developing new features and tournament formats</li>
                <li>Enhancing platform performance and user experience</li>
                <li>Conducting security audits and fraud prevention</li>
            </ul>
        </p>

        <h2 class="section-title">3. Information Sharing and Disclosure</h2>
        <p class="policy-text">
            We may share your information in the following circumstances:
        </p>
        <p class="policy-text">
            <strong>With Other Users:</strong>
            <ul>
                <li>Your public profile information is visible to other users on the platform</li>
                <li>Tournament participation and team memberships are publicly displayed</li>
                <li>Match results and leaderboard rankings are shared publicly</li>
            </ul>
        </p>
        <p class="policy-text">
            <strong>With Service Providers:</strong>
            <ul>
                <li>Third-party payment processors for subscription and tournament fees</li>
                <li>Cloud hosting and infrastructure providers</li>
                <li>Email and notification services</li>
                <li>Analytics and monitoring tools</li>
            </ul>
        </p>
        <p class="policy-text">
            <strong>For Legal Reasons:</strong>
            <ul>
                <li>To comply with legal obligations and court orders</li>
                <li>To protect our rights, property, and safety</li>
                <li>To prevent fraud or enforce our terms of service</li>
                <li>In connection with a merger, acquisition, or sale of assets</li>
            </ul>
        </p>

        <h2 class="section-title">4. Data Security</h2>
        <p class="policy-text">
            We implement appropriate technical and organizational measures to protect your information:
        </p>
        <p class="policy-text">
            <ul>
                <li>Encryption of sensitive data in transit and at rest</li>
                <li>Secure authentication and access controls</li>
                <li>Regular security audits and vulnerability assessments</li>
                <li>Limited access to personal data on a need-to-know basis</li>
                <li>Secure payment processing through PCI-compliant providers</li>
            </ul>
        </p>
        <p class="policy-text">
            While we take reasonable measures to protect your information, no method of transmission over the internet is 100% secure. We cannot guarantee absolute security.
        </p>

        <h2 class="section-title">5. Data Retention</h2>
        <p class="policy-text">
            We retain your personal information for as long as necessary to provide our services and fulfill the purposes outlined in this policy:
        </p>
        <p class="policy-text">
            <ul>
                <li>Account information is retained while your account is active</li>
                <li>Tournament and match data is retained for historical records and leaderboards</li>
                <li>Payment records are retained as required by law and for fraud prevention</li>
                <li>Analytics data is retained in anonymized form for platform improvement</li>
            </ul>
        </p>
        <p class="policy-text">
            Upon account deletion, your personal information will be removed from our active databases, except as required for legal obligations or legitimate business purposes.
        </p>

        <h2 class="section-title">6. Your Rights and Choices</h2>
        <p class="policy-text">
            You have the following rights regarding your personal information:
        </p>
        <p class="policy-text">
            <ul>
                <li><strong>Access:</strong> Request a copy of your personal data</li>
                <li><strong>Correction:</strong> Update or correct inaccurate information</li>
                <li><strong>Deletion:</strong> Request deletion of your account and personal data</li>
                <li><strong>Opt-out:</strong> Unsubscribe from non-essential communications</li>
                <li><strong>Portability:</strong> Request transfer of your data to another service</li>
                <li><strong>Objection:</strong> Object to processing of your personal data</li>
            </ul>
        </p>
        <p class="policy-text">
            To exercise these rights, please contact us at tournaxsupport@gmail.com or use the account settings in your dashboard.
        </p>

        <h2 class="section-title">7. Children's Privacy</h2>
        <p class="policy-text">
            TournaX is not intended for children under the age of 13. We do not knowingly collect personal information from children under 13. If we discover that we have collected such information, we will take steps to delete it immediately.
        </p>

        <h2 class="section-title">8. International Data Transfers</h2>
        <p class="policy-text">
            Your information may be transferred to and processed in countries other than your country of residence. We ensure appropriate safeguards are in place to protect your data in accordance with this Privacy Policy and applicable data protection laws.
        </p>

        <h2 class="section-title">9. Changes to This Policy</h2>
        <p class="policy-text">
            We may update this Privacy Policy from time to time. We will notify you of any material changes by posting the new policy on our platform and sending you an email notification. Your continued use of TournaX after such changes constitutes your acceptance of the updated policy.
        </p>

        <h2 class="section-title">10. Contact Us</h2>
        <p class="policy-text">
            If you have any questions, concerns, or requests regarding this Privacy Policy or our data practices, please contact us:
        </p>
        <p class="policy-text">
            <ul>
                <li>Email: tournaxsupport@gmail.com</li>
                <li>Website: https://tournax.com</li>
                <li>Address: TournaX Platform, [Your Address Here]</li>
            </ul>
        </p>
    </div>
</div>
@endsection
