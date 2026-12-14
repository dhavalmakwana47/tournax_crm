<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class TournamentPollException extends RuntimeException
{
    public static function notFound(): self
    {
        return new self('Tournament poll was not found.');
    }

    public static function unauthorized(): self
    {
        return new self('You are not authorized to manage polls for this tournament.');
    }

    public static function invalidHierarchy(string $detail): self
    {
        return new self("Invalid poll target: {$detail}");
    }

    public static function pollClosed(): self
    {
        return new self('Voting is currently closed for this poll.');
    }

    public static function loginRequired(): self
    {
        return new self('Please sign in to vote on this poll.');
    }

    public static function participantsOnly(): self
    {
        return new self('Only approved squad players registered in this tournament can vote on this poll.');
    }

    public static function alreadyVoted(): self
    {
        return new self('You have already submitted your vote for this poll.');
    }

    public static function invalidOption(): self
    {
        return new self('Selected voting option does not belong to this poll.');
    }

    public static function multipleSelectionNotAllowed(): self
    {
        return new self('This poll only allows selecting a single option.');
    }

    public static function maxSelectionsExceeded(int $max): self
    {
        return new self("You can select at most {$max} options in this poll.");
    }
}

