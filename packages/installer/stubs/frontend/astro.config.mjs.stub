import vue from '@astrojs/vue';
import { defineConfig } from 'astro/config';
import { rmSync } from 'node:fs';
import { resolve } from 'node:path';
import process from 'node:process';

// ICPHP_PUBLIC_DIR: where the build lands, the PHP app's public/ by default.
// ICPHP_API: the PHP app that `astro dev` proxies /rest to.
const publicDir = process.env.ICPHP_PUBLIC_DIR ?? '../public';
const api = process.env.ICPHP_API ?? 'http://localhost:8000';

// The build writes into public/ next to index.php, so it removes only its own old assets.
const cleanAssets = {
  name: 'icphp-clean-assets',
  hooks: {
    'astro:build:start': () => {
      rmSync(resolve(publicDir, 'assets'), { recursive: true, force: true });
    },
  },
};

export default defineConfig({
  integrations: [vue(), cleanAssets],
  outDir: publicDir,
  publicDir: './static',
  build: { format: 'directory', assets: 'assets' },
  vite: {
    build: { emptyOutDir: false },
    // One Vue for the islands and @icphp/client/vue, also when the client is a linked folder.
    resolve: { dedupe: ['vue'] },
    server: { proxy: { '/rest': { target: api, changeOrigin: false } } },
  },
});
