import { spawn } from 'node:child_process';
import { existsSync, mkdirSync } from 'node:fs';
import path from 'node:path';
import { setTimeout as wait } from 'node:timers/promises';

const BASE_URL = 'http://127.0.0.1:8010';
const ARTIFACT_DIR = 'storage/logs/e2e-artifacts';
const BROWSERS_DIR = process.env.PLAYWRIGHT_BROWSERS_PATH || path.resolve('storage/playwright-browsers');
const PLAYWRIGHT_ENV = { ...process.env, PLAYWRIGHT_BROWSERS_PATH: BROWSERS_DIR };
const SYSTEM_BROWSER_CANDIDATES = [
  process.env.PLAYWRIGHT_CHROME_PATH,
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
].filter(Boolean);

function run(command, args, opts = {}) {
  return new Promise((resolve, reject) => {
    const child = spawn(command, args, { stdio: 'inherit', shell: true, env: PLAYWRIGHT_ENV, ...opts });
    child.on('exit', (code) => {
      if (code === 0) resolve();
      else reject(new Error(`${command} ${args.join(' ')} failed with code ${code}`));
    });
  });
}

async function waitForServer(url, retries = 30) {
  for (let i = 0; i < retries; i++) {
    try {
      const res = await fetch(`${url}/login`);
      if (res.ok) return;
    } catch {}
    await wait(1000);
  }
  throw new Error('Server did not become ready for E2E.');
}

async function main() {
  mkdirSync(ARTIFACT_DIR, { recursive: true });
  mkdirSync(BROWSERS_DIR, { recursive: true });
  process.env.PLAYWRIGHT_BROWSERS_PATH = BROWSERS_DIR;
  console.log(`Using Playwright browsers path: ${BROWSERS_DIR}`);

  await run('php', ['artisan', 'migrate', '--force']);
  await run('php', ['artisan', 'db:seed', '--force']);
  await run('php', ['artisan', 'demo:seed-pos']);
  try {
    await run('npx', ['playwright', 'install', 'chromium']);
  } catch (error) {
    console.warn('Playwright browser install failed, continuing with existing browser cache if available.');
  }

  const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', '--port=8010'], {
    shell: true,
    stdio: 'inherit',
    env: PLAYWRIGHT_ENV,
  });

  try {
    await waitForServer(BASE_URL);

    const { chromium } = await import('playwright');
    const browser = await launchBrowser(chromium);
    const context = await browser.newContext();
    const page = await context.newPage();

    await page.goto(`${BASE_URL}/login`);
    await page.fill('input[name="email"]', 'owner@example.com');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL(`${BASE_URL}/dashboard`, { timeout: 15000 });
    await page.screenshot({ path: `${ARTIFACT_DIR}/01-dashboard.png`, fullPage: true });

    await page.goto(`${BASE_URL}/pos`);
    await page.fill('#pos-search', 'Demo Paracetamol');
    await page.getByRole('button', { name: /Demo Paracetamol/i }).first().click();
    await page.fill('input[wire\\:model\\.live="paidAmount"]', '1000');
    await page.waitForFunction(() => {
      const btn = document.querySelector('#pos-checkout');
      return !!btn && !btn.disabled;
    }, { timeout: 15000 });
    await page.click('#pos-checkout');
    await page.getByText('Sale completed successfully.').waitFor({ timeout: 10000 });
    await page.screenshot({ path: `${ARTIFACT_DIR}/02-pos-sale.png`, fullPage: true });

    const [receiptPage] = await Promise.all([
      context.waitForEvent('page'),
      page.getByRole('link', { name: /Print Last Receipt/i }).click(),
    ]);
    await receiptPage.waitForLoadState('domcontentloaded');
    await receiptPage.getByText('Pharmacy Receipt').waitFor();
    await receiptPage.screenshot({ path: `${ARTIFACT_DIR}/03-receipt.png`, fullPage: true });

    await page.goto(`${BASE_URL}/reports`);
    await page.getByRole('heading', { name: 'Reports' }).waitFor();
    await page.screenshot({ path: `${ARTIFACT_DIR}/04-reports.png`, fullPage: true });

    await browser.close();
    console.log(`E2E gate passed. Artifacts: ${ARTIFACT_DIR}`);
  } finally {
    server.kill('SIGTERM');
  }
}

async function launchBrowser(chromium) {
  try {
    return await chromium.launch({ headless: true });
  } catch (error) {
    const message = String(error?.message || '');
    const missingManagedBrowser = message.includes("Executable doesn't exist");
    if (!missingManagedBrowser) {
      throw error;
    }

    const systemBrowser = SYSTEM_BROWSER_CANDIDATES.find((candidate) => existsSync(candidate));
    if (!systemBrowser) {
      throw error;
    }

    console.warn(`Managed Playwright browser unavailable. Falling back to system browser: ${systemBrowser}`);
    return chromium.launch({
      headless: true,
      executablePath: systemBrowser,
    });
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
