<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\TownSearchService;
use App\Towns\Town;
use App\Towns\TownDirectory;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCachedTexts;
use Tests\Fakes\FakeTowns;
use Tests\Fixtures\TownBuilder;

final class TownSearchServiceTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{string, list<non-empty-string>}>
     */
    public static function queries(): Iterator
    {
        yield 'the start of a name' => ['ba', ['Bath', 'Barnet']];
        yield 'in capitals' => ['BAT', ['Bath']];
        yield 'with other characters among the letters' => [" b-a't1", ['Bath']];
        yield 'the middle of a name' => ['ath', []];
        yield 'no letters' => ['12 ', []];
        yield 'nothing' => ['', []];
        yield 'more towns than are shown' => ['w', ['Wa', 'Wb', 'Wc', 'Wd', 'We']];
    }

    /**
     * @param list<non-empty-string> $names
     */
    #[DataProvider('queries')]
    public function test_the_first_towns_whose_names_start_with_the_querys_letters_are_found(string $query, array $names): void
    {
        $townSearchService = new TownSearchService(new TownDirectory(
            towns: new FakeTowns([
                TownBuilder::named(id: 1, name: 'Bath')->withVenueCount(9)->build(),
                TownBuilder::named(id: 2, name: 'Barnet')->withVenueCount(8)->build(),
                TownBuilder::named(id: 3, name: 'Wa')->build(),
                TownBuilder::named(id: 4, name: 'Wb')->build(),
                TownBuilder::named(id: 5, name: 'Wc')->build(),
                TownBuilder::named(id: 6, name: 'Wd')->build(),
                TownBuilder::named(id: 7, name: 'We')->build(),
                TownBuilder::named(id: 8, name: 'Wf')->build(),
            ]),
            cachedTexts: new FakeCachedTexts([]),
        ));

        $this->assertSame(
            $names,
            $townSearchService->search($query)->map(static fn (Town $town): string => $town->name)->items,
        );
    }
}
