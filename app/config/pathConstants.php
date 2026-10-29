<?php

declare(strict_types=1);

const VIEW_PATH             = __DIR__ . '/../resources/views';
// The local media driver's root (MEDIA_DRIVER=local)
// COUPLED:media-mount. = compose:php media volume target
const MEDIA_PATH            = __DIR__ . '/../storage/media';
const SHARED_BACKEND_PATH   = __DIR__ . '/../shared-backend';
const CONFIG_PATH           = __DIR__;
const CACHE_FILE_PATH       = SHARED_BACKEND_PATH . '/cache';

// Written by the frontend build (frontend/vite.config.js); mounted in dev (compose.yaml), copied into the prod image (deploy/php/Dockerfile)
// COUPLED:vite-build. = frontend:vite.config.js outDir + .vite/manifest.json, docker:php manifest COPY, compose:php ./static mount
const ASSET_MANIFEST_PATH   = '/static/build/.vite/manifest.json';
