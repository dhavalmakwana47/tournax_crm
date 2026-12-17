<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\TournamentStatus;
use App\Repositories\Contracts\BlogRepositoryInterface;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Support\Carbon;

class SitemapService
{
    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly GameRepositoryInterface $gameRepository,
        private readonly BlogRepositoryInterface $blogRepository,
        private readonly PlayerStatsRepositoryInterface $playerStatsRepository,
        private readonly ?ScrimRepositoryInterface $scrimRepository = null,
    ) {}

    public function buildXml(): string
    {
        $urls = $this->collectEntries();

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $entry) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>' . e($entry['loc']) . '</loc>';
            if ($entry['lastmod'] !== null) {
                $lines[] = '    <lastmod>' . e($entry['lastmod']) . '</lastmod>';
            }
            $lines[] = '    <changefreq>' . e($entry['changefreq']) . '</changefreq>';
            $lines[] = '    <priority>' . e($entry['priority']) . '</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines) . "\n";
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function collectEntries(): array
    {
        $entries = $this->staticEntries();

        foreach ($this->gameRepository->allActive() as $game) {
            if (! empty($game->slug)) {
                $entries[] = $this->entry(
                    loc: url("/tournaments/game/{$game->slug}"),
                    lastmod: $game->updated_at,
                    changefreq: 'daily',
                    priority: '0.8',
                );
            }
        }

        $allowedStatuses = [
            TournamentStatus::Published->value,
            TournamentStatus::Live->value,
            TournamentStatus::Completed->value,
        ];

        foreach ($this->tournamentRepository->getPublicForSitemap($allowedStatuses) as $tournament) {
            $entries[] = $this->entry(
                loc: url("/tournaments/{$tournament->slug}"),
                lastmod: $tournament->updated_at,
                changefreq: $tournament->status === TournamentStatus::Live ? 'hourly' : 'daily',
                priority: '0.9',
            );
        }

        if ($this->scrimRepository !== null) {
            foreach ($this->scrimRepository->getPublicForSitemap() as $series) {
                $entries[] = $this->entry(
                    loc: url("/scrims/{$series->slug}"),
                    lastmod: $series->updated_at,
                    changefreq: 'daily',
                    priority: '0.85',
                );
            }
        }

        $this->appendBlogEntries($entries);
        $this->appendPlayerEntries($entries);

        return $entries;
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function staticEntries(): array
    {
        return [
            $this->entry(url('/'), null, 'daily', '1.0'),
            $this->entry(url('/features'), null, 'weekly', '0.8'),
            $this->entry(url('/tournaments'), null, 'hourly', '0.9'),
            $this->entry(url('/blog'), null, 'daily', '0.9'),
            $this->entry(url('/pricing'), null, 'weekly', '0.8'),
            $this->entry(url('/faq'), null, 'monthly', '0.7'),
            $this->entry(url('/donate'), null, 'monthly', '0.7'),
            $this->entry(url('/download-beta'), null, 'weekly', '0.7'),
            $this->entry(url('/contact'), null, 'monthly', '0.6'),
            $this->entry(url('/privacy-policy'), null, 'yearly', '0.3'),
        ];
    }

    /**
     * @param list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}> $entries
     */
    private function appendBlogEntries(array &$entries): void
    {
        foreach ($this->blogRepository->getPublishedForSitemap() as $post) {
            $entries[] = $this->entry(
                loc: url("/blog/{$post->slug}"),
                lastmod: $post->updated_at ?? $post->published_at,
                changefreq: 'weekly',
                priority: '0.8',
            );
        }

        foreach ($this->blogRepository->allCategoriesWithPublishedCount() as $category) {
            $entries[] = $this->entry(url("/blog/category/{$category->slug}"), null, 'weekly', '0.6');
        }

        foreach ($this->blogRepository->allTagsWithPublishedCount() as $tag) {
            $entries[] = $this->entry(url("/blog/tag/{$tag->slug}"), null, 'weekly', '0.5');
        }
    }

    /**
     * @param list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}> $entries
     */
    private function appendPlayerEntries(array &$entries): void
    {
        foreach ($this->playerStatsRepository->getPublicPlayerResumesForSitemap() as $playerUser) {
            if (! empty($playerUser->username)) {
                $entries[] = $this->entry(
                    loc: url("/players/{$playerUser->username}"),
                    lastmod: $playerUser->updated_at,
                    changefreq: 'weekly',
                    priority: '0.7',
                );
            }
        }
    }

    /**
     * @return array{loc: string, lastmod: ?string, changefreq: string, priority: string}
     */
    private function entry(string $loc, ?Carbon $lastmod, string $changefreq, string $priority): array
    {
        return [
            'loc'        => $loc,
            'lastmod'    => $lastmod?->toAtomString(),
            'changefreq' => $changefreq,
            'priority'   => $priority,
        ];
    }
}

