import { existsSync } from 'node:fs';

const manifest = 'public/build/manifest.json';
if (!existsSync(manifest)) {
  console.error(`Missing ${manifest}. Run "npm run build" before deploy.`);
  process.exit(1);
}

console.log(`OK: ${manifest} exists.`);
