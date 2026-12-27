<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Tournament\TournamentParticipationRequestResource;
use App\Http\Resources\Tournament\TournamentResource;
use App\Services\OrganizerDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizerDashboardController extends Controller
{
    public function __construct(
        private readonly OrganizerDashboardService $dashboardService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $overview = $this->dashboardService->getOverview((int) $request->user()->id);

        $tournaments = $overview['tournaments'];
        $tournamentItems = $tournaments instanceof \Illuminate\Contracts\Pagination\Paginator
            ? $tournaments->getCollection()
            : collect($tournaments);

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $this->statsToApi($overview['stats'] ?? []),
                'tournaments' => TournamentResource::collection($tournamentItems)->resolve(),
                'pending_requests' => TournamentParticipationRequestResource::collection(
                    $overview['pendingRequests'] ?? [],
                )->resolve(),
                'actionable_matches' => $overview['actionableMatches'] ?? [],
                'open_registration_tournaments' => $overview['openRegistrationTournaments'] ?? [],
                'organization_summary' => $this->organizationToApi($request, $overview['organizationSummary'] ?? []),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return array<string, mixed>
     */
    private function statsToApi(array $stats): array
    {
        return [
            'total_tournaments' => (int) ($stats['totalTournaments'] ?? 0),
            'active_tournaments' => (int) ($stats['activeTournaments'] ?? 0),
            'by_status' => $stats['byStatus'] ?? [],
            'total_enrolled_teams' => (int) ($stats['totalEnrolledTeams'] ?? 0),
            'pending_requests_count' => (int) ($stats['pendingRequestsCount'] ?? 0),
            'open_registrations_count' => (int) ($stats['openRegistrationsCount'] ?? 0),
            'match_stats' => [
                'live' => (int) (($stats['matchStats']['live'] ?? 0)),
                'scheduled' => (int) (($stats['matchStats']['scheduled'] ?? 0)),
                'completed' => (int) (($stats['matchStats']['completed'] ?? 0)),
                'total' => (int) (($stats['matchStats']['total'] ?? 0)),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function organizationToApi(Request $request, array $summary): array
    {
        $rawLogo = isset($summary['logoUrl']) && is_string($summary['logoUrl'])
            ? trim($summary['logoUrl'])
            : '';
        $logoUrl = $rawLogo !== ''
            ? (str_starts_with($rawLogo, 'http://') || str_starts_with($rawLogo, 'https://')
                ? $rawLogo
                : rtrim($request->getSchemeAndHttpHost(), '/') . '/' . ltrim($rawLogo, '/'))
            : null;

        return [
            'configured' => (bool) ($summary['configured'] ?? false),
            'name' => $summary['name'] ?? null,
            'logo_url' => $logoUrl,
            'has_logo' => (bool) ($summary['hasLogo'] ?? false),
            'has_contact_email' => (bool) ($summary['hasContactEmail'] ?? false),
            'has_bio' => (bool) ($summary['hasBio'] ?? false),
            'links_count' => (int) ($summary['linksCount'] ?? 0),
            'completion_percent' => (int) ($summary['completionPercent'] ?? 0),
        ];
    }
}
