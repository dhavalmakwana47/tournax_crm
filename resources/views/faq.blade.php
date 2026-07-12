@extends('layouts.public')

@section('title', 'FAQ')

@section('styles')
<style>
    .container { max-width: 800px; }
    .faq-content { padding: 7rem 0 4rem; }
    
    .faq-header { text-align: center; margin-bottom: 3rem; }
    .faq-title { font-size: clamp(2rem, 5vw, 3rem); font-weight: 800; color: #f1f5f9; margin-bottom: .75rem; }
    .faq-subtitle { font-size: 1rem; color: #94a3b8; max-width: 500px; margin: 0 auto; line-height: 1.6; }
    
    .faq-category {
        font-size: .75rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .1em; color: var(--accent);
        margin-bottom: 1.5rem; display: flex; align-items: center; gap: .5rem;
    }
    .faq-category::before {
        content: ''; width: 30px; height: 2px; background: var(--accent);
    }
    
    .accordion { margin-bottom: 2rem; }
    .accordion-item {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: .75rem !important;
        margin-bottom: .75rem;
        overflow: hidden;
    }
    .accordion-item:last-child { margin-bottom: 0; }
    
    .accordion-button {
        background: transparent;
        color: #f1f5f9;
        font-weight: 600;
        font-size: .95rem;
        padding: 1.25rem 1.5rem;
        border: none;
        box-shadow: none !important;
    }
    .accordion-button:not(.collapsed) {
        background: rgba(249,115,22,.08);
        color: var(--accent);
    }
    .accordion-button::after {
        filter: brightness(0) invert(1);
        transition: transform .2s;
    }
    .accordion-button:not(.collapsed)::after {
        filter: brightness(0) invert(1);
        transform: rotate(-180deg);
    }
    
    .accordion-body {
        color: #94a3b8;
        font-size: .9rem;
        line-height: 1.7;
        padding: 0 1.5rem 1.5rem;
    }
    .accordion-body a { color: var(--accent); text-decoration: none; }
    .accordion-body a:hover { text-decoration: underline; }
    
    .search-box {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: .75rem;
        padding: 1rem 1.25rem;
        margin-bottom: 3rem;
        display: flex;
        align-items: center;
        gap: .75rem;
    }
    .search-box input {
        background: transparent;
        border: none;
        color: #e2e8f0;
        font-size: .95rem;
        width: 100%;
        outline: none;
    }
    .search-box input::placeholder { color: #64748b; }
    .search-box i { color: #64748b; font-size: 1.1rem; }
    
    .contact-box {
        background: linear-gradient(135deg, rgba(249,115,22,.1) 0%, rgba(249,115,22,.05) 100%);
        border: 1px solid rgba(249,115,22,.2);
        border-radius: 1rem;
        padding: 2rem;
        text-align: center;
        margin-top: 3rem;
    }
    .contact-box h3 { font-size: 1.25rem; font-weight: 700; color: #f1f5f9; margin-bottom: .5rem; }
    .contact-box p { font-size: .9rem; color: #94a3b8; margin-bottom: 1.25rem; }
    .contact-btn {
        display: inline-flex; align-items: center; gap: .5rem;
        background: var(--accent); color: #fff;
        padding: .6rem 1.5rem; border-radius: .5rem;
        font-size: .9rem; font-weight: 600; text-decoration: none;
        transition: background .18s;
    }
    .contact-btn:hover { background: #ea6c0a; color: #fff; }
</style>
@endsection

@section('content')
{{-- ── FAQ Content ── --}}
<div class="faq-content">
    <div class="container">
        <div class="faq-header">
            <h1 class="faq-title">Frequently Asked Questions</h1>
            <p class="faq-subtitle">Everything you need to know about TournaX. Can't find your answer? <a href="#contact" style="color: var(--accent);">Contact us</a>.</p>
        </div>

        {{-- Search Box --}}
        <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" id="faqSearch" placeholder="Search for questions..." onkeyup="filterFAQ()">
        </div>

        {{-- Getting Started --}}
        <div class="faq-category">Getting Started</div>
        <div class="accordion" id="accordionGettingStarted">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse1">
                        What is TournaX?
                    </button>
                </h2>
                <div id="collapse1" class="accordion-collapse collapse" data-bs-parent="#accordionGettingStarted">
                    <div class="accordion-body">
                        TournaX is a comprehensive tournament management platform designed for competitive gaming. Whether you're a player looking to join tournaments or an organizer wanting to host events, TournaX provides all the tools you need to create teams, manage brackets, track scores, and climb leaderboards.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse2">
                        How do I create an account?
                    </button>
                </h2>
                <div id="collapse2" class="accordion-collapse collapse" data-bs-parent="#accordionGettingStarted">
                    <div class="accordion-body">
                        Click the "Register" button on the home page. You can sign up as either a Player or an Organizer. Fill in your details, verify your email, and you're ready to go. The registration process takes less than 2 minutes.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse3">
                        What's the difference between Player and Organizer accounts?
                    </button>
                </h2>
                <div id="collapse3" class="accordion-collapse collapse" data-bs-parent="#accordionGettingStarted">
                    <div class="accordion-body">
                        <strong>Players</strong> can join teams, register for tournaments, track their stats, and compete in matches. <strong>Organizers</strong> can create and manage tournaments, set up brackets, handle registrations, and oversee entire events. You can switch roles or have both capabilities based on your subscription plan.
                    </div>
                </div>
            </div>
        </div>

        {{-- Teams & Players --}}
        <div class="faq-category">Teams & Players</div>
        <div class="accordion" id="accordionTeams">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse4">
                        How do I create or join a team?
                    </button>
                </h2>
                <div id="collapse4" class="accordion-collapse collapse" data-bs-parent="#accordionTeams">
                    <div class="accordion-body">
                        After logging in, go to your dashboard and navigate to the Teams section. You can create a new team by setting a name, logo, and description. To join an existing team, search for the team name or accept an invitation from a team captain. Teams can have multiple players with different roles.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse5">
                        Is there a limit on team size?
                    </button>
                </h2>
                <div id="collapse5" class="accordion-collapse collapse" data-bs-parent="#accordionTeams">
                    <div class="accordion-body">
                        Team size limits depend on the game and tournament format. Most games support 5v5 teams, but some support different configurations. Tournament organizers set specific team size requirements when creating events. Check the tournament details for exact requirements.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse6">
                        Can I be on multiple teams?
                    </button>
                </h2>
                <div id="collapse6" class="accordion-collapse collapse" data-bs-parent="#accordionTeams">
                    <div class="accordion-body">
                        Yes, you can be a member of multiple teams across different games or tournaments. However, for a specific tournament, you can only represent one team to prevent conflicts of interest.
                    </div>
                </div>
            </div>
        </div>

        {{-- Tournaments --}}
        <div class="faq-category">Tournaments</div>
        <div class="accordion" id="accordionTournaments">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse7">
                        What tournament formats are supported?
                    </button>
                </h2>
                <div id="collapse7" class="accordion-collapse collapse" data-bs-parent="#accordionTournaments">
                    <div class="accordion-body">
                        TournaX supports multiple tournament formats including Single Elimination, Double Elimination, Round Robin, and Swiss system. Organizers can choose the format that best fits their event. Each format has automatic bracket generation and progression logic.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse8">
                        How do I register for a tournament?
                    </button>
                </h2>
                <div id="collapse8" class="accordion-collapse collapse" data-bs-parent="#accordionTournaments">
                    <div class="accordion-body">
                        Browse available tournaments from your dashboard or the tournaments page. Click on a tournament to view details, then click "Register" if registration is open. You can register individually or as a team, depending on the tournament requirements. Some tournaments may have entry fees or qualification requirements.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse9">
                        What happens if I can't attend a scheduled match?
                    </button>
                </h2>
                <div id="collapse9" class="accordion-collapse collapse" data-bs-parent="#accordionTournaments">
                    <div class="accordion-body">
                        Contact your team captain and the tournament organizer as soon as possible. Many tournaments have substitute player policies or rescheduling options. Repeated no-shows may result in penalties or disqualification from the tournament. Always communicate proactively with organizers.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse10">
                        How are winners determined and prizes distributed?
                    </button>
                </h2>
                <div id="collapse10" class="accordion-collapse collapse" data-bs-parent="#accordionTournaments">
                    <div class="accordion-body">
                        Winners are determined based on the tournament format and bracket progression. Final standings are updated on the leaderboard. Prize distribution is handled by the tournament organizer according to the prize structure announced before the event. TournaX provides tools to track and verify results for transparency.
                    </div>
                </div>
            </div>
        </div>

        {{-- Account & Billing --}}
        <div class="faq-category">Account & Billing</div>
        <div class="accordion" id="accordionBilling">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse11">
                        Is TournaX free to use?
                    </button>
                </h2>
                <div id="collapse11" class="accordion-collapse collapse" data-bs-parent="#accordionBilling">
                    <div class="accordion-body">
                        TournaX offers a free tier with basic features for players and organizers. Premium subscription plans are available for advanced features like unlimited tournaments, custom branding, priority support, and analytics tools. Tournament entry fees are set by individual organizers and are separate from platform subscriptions.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse12">
                        How do I cancel my subscription?
                    </button>
                </h2>
                <div id="collapse12" class="accordion-collapse collapse" data-bs-parent="#accordionBilling">
                    <div class="accordion-body">
                        You can cancel your subscription at any time from your account settings. Your premium features will remain active until the end of your current billing period. No refunds are provided for partial months, but you won't be charged again after cancellation.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse13">
                        How do I delete my account?
                    </button>
                </h2>
                <div id="collapse13" class="accordion-collapse collapse" data-bs-parent="#accordionBilling">
                    <div class="accordion-body">
                        Account deletion can be requested from your account settings. This will permanently remove your profile, team memberships, and tournament history. Please note that some data may be retained for legal and record-keeping purposes as outlined in our Privacy Policy. Active tournament participation may need to be completed before deletion.
                    </div>
                </div>
            </div>
        </div>

        {{-- Technical Support --}}
        <div class="faq-category">Technical Support</div>
        <div class="accordion" id="accordionTechnical">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse14">
                        What games are supported on TournaX?
                    </button>
                </h2>
                <div id="collapse14" class="accordion-collapse collapse" data-bs-parent="#accordionTechnical">
                    <div class="accordion-body">
                        TournaX supports a wide range of competitive games including popular titles like Valorant, CS2, League of Legends, Dota 2, Fortnite, Apex Legends, and more. Organizers can also add custom games to the platform. Check our Games section for the full list of supported titles.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse15">
                        How do I report a bug or technical issue?
                    </button>
                </h2>
                <div id="collapse15" class="accordion-collapse collapse" data-bs-parent="#accordionTechnical">
                    <div class="accordion-body">
                        If you encounter a bug or technical issue, please contact our support team at tournaxsupport@gmail.com with a detailed description of the problem, steps to reproduce it, and any screenshots. Our team will investigate and resolve the issue as quickly as possible.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse16">
                        Is my data secure on TournaX?
                    </button>
                </h2>
                <div id="collapse16" class="accordion-collapse collapse" data-bs-parent="#accordionTechnical">
                    <div class="accordion-body">
                        Yes, we take data security seriously. All data is encrypted in transit and at rest. We use industry-standard security measures, regular security audits, and comply with data protection regulations. For detailed information, please review our Privacy Policy.
                    </div>
                </div>
            </div>
        </div>

        {{-- Contact CTA --}}
        <div class="contact-box" id="contact">
            <h3>Still have questions?</h3>
            <p>Can't find the answer you're looking for? Our support team is here to help.</p>
            <a href="mailto:tournaxsupport@gmail.com" class="contact-btn">
                <i class="bi bi-envelope"></i> Contact Support
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function filterFAQ() {
    const searchInput = document.getElementById('faqSearch').value.toLowerCase();
    const accordionItems = document.querySelectorAll('.accordion-item');
    
    accordionItems.forEach(item => {
        const question = item.querySelector('.accordion-button').textContent.toLowerCase();
        const answer = item.querySelector('.accordion-body').textContent.toLowerCase();
        
        if (question.includes(searchInput) || answer.includes(searchInput)) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}
</script>
@endpush
