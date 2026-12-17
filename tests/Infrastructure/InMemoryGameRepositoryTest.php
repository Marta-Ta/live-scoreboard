<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Infrastructure;

use LiveScoreboard\Domain\Exception\GameAlreadyLive;
use LiveScoreboard\Domain\Game;
use LiveScoreboard\Domain\Score;
use LiveScoreboard\Domain\TeamCode;
use LiveScoreboard\Infrastructure\InMemoryGameRepository;
use PHPUnit\Framework\TestCase;

final class InMemoryGameRepositoryTest extends TestCase
{
    private InMemoryGameRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryGameRepository();
    }

    public function testNextSequenceIsMonotonic(): void
    {
        self::assertSame(1, $this->repository->nextSequence());
        self::assertSame(2, $this->repository->nextSequence());
        self::assertSame(3, $this->repository->nextSequence());
    }

    public function testFindIsOrderSensitive(): void
    {
        $game = $this->game('MEX', 'CAN');
        $this->repository->add($game);

        self::assertEquals($game, $this->repository->find(self::code('MEX'), self::code('CAN')));
        self::assertNull($this->repository->find(self::code('CAN'), self::code('MEX')));
    }

    public function testIsTeamPlayingChecksBothSides(): void
    {
        $this->repository->add($this->game('MEX', 'CAN'));

        self::assertTrue($this->repository->isTeamPlaying(self::code('MEX')));
        self::assertTrue($this->repository->isTeamPlaying(self::code('CAN')));
        self::assertFalse($this->repository->isTeamPlaying(self::code('ESP')));
    }

    public function testRemoveFreesTeams(): void
    {
        $game = $this->game('MEX', 'CAN');
        $this->repository->add($game);

        $this->repository->remove($game);

        self::assertNull($this->repository->find(self::code('MEX'), self::code('CAN')));
        self::assertFalse($this->repository->isTeamPlaying(self::code('MEX')));
        self::assertSame([], $this->repository->all());
    }

    public function testAllReturnsStartOrder(): void
    {
        $first = $this->game('MEX', 'CAN');
        $second = $this->game('ESP', 'BRA');
        $third = $this->game('GER', 'FRA');
        $this->repository->add($second);
        $this->repository->add($third);
        $this->repository->add($first);

        self::assertEquals([$first, $second, $third], $this->repository->all());
    }

    public function testChangesAreInvisibleUntilSaved(): void
    {
        $this->repository->add($this->game('MEX', 'CAN'));
        $found = $this->repository->find(self::code('MEX'), self::code('CAN'));
        self::assertNotNull($found);

        $found->updateScore(new Score(1, 0));
        self::assertEquals(Score::zero(), $this->repository->find(self::code('MEX'), self::code('CAN'))?->score);

        $this->repository->save($found);
        self::assertEquals(new Score(1, 0), $this->repository->find(self::code('MEX'), self::code('CAN'))?->score);
    }

    public function testAddedGameIsDetachedFromCaller(): void
    {
        $game = $this->game('MEX', 'CAN');
        $this->repository->add($game);

        $game->updateScore(new Score(5, 0));

        self::assertEquals(Score::zero(), $this->repository->all()[0]->score);
    }

    public function testAddingSamePairTwiceThrows(): void
    {
        $this->repository->add($this->game('MEX', 'CAN'));

        $this->expectException(GameAlreadyLive::class);

        $this->repository->add($this->game('MEX', 'CAN'));
    }

    private function game(string $home, string $away): Game
    {
        return new Game(self::code($home), self::code($away), $this->repository->nextSequence());
    }

    private static function code(string $code): TeamCode
    {
        return TeamCode::fromString($code);
    }
}
