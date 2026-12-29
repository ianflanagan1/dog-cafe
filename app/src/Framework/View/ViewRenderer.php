<?php

declare(strict_types=1);

namespace App\Framework\View;

use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpEscapedHtmlTemplates\ViteManifest;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpResultType\Failure;
use RuntimeException;

/**
 * Renders a page inside the site's layout, into an HTML response.
 *
 * Gives the layout what every page needs: whether the current request is logged in, the user's picture, and the tags that
 * load the page's stylesheet and script from the frontend build.
 */
final readonly class ViewRenderer
{
    // COUPLED:vite-base: view-renderer
    private const string ASSET_BASE = '/build/';

    // COUPLED:user-picture-folder: view-renderer
    private const string USER_PICTURE_FOLDER = 'user';

    /**
     * @param non-empty-string $assetManifestPath The manifest Vite writes when it builds the frontend
     */
    public function __construct(
        private Auth $auth,
        private MediaUrl $mediaUrl,
        private Site $site,
        private LocalFiles $localFiles,
        private string $assetManifestPath,
    ) {
    }

    public function render(ResponseStatus $responseStatus, Page $page): WebResponse
    {
        $picture = $this->auth->picture();

        return WebResponse::html(
            status: $responseStatus,
            html: $this->site->document(
                page: $page,
                loginState: $this->auth->loginState(),
                userPictureUrl: $picture !== null ? $this->mediaUrl->of(self::USER_PICTURE_FOLDER . '/' . $picture) : null,
                html: $this->assetTags($page->assetName()),
            ),
        );
    }

    public function error(ResponseStatus $responseStatus): WebResponse
    {
        return $this->render($responseStatus, $this->site->errorPage($responseStatus->value));
    }

    /**
     * @param non-empty-string $assetName
     */
    private function assetTags(string $assetName): SafeHtml
    {
        $readResult = $this->localFiles->read($this->assetManifestPath);

        if ($readResult instanceof Failure) {
            throw new RuntimeException('No Vite manifest at ' . $this->assetManifestPath . ': build the frontend');
        }

        $viteManifestResult = ViteManifest::parse(SafeUrl::fromLiteral(self::ASSET_BASE), $readResult->value);

        if ($viteManifestResult instanceof Failure) {
            throw new RuntimeException(
                'Not a Vite manifest: ' . $this->assetManifestPath . ': ' . $viteManifestResult->error->name,
            );
        }

        // COUPLED:vite-entries: view-renderer
        return SafeHtml::concat([
            $this->entryTags($viteManifestResult->value, 'css/pages/' . $assetName . '.css'),
            $this->entryTags($viteManifestResult->value, 'js/pages/' . $assetName . '.js'),
        ]);
    }

    private function entryTags(ViteManifest $viteManifest, string $entry): SafeHtml
    {
        return $viteManifest->tags($entry)
            ?? throw new RuntimeException('No Vite entry for ' . $entry . ': is the frontend built?');
    }
}
