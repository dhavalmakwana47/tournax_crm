<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Actions\Tournament\GenerateRoundRobinMatchesAction;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GenerateRoundRobinMatchesActionTest extends TestCase
{
    #[Test]
    public function it_is_resolvable_from_the_container(): void
    {
        $action = $this->app->make(GenerateRoundRobinMatchesAction::class);

        $this->assertInstanceOf(GenerateRoundRobinMatchesAction::class, $action);
    }
}
