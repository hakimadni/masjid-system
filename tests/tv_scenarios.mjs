import { chromium } from 'playwright';
import fs from 'fs';
import path from 'path';
import { spawn } from 'child_process';

const scratchDir = '/root/.hermes/cache/scratch';
if (!fs.existsSync(scratchDir)) {
    fs.mkdirSync(scratchDir, { recursive: true });
}

const server = spawn('php', ['artisan', 'serve', '--port=8001'], { stdio: 'inherit' });
await new Promise(resolve => setTimeout(resolve, 3000));

const browser = await chromium.launch({ headless: true });

const resolutions = [
    { width: 1920, height: 1080, name: '1920x1080' },
    { width: 1280, height: 720, name: '1280x720' }
];

const scenarios = [
    { name: 'normal', path: '/jadwal-shalat' },
    { name: 'friday-force', path: '/jadwal-shalat?force_day=5' },
    { name: 'preview-jumat', path: '/jadwal-shalat?preview=jumat' },
    { name: 'preview-media', path: '/jadwal-shalat?preview=media' },
    { name: 'preview-laporan', path: '/jadwal-shalat?preview=laporan' },
    { name: 'preview-kajian', path: '/jadwal-shalat?preview=kajian' },
    { name: 'simulate-adzan', path: '/jadwal-shalat?simulate=04:25' },
    { name: 'simulate-iqomah', path: '/jadwal-shalat?simulate=04:28' },
    { name: 'simulate-sholat', path: '/jadwal-shalat?simulate=04:35' },
    { name: 'simulate-dzuhur', path: '/jadwal-shalat?simulate=12:00' },
    { name: 'simulate-isya', path: '/jadwal-shalat?simulate=19:02' },
];

try {
    for (const res of resolutions) {
        const context = await browser.newContext({
            viewport: { width: res.width, height: res.height }
        });

        for (const sc of scenarios) {
            const page = await context.newPage();
            try {
                await page.goto(`http://127.0.0.1:8001${sc.path}`, { waitUntil: 'networkidle', timeout: 15000 });
                await page.waitForTimeout(1000);
                const screenshotPath = path.join(scratchDir, `tv-blade-scenario-${sc.name}-${res.name}.png`);
                await page.screenshot({ path: screenshotPath, fullPage: false });
                console.log(`Captured: ${screenshotPath}`);
            } catch (e) {
                console.error(`Error in scenario ${sc.name} at ${res.name}:`, e);
            } finally {
                await page.close();
            }
        }

        // Offline scenario
        const pageOffline = await context.newPage();
        try {
            await pageOffline.route('**/jadwal-shalat/data*', route => route.abort());
            await pageOffline.route('**/tv/data*', route => route.abort());
            await pageOffline.goto('http://127.0.0.1:8001/jadwal-shalat', { waitUntil: 'networkidle', timeout: 15000 });
            await pageOffline.waitForTimeout(1000);
            const offlineShot = path.join(scratchDir, `tv-blade-scenario-offline-${res.name}.png`);
            await pageOffline.screenshot({ path: offlineShot, fullPage: false });
            console.log(`Captured: ${offlineShot}`);
        } catch (e) {
            console.error(`Error in offline scenario at ${res.name}:`, e);
        } finally {
            await pageOffline.close();
        }

        await context.close();
    }
} finally {
    await browser.close();
    server.kill();
}
