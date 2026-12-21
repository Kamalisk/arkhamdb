<?php

namespace App\Tests\Service;

use App\Service\CardsData;
use PHPUnit\Framework\TestCase;

final class CardsDataReplaceSymbolsTest extends TestCase
{
    private function replace(?string $text): string
    {
        // replaceSymbols() uses none of the service's dependencies.
        $cardsData = (new \ReflectionClass(CardsData::class))->newInstanceWithoutConstructor();

        return $cardsData->replaceSymbols($text);
    }

    public function testTraitMarkup(): void
    {
        // Regression: the port once rendered this as <b><i>{Unbroken}</i></b>.
        $this->assertSame('flip it to its <b><i>Unbroken</i></b> side', $this->replace('flip it to its [[Unbroken]] side'));
    }

    public function testIcons(): void
    {
        $this->assertSame(
            '<span class="icon-action" title="Action"></span> Investigate. <span class="icon-lightning" title="Fast Action"></span>',
            $this->replace('[action] Investigate. [free]'),
        );
    }

    public function testNullAndEmpty(): void
    {
        $this->assertSame('', $this->replace(null));
        $this->assertSame('', $this->replace(''));
    }

    public function testUnknownBracketsStay(): void
    {
        $this->assertSame('[nosuchicon]', $this->replace('[nosuchicon]'));
    }
}
