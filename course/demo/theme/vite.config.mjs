import { copyFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import baseConfig from '../../../frontend/vite.config.js';

// The base install's build with the Heidestappers theme: main.css and the logo come from this folder.
// Run it from frontend/ (apply.sh does): npx vite build --config ../course/demo/theme/vite.config.mjs
const here = fileURLToPath(new URL('.', import.meta.url));

const heidestappers = () => {
  let outDir;
  return {
    name: 'heidestappers-theme',
    enforce: 'pre',
    configResolved(config) {
      outDir = resolve(config.root, config.build.outDir);
    },
    resolveId(source, importer) {
      if (source.endsWith('css/site/main.css') && importer?.endsWith('/js/site.ts')) {
        return resolve(here, 'main.css');
      }
    },
    // After the static copy of frontend/img/
    closeBundle: {
      order: 'post',
      sequential: true,
      handler() {
        copyFileSync(resolve(here, 'logo/logo.svg'), resolve(outDir, 'img/site/logo.svg'));
      },
    },
  };
};

export default env => {
  const config = baseConfig(env);
  return { ...config, plugins: [heidestappers(), ...config.plugins] };
};
