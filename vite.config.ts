import fs from 'fs';
import path from 'path';
import {defineConfig} from 'vite';

const STATIC_DIRS = ['assets', 'includes', 'pages', 'business', 'content', 'dev-mocks'];

export default defineConfig(() => {
  return {
    plugins: [
      {
        name: 'copy-static-mpa-directories',
        apply: 'build',
        closeBundle(error?: Error): void {
          if (error) {
            return;
          }
          const distDir = path.resolve(import.meta.dirname, 'dist');
          if (!fs.existsSync(distDir)) {
            return;
          }
          for (const dirName of STATIC_DIRS) {
            const srcDir = path.resolve(import.meta.dirname, dirName);
            const targetDir = path.resolve(distDir, dirName);
            if (fs.existsSync(srcDir)) {
              fs.cpSync(srcDir, targetDir, {recursive: true, force: true});
            }
          }
        },
      },
    ],
    server: {
      hmr: process.env.DISABLE_HMR !== 'true',
      watch: process.env.DISABLE_HMR === 'true' ? null : {},
      proxy: {
        '/admin': {
          target: process.env.API_PROXY_TARGET || 'http://127.0.0.1:8000',
          changeOrigin: false,
        },
        '/api': {
          target: process.env.API_PROXY_TARGET || 'http://127.0.0.1:8000',
          changeOrigin: false,
        },
      },
    },
  };
});
