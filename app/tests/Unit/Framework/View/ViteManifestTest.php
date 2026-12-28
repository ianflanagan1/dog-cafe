<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\View;

use App\Framework\View\ViteManifest;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class ViteManifestTest extends TestCase
{
    public function test_an_entry_is_loaded_as_a_module_script_under_the_base_path(): void
    {
        $viteManifest = ViteManifest::fromJson((string) json_encode([
            'js/pages/login.js' => ['file' => 'assets/login-a1.js', 'isEntry' => true],
        ]), '/build/');

        $this->assertSame(
            '    <script type="module" src="/build/assets/login-a1.js"></script>' . "\n",
            $viteManifest->tags('js/pages/login.js')->markup,
        );
    }

    public function test_a_stylesheet_entry_is_loaded_as_a_stylesheet(): void
    {
        $viteManifest = ViteManifest::fromJson((string) json_encode([
            'css/pages/login.css' => ['file' => 'assets/login-a1.css', 'isEntry' => true],
        ]), '/build/');

        $this->assertSame(
            '    <link rel="stylesheet" href="/build/assets/login-a1.css">' . "\n",
            $viteManifest->tags('css/pages/login.css')->markup,
        );
    }

    public function test_an_entrys_own_css_comes_after_the_css_of_the_chunks_it_imports(): void
    {
        $viteManifest = ViteManifest::fromJson((string) json_encode([
            'js/pages/map.js' => [
                'file'    => 'assets/map-a1.js',
                'imports' => ['_main-b2.js', '_search-c3.js'],
                'css'     => ['assets/map-a1.css'],
            ],
            '_main-b2.js' => ['file' => 'assets/main-b2.js', 'css' => ['assets/main-b2.css']],
            '_search-c3.js' => [
                'file'    => 'assets/search-c3.js',
                'imports' => ['_ajax-d4.js'],
                'css'     => ['assets/search-c3.css'],
            ],
            '_ajax-d4.js' => ['file' => 'assets/ajax-d4.js', 'css' => ['assets/ajax-d4.css']],
        ]), '/build/');

        $this->assertSame(
            [
                '/build/assets/main-b2.css',
                '/build/assets/ajax-d4.css',
                '/build/assets/search-c3.css',
                '/build/assets/map-a1.css',
            ],
            $this->hrefs('stylesheet', $viteManifest->tags('js/pages/map.js')->markup),
        );
    }

    public function test_every_chunk_an_entry_imports_is_preloaded(): void
    {
        $viteManifest = ViteManifest::fromJson((string) json_encode([
            'js/pages/list.js' => ['file' => 'assets/list-a1.js', 'imports' => ['_paginate-b2.js']],
            '_paginate-b2.js' => ['file' => 'assets/paginate-b2.js', 'imports' => ['_ajax-c3.js']],
            '_ajax-c3.js' => ['file' => 'assets/ajax-c3.js'],
        ]), '/build/');

        $this->assertSame(
            ['/build/assets/ajax-c3.js', '/build/assets/paginate-b2.js'],
            $this->hrefs('modulepreload', $viteManifest->tags('js/pages/list.js')->markup),
        );
    }

    public function test_a_chunk_imported_along_several_paths_is_tagged_once(): void
    {
        $viteManifest = ViteManifest::fromJson((string) json_encode([
            'js/pages/list.js' => ['file' => 'assets/list-a1.js', 'imports' => ['_search-b2.js', '_paginate-c3.js']],
            '_search-b2.js' => ['file' => 'assets/search-b2.js', 'imports' => ['_ajax-d4.js']],
            '_paginate-c3.js' => ['file' => 'assets/paginate-c3.js', 'imports' => ['_ajax-d4.js']],
            '_ajax-d4.js' => ['file' => 'assets/ajax-d4.js', 'css' => ['assets/ajax-d4.css']],
        ]), '/build/');

        $tags = $viteManifest->tags('js/pages/list.js')->markup;

        $this->assertSame(
            ['/build/assets/ajax-d4.js', '/build/assets/search-b2.js', '/build/assets/paginate-c3.js'],
            $this->hrefs('modulepreload', $tags),
        );
        $this->assertSame(['/build/assets/ajax-d4.css'], $this->hrefs('stylesheet', $tags));
    }

    public function test_dynamically_imported_chunks_are_left_to_load_on_demand(): void
    {
        $viteManifest = ViteManifest::fromJson((string) json_encode([
            'js/pages/map.js' => ['file' => 'assets/map-a1.js', 'dynamicImports' => ['_lazy-b2.js']],
            '_lazy-b2.js' => ['file' => 'assets/lazy-b2.js', 'css' => ['assets/lazy-b2.css']],
        ]), '/build/');

        $this->assertSame(
            '    <script type="module" src="/build/assets/map-a1.js"></script>' . "\n",
            $viteManifest->tags('js/pages/map.js')->markup,
        );
    }

    public function test_an_entry_missing_from_the_manifest_is_refused(): void
    {
        $viteManifest = ViteManifest::fromJson((string) json_encode([
            'js/pages/login.js' => ['file' => 'assets/login-a1.js'],
        ]), '/build/');

        $this->expectException(UnexpectedValueException::class);

        $viteManifest->tags('js/pages/missing.js');
    }

    public function test_json_that_is_not_a_vite_manifest_is_refused(): void
    {
        $this->expectException(UnexpectedValueException::class);

        ViteManifest::fromJson((string) json_encode(['js/pages/login.js' => ['css' => ['assets/login.css']]]), '/build/');
    }

    /**
     * @return list<string>
     */
    private function hrefs(string $rel, string $tags): array
    {
        preg_match_all('/<link rel="' . $rel . '" href="([^"]+)"/', $tags, $matches);

        return $matches[1];
    }
}
