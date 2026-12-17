<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\ScrimSeriesStatus;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Tournament;
use Illuminate\Support\Str;

class SeoService
{
    private const DEFAULT_OG_IMAGE = '/images/tournaments/bgmi-live-arena.jpg';
    private const FREEFIRE_OG_IMAGE = '/images/tournaments/freefire-live-stage.jpg';

    /**
     * @return array<string, mixed>
     */
    public function forHome(): array
    {
        $title = 'TournaX — BGMI & Free Fire Esports Tournament & Scrims Platform';
        $description = 'Host and join BGMI, Free Fire MAX, COD Mobile & Valorant tournaments on TournaX. Custom room lobby slot seeding, 5-level live leaderboards, Excel/OCR scoring, and OBS broadcast overlays.';
        $canonical = url('/');

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: $canonical,
            image: url(self::DEFAULT_OG_IMAGE),
            schema: $this->buildHomeSchema($title, $description, $canonical),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forTournamentsIndex(?Game $activeGame = null): array
    {
        if ($activeGame !== null) {
            $gameName = $activeGame->name;
            $title = "{$gameName} Tournaments, Scrims & Live Standings — TournaX";
            $description = "Browse open {$gameName} tournaments, custom room scrims, online squad registration, brackets, and real-time points tables on TournaX.";
            $canonical = url("/tournaments/game/{$activeGame->slug}");

            return $this->buildPayload(
                title: $title,
                description: $description,
                canonical: $canonical,
                image: url($this->resolveGameCover($gameName)),
                schema: $this->buildCollectionSchema($title, $description, $canonical),
            );
        }

        $title = 'BGMI & Free Fire Tournaments, Scrims & Live Brackets — TournaX';
        $description = 'Explore active, live, and completed esports tournaments across BGMI, Free Fire MAX, COD Mobile, and Valorant. Register your squad online and follow verified standings.';
        $canonical = url('/tournaments');

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: $canonical,
            image: url(self::DEFAULT_OG_IMAGE),
            schema: $this->buildCollectionSchema($title, $description, $canonical),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forTournamentDetail(Tournament $tournament): array
    {
        $gameName = $tournament->game?->name ?? 'Esports';
        $modeLabel = ucfirst(strtolower((string) ($tournament->mode?->value ?? $tournament->mode ?? 'squad')));
        $title = "{$tournament->name} — {$gameName} {$modeLabel} Tournament & Standings | TournaX";
        $canonical = url("/tournaments/{$tournament->slug}");

        $fallbackDesc = "Join {$tournament->name} ({$gameName} {$modeLabel}) on TournaX. View match schedule, slot seeding, participating squads, and live leaderboard points table.";
        $description = $tournament->description
            ? Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($tournament->description))), 155)
            : $fallbackDesc;

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: $canonical,
            image: url($this->resolveGameCover($gameName)),
            schema: $this->buildSportsEventSchema($tournament, $gameName, $description, $canonical),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forTournamentRegistration(Tournament $tournament): array
    {
        $gameName = $tournament->game?->name ?? 'Esports';
        $title = "Register Squad — {$tournament->name} ({$gameName}) | TournaX";
        $description = "Submit your squad roster, player IGNs, and game UIDs to compete in {$tournament->name} ({$gameName}) on TournaX.";

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: url("/tournaments/{$tournament->slug}/register"),
            image: url($this->resolveGameCover($gameName)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forScrimDetail(ScrimSeries $series): array
    {
        $gameName    = $series->game?->name ?? 'Esports';
        $modeLabel   = ucfirst(strtolower((string) ($series->mode?->value ?? $series->mode ?? 'squad')));
        $title       = "{$series->name} — {$gameName} {$modeLabel} Daily Scrims & Standings | TournaX";
        $canonical   = url("/scrims/{$series->slug}");
        $fallback    = "Book your {$gameName} {$modeLabel} scrim slot in {$series->name} on TournaX. View schedules, confirmed squads, polls, and live points standings.";
        $description = $series->description
            ? Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($series->description))), 155)
            : $fallback;

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: $canonical,
            image: url($this->resolveGameCover($gameName)),
            schema: $this->buildScrimEventSchema($series, $gameName, $description, $canonical),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forScrimLeaderboard(ScrimSeries $series, ScrimSession $session): array
    {
        $gameName    = $series->game?->name ?? 'Esports';
        $slotLabel   = $session->slotTemplate?->displayLabel() ?? 'Slot';
        $dateLabel   = $session->session_date?->format('M d, Y') ?? '';
        $title       = trim("{$slotLabel} {$dateLabel} Leaderboard — {$series->name} ({$gameName}) | TournaX");
        $canonical   = url("/scrims/{$series->slug}/slots/{$session->id}/leaderboard");
        $description = "Official points table, squad kills, wins, and rankings for {$series->name} ({$slotLabel}" . ($dateLabel !== '' ? " · {$dateLabel}" : '') . ') on TournaX.';

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: $canonical,
            image: url($this->resolveGameCover($gameName)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forScrimRegistration(ScrimSeries $series): array
    {
        $gameName    = $series->game?->name ?? 'Esports';
        $title       = "Book Scrim Slot — {$series->name} ({$gameName}) | TournaX";
        $description = "Book an open custom room slot and submit your {$gameName} squad roster & UIDs for {$series->name} on TournaX.";

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: url("/scrims/{$series->slug}/register"),
            image: url($this->resolveGameCover($gameName)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forPricing(): array
    {
        return $this->buildPayload(
            title: 'Esports Tournament Platform Pricing & Organizer Plans (INR) — TournaX',
            description: 'Compare TournaX Free Starter, Pro Organizer, and Esports Suite plans in INR. Host multi-stage BGMI & Free Fire brackets with live OBS overlays and Excel/OCR scoring.',
            canonical: url('/pricing'),
            image: url(self::DEFAULT_OG_IMAGE),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forFaq(): array
    {
        $title = 'FAQ — How to Host BGMI Scrims, Points Tables & Squads | TournaX';
        $description = 'Answers on hosting BGMI and Free Fire tournaments, configuring custom points tables, Excel/OCR score imports, room ID alerts, and organizer plans.';
        $canonical = url('/faq');

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: $canonical,
            schema: $this->buildFaqSchema(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forDownloadBeta(): array
    {
        $canonical = url('/download-beta');

        return $this->buildPayload(
            title: 'Download TournaX Android App — Esports Scrims & Room ID Check-In',
            description: 'Install the TournaX Android app to register squads, receive instant custom Room ID & Password alerts, and track live tournament leaderboards.',
            canonical: $canonical,
            image: url(self::DEFAULT_OG_IMAGE),
            schema: [
                '@context'            => 'https://schema.org',
                '@type'               => 'MobileApplication',
                'name'                => 'TournaX Esports',
                'operatingSystem'     => 'ANDROID',
                'applicationCategory' => 'SportsApplication',
                'url'                 => $canonical,
                'offers'              => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR'],
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forContact(): array
    {
        return $this->buildPayload(
            title: 'Contact TournaX Support — Esports Tournament Hosting & Helpdesk',
            description: 'Need custom tournament hosting plans, enterprise API integrations, or player support? Reach the TournaX esports team.',
            canonical: url('/contact'),
            schema: [
                '@context' => 'https://schema.org',
                '@type'    => 'ContactPage',
                'name'     => 'Contact TournaX Support',
                'url'      => url('/contact'),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forPrivacyPolicy(): array
    {
        return $this->buildPayload(
            title: 'Privacy Policy — TournaX Esports Platform',
            description: 'Read how TournaX collects, uses, and protects player and tournament organizer data.',
            canonical: url('/privacy-policy'),
        );
    }

    /**
     * @param  array<string, mixed>  $resume
     * @return array<string, mixed>
     */
    public function forPublicPlayerResume(array $resume): array
    {
        $player    = $resume['player'] ?? [];
        $telemetry = $resume['telemetry'] ?? [];
        $awards    = $resume['awards'] ?? [];
        $games     = $resume['gameProfiles'] ?? [];

        $name       = (string) ($player['name'] ?? 'Esports Player');
        $username   = (string) ($player['username'] ?? '');
        $primaryIgn = (string) ($player['primaryIgn'] ?? $name);
        $gameLabel  = ! empty($player['primaryGame']) ? (string) $player['primaryGame'] : 'Esports';

        $matches = (int) ($telemetry['totalMatches'] ?? 0);
        $kills   = (int) ($telemetry['totalKills'] ?? 0);
        $wins    = (int) ($telemetry['chickenDinners'] ?? 0);

        $title = "{$primaryIgn} (@{$username}) — {$gameLabel} Player Resume & Stats | TournaX";
        $description = "Verified {$gameLabel} esports career profile for {$name} (@{$username}). {$matches} matches, {$kills} career kills, {$wins} match wins, and ".count($awards).' competitive awards on TournaX.';
        $canonical = (string) ($resume['resumeUrl'] ?? url('/players/'.$username));
        $coverGame = (string) ($games[0]['game_name'] ?? $gameLabel);

        $schema = array_filter([
            '@context'      => 'https://schema.org',
            '@type'         => 'Person',
            'name'          => $name,
            'alternateName' => $primaryIgn !== $name ? $primaryIgn : null,
            'identifier'    => $username,
            'url'           => $canonical,
            'description'   => $description,
            'award'         => count($awards) > 0
                ? array_values(array_unique(array_map(
                    static fn (array $a): string => trim(($a['label'] ?? 'Award').' - '.($a['tournamentName'] ?? 'Tournament')),
                    $awards,
                )))
                : null,
        ], static fn ($value): bool => $value !== null);

        return $this->buildPayload(
            title: $title,
            description: $description,
            canonical: $canonical,
            ogType: 'profile',
            image: url($this->resolveGameCover($coverGame)),
            schema: $schema,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forDonate(): array
    {
        return $this->buildPayload(
            title: 'Support & Donate to TournaX — Fuel Grassroots Esports',
            description: 'Support TournaX community esports infrastructure. Back free BGMI and Free Fire tournaments, automated OCR scoreboards, and live leaderboards.',
            canonical: url('/donate'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function forFeatures(): array
    {
        return $this->buildPayload(
            title: 'TournaX Features — Everything for Esports Organizers & Players',
            description: 'Explore all TournaX features for organizers and players: recurring scrim series & slot booking, AI tournament setup, Excel & screenshot scoring, live OBS overlays, match proofs, calendars, career resumes, and polls.',
            canonical: url('/features'),
            image: url(self::DEFAULT_OG_IMAGE),
        );
    }

    /**
     * @param array<string, mixed>|null $schema
     * @return array<string, mixed>
     */
    private function buildPayload(
        string $title,
        string $description,
        string $canonical,
        string $ogType = 'website',
        ?string $image = null,
        ?array $schema = null,
    ): array {
        return array_filter([
            'title'       => $title,
            'description' => $description,
            'canonical'   => $canonical,
            'ogType'      => $ogType,
            'image'       => $image,
            'schema'      => $schema,
        ], static fn ($value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildHomeSchema(string $title, string $description, string $canonical): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'       => 'Organization',
                    'name'        => 'TournaX',
                    'url'         => $canonical,
                    'description' => $description,
                ],
                [
                    '@type'           => 'WebSite',
                    'name'            => 'TournaX',
                    'url'             => $canonical,
                    'potentialAction' => [
                        '@type'       => 'SearchAction',
                        'target'      => url('/tournaments') . '?search={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
                [
                    '@type'               => 'SoftwareApplication',
                    'name'                => $title,
                    'applicationCategory' => 'SportsApplication',
                    'operatingSystem'     => 'Web, Android',
                    'offers'              => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCollectionSchema(string $title, string $description, string $canonical): array
    {
        return [
            '@context'    => 'https://schema.org',
            '@type'       => 'CollectionPage',
            'name'        => $title,
            'description' => $description,
            'url'         => $canonical,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSportsEventSchema(
        Tournament $tournament,
        string $gameName,
        string $description,
        string $canonical,
    ): array {
        $organizerName = $tournament->creator?->organization?->name ?? $tournament->creator?->name ?? 'TournaX Organizer';

        return array_filter([
            '@context'                => 'https://schema.org',
            '@type'                   => 'SportsEvent',
            'name'                    => $tournament->name,
            'description'             => $description,
            'url'                     => $canonical,
            'sport'                   => $gameName,
            'eventStatus'             => $tournament->status === TournamentStatus::Completed
                ? 'https://schema.org/EventCompleted'
                : 'https://schema.org/EventScheduled',
            'startDate'               => $tournament->start_date?->toIso8601String(),
            'endDate'                 => $tournament->end_date?->toIso8601String(),
            'maximumAttendeeCapacity' => $tournament->max_teams ? (int) $tournament->max_teams : null,
            'organizer'               => ['@type' => 'Organization', 'name' => $organizerName],
        ], static fn ($value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildScrimEventSchema(
        ScrimSeries $series,
        string $gameName,
        string $description,
        string $canonical,
    ): array {
        $organizerName = $series->creator?->organization?->name ?? $series->creator?->name ?? 'TournaX Organizer';

        return array_filter([
            '@context'                => 'https://schema.org',
            '@type'                   => 'SportsEvent',
            'name'                    => $series->name,
            'description'             => $description,
            'url'                     => $canonical,
            'sport'                   => $gameName,
            'eventStatus'             => $series->status === ScrimSeriesStatus::Closed
                ? 'https://schema.org/EventCompleted'
                : 'https://schema.org/EventScheduled',
            'startDate'               => $series->start_date?->toIso8601String(),
            'endDate'                 => $series->end_date?->toIso8601String(),
            'maximumAttendeeCapacity' => $series->max_teams_per_slot ? (int) $series->max_teams_per_slot : null,
            'organizer'               => ['@type' => 'Organization', 'name' => $organizerName],
        ], static fn ($value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFaqSchema(): array
    {
        $items = [
            ['What is TournaX?', 'TournaX is a tournament management and esports networking platform for BGMI, Free Fire MAX, COD Mobile, and Valorant players and organizers.'],
            ['Is TournaX free to use?', 'Yes. Players register, form squads, and compete completely free, and organizers can start on the Free Starter tier.'],
            ['How do organizers configure custom point systems?', 'Organizers set placement points, per-kill multipliers, and tie-breakers per tournament or lobby group with automatic leaderboard recalculation.'],
            ['How do players receive Room IDs and Passwords?', 'Room IDs and passwords unlock for assigned lobby players inside match cards and via push notifications prior to match start.'],
        ];

        return [
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array_map(static fn (array $qa): array => [
                '@type'          => 'Question',
                'name'           => $qa[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
            ], $items),
        ];
    }

    private function resolveGameCover(string $gameName): string
    {
        return str_contains(strtolower($gameName), 'free fire')
            ? self::FREEFIRE_OG_IMAGE
            : self::DEFAULT_OG_IMAGE;
    }
}

