import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { createServer } from 'node:net';
import { setTimeout as sleep } from 'node:timers/promises';
import { chromium } from 'playwright-core';

async function findFreePort() {
    const server = createServer().listen(0, '127.0.0.1');

    await once(server, 'listening');

    const { port } = server.address();

    server.close();

    return port;
}

async function waitUntilReady(url) {
    for (let attempt = 0; attempt < 100; attempt++) {
        try {
            const response = await fetch(url);

            if (response.ok) {
                return;
            }
        } catch {
            // Not listening yet.
        }

        await sleep(100);
    }

    throw new Error(`The demo does not answer at ${url}. Try: php -S 127.0.0.1:8000 tests/browser/server.php`);
}

/** Serves the demo in tests/Fixtures and opens a browser for it. */
export async function startDemo() {
    const port = await findFreePort();
    const url = `http://127.0.0.1:${port}`;
    const server = spawn('php', ['-S', `127.0.0.1:${port}`, 'tests/browser/server.php'], {
        // Several workers, so that requests can overtake each other.
        env: { ...process.env, PHP_CLI_SERVER_WORKERS: '4' },
        stdio: 'ignore',
        detached: true,
    });

    async function stopServer() {
        const exit = once(server, 'exit');

        process.kill(-server.pid);
        await exit;
    }

    try {
        await waitUntilReady(url);

        const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });

        return {
            url,
            browser,
            async stop() {
                await browser.close();
                await stopServer();
            },
        };
    } catch (error) {
        await stopServer();

        throw error;
    }
}

/** A page that remembers everything that went wrong in it. */
export async function openPage(demo, path) {
    const context = await demo.browser.newContext({ baseURL: demo.url });
    const page = await context.newPage();
    const errors = [];

    page.setDefaultTimeout(5000);
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(message.text());
        }
    });

    await page.goto(path);

    return { page, errors };
}
