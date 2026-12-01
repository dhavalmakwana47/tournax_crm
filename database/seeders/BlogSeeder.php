<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BlogCtaType;
use App\Enums\BlogPostStatus;
use App\Enums\BlogPostType;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'BGMI', 'slug' => 'bgmi', 'description' => 'BGMI tournament meta, patch notes, drop maps, and competitive scrim guides.', 'sort_order' => 1],
            ['name' => 'Valorant', 'slug' => 'valorant', 'description' => 'Valorant VCT breakdowns, agent comps, and tournament brackets.', 'sort_order' => 2],
            ['name' => 'Guides', 'slug' => 'guides', 'description' => 'Step-by-step tactical scrim guides and squad improvement playbooks.', 'sort_order' => 3],
            ['name' => 'Patch Notes', 'slug' => 'patch-notes', 'description' => 'Competitive patch updates and meta shifts across top esports titles.', 'sort_order' => 4],
            ['name' => 'Organizer Playbooks', 'slug' => 'organizer-playbooks', 'description' => 'How to host tournaments, configure points systems, and broadcast live OBS overlays.', 'sort_order' => 5],
        ];

        $categoryMap = [];
        foreach ($categories as $cat) {
            $categoryMap[$cat['slug']] = BlogCategory::firstOrCreate(
                ['slug' => $cat['slug']],
                $cat,
            );
        }

        $bgmi = Game::where('slug', 'bgmi')->orWhere('name', 'like', '%BGMI%')->first();
        $valorant = Game::where('slug', 'valorant')->orWhere('name', 'like', '%Valorant%')->first();
        $author = User::first();

        $posts = [
            [
                'slug'        => 'bgmi-3-6-update-meta-changes',
                'title'       => 'BGMI 3.6 Update Meta Changes & Competitive Lobby Strategy',
                'category'    => 'patch-notes',
                'game_id'     => $bgmi?->id,
                'post_type'   => BlogPostType::PatchNotes->value,
                'cta_type'    => BlogCtaType::Tournaments->value,
                'is_featured' => true,
                'excerpt'     => 'Breakdown of weapon balance, utility rotations, and vehicle spawns reshaping competitive BGMI scrims after update 3.6.',
                'tags'        => ['BGMI', 'Patch Notes', 'Competitive Meta'],
                'content'     => '<h2>Key Competitive Shifts in BGMI 3.6</h2><p>Custom lobby teams have already begun adjusting early rotations and utility economy around the latest patch changes. Faster mid-game collapses mean compound priority in Zone 2 and Zone 3 matters more than ever.</p><h3>1. Utility &amp; Smoke Coverage</h3><p>Carry at least 4 smokes on your IGL and support player for open-field final circles. Late-zone pushes without coordinated utility are heavily punished in tier-1 lobbies.</p><h3>2. Rotation Timing</h3><p>Leaving edge compounds 20 seconds earlier secures high-ground ridges before sniper crossfires lock down main roads.</p>',
            ],
            [
                'slug'        => 'top-10-landing-spots-on-erangel',
                'title'       => 'Top 10 Landing Spots on Erangel for Competitive Squads',
                'category'    => 'guides',
                'game_id'     => $bgmi?->id,
                'post_type'   => BlogPostType::Guide->value,
                'cta_type'    => BlogCtaType::Tournaments->value,
                'is_featured' => true,
                'excerpt'     => 'Loot density, vehicle spawns, and safe rotation paths for all 10 high-win-rate Erangel drop locations.',
                'tags'        => ['BGMI', 'Erangel', 'Scrim Guides'],
                'content'     => '<h2>Choosing the Right Drop for Your Playstyle</h2><p>Consistent placement points come from surviving the first 5 minutes with full armor and scout vehicles ready.</p><ul><li><strong>Yasnaya Polyana:</strong> High-tier loot with multiple central rotation roads.</li><li><strong>Georgopol North:</strong> Strong vehicle availability and predictable bridge avoids.</li><li><strong>Pochinki Split:</strong> Fast early fights when your fraggers win 4v4 duels.</li><li><strong>Mylta Power:</strong> Controlled loot path for edge-playing squads.</li></ul><blockquote>Pro Tip: Track enemy drop splits inside your group scrims so your IGL knows which rotation roads stay uncontested.</blockquote>',
            ],
            [
                'slug'        => 'pmgc-standings-breakdown-key-takeaways',
                'title'       => 'PMGC Standings Breakdown: Consistency vs. High-Kill Lobbies',
                'category'    => 'bgmi',
                'game_id'     => $bgmi?->id,
                'post_type'   => BlogPostType::Recap->value,
                'cta_type'    => BlogCtaType::Tournaments->value,
                'is_featured' => false,
                'excerpt'     => 'Why top global Battle Royale squads combine early zone positioning with controlled late-game elimination farming.',
                'tags'        => ['PMGC', 'Standings', 'Esports News'],
                'content'     => '<h2>Analyzing Championship Points Distribution</h2><p>Across multi-match finals, a single Chicken Dinner can swing standings by 15+ points—yet consistent top-4 placements keep squads in contention across bad circle pulls.</p><p>Notice how top rosters track lobby kill feeds to third-party weakened fights cleanly without losing anchor players.</p>',
            ],
            [
                'slug'        => 'how-to-host-a-bgmi-custom-room-tournament',
                'title'       => 'How to Host a BGMI Custom Room Tournament from Scratch',
                'category'    => 'organizer-playbooks',
                'game_id'     => $bgmi?->id,
                'post_type'   => BlogPostType::Playbook->value,
                'cta_type'    => BlogCtaType::OrganizerSignup->value,
                'is_featured' => false,
                'excerpt'     => 'Complete organizer checklist covering squad registration links, slot distribution, custom room IDs, and live scoreboards.',
                'tags'        => ['Organizer Guide', 'Custom Rooms', 'BGMI'],
                'content'     => '<h2>Step-by-Step Hosting Blueprint</h2><p>Running smooth community tournaments requires structured signups and transparent standings—not messy spreadsheets.</p><ol><li><strong>Open Team Registration:</strong> Share a verified signup URL so captains submit rosters and Character UIDs online.</li><li><strong>Seed Groups Fairly:</strong> Auto-distribute approved squads evenly across Group A, B, and C lobbies.</li><li><strong>Score Matches Live:</strong> Update live eliminations and placement points immediately after every match.</li></ol>',
            ],
            [
                'slug'        => 'best-battle-royale-points-system-format',
                'title'       => 'Best Battle Royale Points System Format for Competitive Lobbies',
                'category'    => 'organizer-playbooks',
                'game_id'     => $bgmi?->id,
                'post_type'   => BlogPostType::Playbook->value,
                'cta_type'    => BlogCtaType::OrganizerSignup->value,
                'is_featured' => false,
                'excerpt'     => 'Comparing 10-point vs 15-point placement tables with 1-point-per-kill scoring to balance survival and aggression.',
                'tags'        => ['Points System', 'Organizer Guide', 'Format'],
                'content'     => '<h2>Balancing Placement Points and Finish Points</h2><p>Under modern competitive Battle Royale scoring, #1 earns 10–15 placement points with every finish adding 1 point. This prevents passive camping while keeping end-zones stacked and exciting for viewers.</p>',
            ],
            [
                'slug'        => 'how-to-set-up-obs-live-leaderboard-overlay',
                'title'       => 'How to Set Up an OBS Live Leaderboard Overlay for Streams',
                'category'    => 'organizer-playbooks',
                'game_id'     => $valorant?->id ?? $bgmi?->id,
                'post_type'   => BlogPostType::Playbook->value,
                'cta_type'    => BlogCtaType::OrganizerSignup->value,
                'is_featured' => false,
                'excerpt'     => 'Add real-time transparent tournament standings directly into OBS Studio or Streamlabs in under 2 minutes.',
                'tags'        => ['OBS Overlay', 'Broadcast', 'Live Scoring'],
                'content'     => '<h2>Broadcast-Ready Standings Without Manual Graphics</h2><p>Inside your TournaX tournament hub, copy your unique OBS Browser Source URL, paste it into OBS at 1920x1080 with transparent background enabled, and every kill or rank update syncs live on stream.</p>',
            ],
        ];

        foreach ($posts as $idx => $item) {
            $coverPath = 'blog-covers/' . $item['slug'] . '.jpg';

            $post = BlogPost::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'blog_category_id'  => $categoryMap[$item['category']]->id ?? null,
                    'game_id'           => $item['game_id'],
                    'author_id'         => $author?->id,
                    'title'             => $item['title'],
                    'post_type'         => $item['post_type'],
                    'excerpt'           => $item['excerpt'],
                    'content'           => $item['content'],
                    'cover_image_path'  => $coverPath,
                    'cta_type'          => $item['cta_type'],
                    'status'            => BlogPostStatus::Published->value,
                    'is_featured'       => $item['is_featured'],
                    'read_time_minutes' => 3,
                    'published_at'      => now()->subHours(($idx + 1) * 6),
                ],
            );

            if (! $post->cover_image_path) {
                $post->update(['cover_image_path' => $coverPath]);
            }

            $tagIds = [];
            foreach ($item['tags'] as $tagName) {
                $tag = BlogTag::firstOrCreate(
                    ['slug' => Str::slug($tagName)],
                    ['name' => $tagName],
                );
                $tagIds[] = $tag->id;
            }
            $post->tags()->syncWithoutDetaching($tagIds);
        }
    }
}

