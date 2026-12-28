<?php

declare(strict_types=1);

namespace App\Framework\View;

use App\Framework\Support\Url;
use UnexpectedValueException;

/**
 * The `<script>` and `<link>` tags that load a Vite entry, read from the manifest Vite writes at build time.
 *
 * File names carry a content hash, so each URL can be cached forever and a changed file gets a new one.
 * See https://vite.dev/guide/backend-integration
 *
 * @phpstan-type Chunk array{
 *      file: non-empty-string,
 *      imports?: list<string>,
 *      css?: list<string>,
 * }
 */
final readonly class ViteManifest
{
    /**
     * @param array<string, Chunk> $chunks Keyed by source path for entries, by `_<name>` for shared chunks
     * @param non-empty-string $base URL path the build output is served under, ending in `/`
     */
    private function __construct(private array $chunks, private string $base)
    {
    }

    /**
     * @param non-empty-string $base
     */
    public static function fromJson(string $json, string $base): self
    {
        $decoded = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);

        if (!is_array($decoded)) {
            throw new UnexpectedValueException('Vite manifest is not an object');
        }

        $chunks = [];

        foreach ($decoded as $key => $chunk) {
            $chunks[(string) $key] = self::chunk((string) $key, $chunk);
        }

        return new self($chunks, $base);
    }

    /**
     * A stylesheet entry is one `<link>`.
     *
     * A script entry gets its stylesheets first, in the order the entry imports them, then its script, and a preload for
     * each chunk it imports, so the browser fetches them in parallel.
     *
     * @param string $entry Source path relative to Vite's root, e.g. `js/pages/map.js`
     */
    public function tags(string $entry): Html
    {
        $chunk = $this->chunks[$entry]
            ?? throw new UnexpectedValueException("No Vite entry for {$entry}: is the frontend built?");

        if (str_ends_with($chunk['file'], '.css')) {
            return $this->stylesheetTag($chunk['file']);
        }

        $imported = $this->importedChunks($chunk, []);

        $stylesheets = [];
        foreach ([...$imported, $chunk] as $each) {
            foreach ($each['css'] ?? [] as $css) {
                $stylesheets[$css] = true;
            }
        }

        $tags = [];

        foreach (array_keys($stylesheets) as $css) {
            $tags[] = $this->stylesheetTag($css);
        }

        $tags[] = Html::fill('    <script type="module" src="{url}"></script>' . "\n", ['url' => Url::from($this->base . $chunk['file'])]);

        foreach ($imported as $each) {
            $tags[] = Html::fill('    <link rel="modulepreload" href="{url}">' . "\n", ['url' => Url::from($this->base . $each['file'])]);
        }

        return Html::concat($tags);
    }

    private function stylesheetTag(string $file): Html
    {
        return Html::fill('    <link rel="stylesheet" href="{url}">' . "\n", ['url' => Url::from($this->base . $file)]);
    }

    /**
     * Depth first, each chunk after the chunks it imports, as the browser evaluates them.
     *
     * @param Chunk $chunk
     * @param array<string, Chunk> $seen
     * @return array<string, Chunk>
     */
    private function importedChunks(array $chunk, array $seen): array
    {
        foreach ($chunk['imports'] ?? [] as $key) {
            if (isset($seen[$key])) {
                continue;
            }

            $imported = $this->chunks[$key]
                ?? throw new UnexpectedValueException("Vite manifest imports missing chunk {$key}");

            $seen = $this->importedChunks($imported, $seen + [$key => $imported]);

            // Re-add so it lands after its own imports
            unset($seen[$key]);
            $seen[$key] = $imported;
        }

        return $seen;
    }

    /**
     * @return Chunk
     */
    private static function chunk(string $key, mixed $chunk): array
    {
        if (!is_array($chunk) || !isset($chunk['file']) || !is_string($chunk['file']) || $chunk['file'] === '') {
            throw new UnexpectedValueException("Vite manifest chunk {$key} has no file");
        }

        $result = ['file' => $chunk['file']];

        foreach (['imports', 'css'] as $list) {
            if (!isset($chunk[$list])) {
                continue;
            }

            if (!is_array($chunk[$list]) || !array_is_list($chunk[$list])) {
                throw new UnexpectedValueException("Vite manifest chunk {$key} has a malformed {$list} list");
            }

            $result[$list] = array_map(
                static fn (mixed $item): string => is_string($item)
                    ? $item
                    : throw new UnexpectedValueException("Vite manifest chunk {$key} has a malformed {$list} list"),
                $chunk[$list],
            );
        }

        return $result;
    }
}
