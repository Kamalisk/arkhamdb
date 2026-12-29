<?php

namespace App\Tests\Command;

use App\Command\ImportStdCommand;
use PHPUnit\Framework\TestCase;

class ImportTabooInheritTest extends TestCase
{
	private function resolve(array $taboos, int $index): array
	{
		$command = (new \ReflectionClass(ImportStdCommand::class))->newInstanceWithoutConstructor();
		$method = new \ReflectionMethod(ImportStdCommand::class, 'resolveTabooCards');
		$method->setAccessible(true);

		return $method->invoke($command, $taboos, $taboos[$index]);
	}

	public function testInheritsThroughAChainAndOwnEntriesWin(): void
	{
		$taboos = [
			['code' => '007', 'cards' => [['code' => '01001', 'xp' => 1], ['code' => '01002', 'xp' => 2]]],
			['id' => 8, 'code' => '008', 'inherit' => 7, 'cards' => [['code' => '01003', 'xp' => 3]]],
			['id' => 9, 'code' => '009', 'inherit' => 8, 'cards' => [['code' => '01001', 'text' => 'new']]],
		];

		$this->assertSame($taboos[0]['cards'], $this->resolve($taboos, 0));
		$this->assertSame([
			['code' => '01002', 'xp' => 2],
			['code' => '01003', 'xp' => 3],
			['code' => '01001', 'text' => 'new'],
		], $this->resolve($taboos, 2));
	}

	public function testUnknownParentFails(): void
	{
		$this->expectExceptionMessage('unknown taboo [99]');
		$this->resolve([['id' => 1, 'code' => '001', 'inherit' => 99, 'cards' => []]], 0);
	}

	public function testCircularInheritFails(): void
	{
		$this->expectExceptionMessage('inherits from itself');
		$this->resolve([
			['id' => 1, 'code' => '001', 'inherit' => 2, 'cards' => []],
			['id' => 2, 'code' => '002', 'inherit' => 1, 'cards' => []],
		], 0);
	}
}
