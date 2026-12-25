<?php

declare(strict_types=1);

namespace PopNote\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PopNote\Support\TokenGenerator;

final class TokenGeneratorTest extends TestCase
{
    public function testGeneratesA64CharacterHexToken(): void
    {
        $generator = new TokenGenerator();

        $token = $generator->generate();

        self::assertSame(64, strlen($token));
        self::assertMatchesRegularExpression(
            '/^[a-f0-9]{64}$/',
            $token
        );
    }

    public function testGeneratedTokensAreDifferent(): void
    {
        $generator = new TokenGenerator();

        $firstToken = $generator->generate();
        $secondToken = $generator->generate();

        self::assertNotSame($firstToken, $secondToken);
    }

    public function testHashesAreDeterministicAnd64CharactersLong(): void
    {
        $generator = new TokenGenerator();
        $token = $generator->generate();

        $firstHash = $generator->hash($token);
        $secondHash = $generator->hash($token);

        self::assertSame($firstHash, $secondHash);
        self::assertSame(64, strlen($firstHash));
        self::assertMatchesRegularExpression(
            '/^[a-f0-9]{64}$/',
            $firstHash
        );
        self::assertNotSame($token, $firstHash);
    }

    public function testEmptyTokensAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $generator = new TokenGenerator();
        $generator->hash('');
    }
}