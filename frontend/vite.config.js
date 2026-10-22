import { readdirSync } from 'node:fs';
import { defineConfig } from 'vite';

// Each page has a script entry, js/pages/<page>.js, and a stylesheet entry, css/pages/<page>.css,
// named for its directory in app/resources/views/pages/ (COUPLED:vite-entries. = app:ViewRenderer::assetTags())
//
// Stylesheets stay out of the scripts' imports: Rollup would split them into shared chunks whose order
// needn't match the source, where an @import list keeps each page's cascade exactly as written
const entries = (dir, extension) => readdirSync(dir)
    .filter((file) => file.endsWith(extension))
    .map((file) => `${dir}/${file}`);

export default defineConfig({
    // COUPLED:vite-build. = app:ViewRenderer::ASSET_BASE, app:pathConstants.php ASSET_MANIFEST_PATH (outDir), nginx:location /build/, docker:php manifest COPY
    base: '/build/',
    publicDir: false,
    build: {
        outDir: '../static/build',
        emptyOutDir: true,
        manifest: true,
        // A bind mount from a macOS host (Colima, Docker Desktop) doesn't pass file events into the container, so the
        // dev stack's watcher polls. Only with --watch, as setting build.watch would turn a plain build into a watch too.
        // Vite maps chokidar's options onto Rolldown's watcher
        watch: process.argv.includes('--watch')
            ? { chokidar: { usePolling: true, interval: 300 } }
            : null,
        rollupOptions: {
            input: [...entries('js/pages', '.js'), ...entries('css/pages', '.css')],
        },
    },
});
