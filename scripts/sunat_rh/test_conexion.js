/**
 * Test directo de WebSocket a Chrome 109
 * Determina si el problema es ws@8.21.3 con Chrome 109
 */
const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');

function getChromePath() {
    const paths = [
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    ];
    for (const p of paths) {
        if (fs.existsSync(p)) return p;
    }
    return null;
}

function httpGet(url) {
    return new Promise((resolve, reject) => {
        const timeout = setTimeout(() => reject(new Error('HTTP timeout')), 10000);
        http.get(url, (res) => {
            clearTimeout(timeout);
            let data = '';
            res.on('data', c => data += c);
            res.on('end', () => resolve(data));
        }).on('error', (err) => { clearTimeout(timeout); reject(err); });
    });
}

async function main() {
    console.log('=== TEST WEBSOCKET DIRECTO ===\n');

    const chromePath = getChromePath();
    const PORT = 9444;

    // Lanzar Chrome
    console.log('[1] Lanzando Chrome...');
    const chrome = spawn(chromePath, [
        '--headless', '--no-sandbox', '--disable-gpu',
        '--disable-extensions', `--remote-debugging-port=${PORT}`
    ], { stdio: ['ignore', 'pipe', 'pipe'] });

    await new Promise(r => setTimeout(r, 3000));

    // Obtener WebSocket URL
    console.log('[2] Obteniendo WebSocket URL...');
    let wsUrl;
    try {
        const data = await httpGet(`http://127.0.0.1:${PORT}/json/version`);
        const json = JSON.parse(data);
        wsUrl = json.webSocketDebuggerUrl;
        console.log(`    URL: ${wsUrl}`);
        console.log(`    Browser: ${json.Browser}`);
    } catch (err) {
        console.log(`    [FALLO] ${err.message}`);
        chrome.kill();
        return;
    }

    // Test A: ws@8.21.3 de puppeteer-core (con opciones de Puppeteer)
    console.log('\n[3a] Probando ws@8.21.3 CON opciones de Puppeteer...');
    const WS = require('ws');
    try {
        await new Promise((resolve, reject) => {
            const timeout = setTimeout(() => reject(new Error('Timeout 8s')), 8000);
            const ws = new WS(wsUrl, [], {
                followRedirects: true,
                perMessageDeflate: false,
                allowSynchronousEvents: false,
                maxPayload: 256 * 1024 * 1024,
                headers: { 'User-Agent': 'Puppeteer Test' }
            });
            ws.on('open', () => { clearTimeout(timeout); ws.close(); resolve(); });
            ws.on('error', (err) => { clearTimeout(timeout); reject(err); });
        });
        console.log('    [OK] Conectado con opciones de Puppeteer');
    } catch (err) {
        console.log(`    [FALLO] ${err.message}`);
    }

    // Test B: ws SIN opciones extras
    console.log('\n[3b] Probando ws@8.21.3 SIN opciones extras...');
    try {
        await new Promise((resolve, reject) => {
            const timeout = setTimeout(() => reject(new Error('Timeout 8s')), 8000);
            const ws = new WS(wsUrl);
            ws.on('open', () => { clearTimeout(timeout); ws.close(); resolve(); });
            ws.on('error', (err) => { clearTimeout(timeout); reject(err); });
        });
        console.log('    [OK] Conectado sin opciones');
    } catch (err) {
        console.log(`    [FALLO] ${err.message}`);
    }

    // Test C: HTTP upgrade manual (sin ws library)
    console.log('\n[3c] Probando HTTP Upgrade manual (sin libreria ws)...');
    try {
        await new Promise((resolve, reject) => {
            const timeout = setTimeout(() => reject(new Error('Timeout 8s')), 8000);
            const url = new URL(wsUrl);
            const key = Buffer.from('test-key-12345678').toString('base64');
            const req = http.request({
                hostname: url.hostname,
                port: url.port,
                path: url.pathname,
                method: 'GET',
                headers: {
                    'Connection': 'Upgrade',
                    'Upgrade': 'websocket',
                    'Sec-WebSocket-Version': '13',
                    'Sec-WebSocket-Key': key
                }
            });
            req.on('upgrade', (res, socket) => {
                clearTimeout(timeout);
                console.log(`    [OK] HTTP Upgrade exitoso! Status: ${res.statusCode || '101'}`);
                socket.destroy();
                resolve();
            });
            req.on('response', (res) => {
                clearTimeout(timeout);
                reject(new Error(`HTTP ${res.statusCode} en vez de Upgrade`));
            });
            req.on('error', (err) => { clearTimeout(timeout); reject(err); });
            req.end();
        });
    } catch (err) {
        console.log(`    [FALLO] ${err.message}`);
    }

    // Test D: puppeteer.connect con browserWSEndpoint directo
    console.log('\n[4] Probando puppeteer.connect con browserWSEndpoint...');
    try {
        const puppeteer = require('puppeteer-core');
        const browser = await Promise.race([
            puppeteer.connect({ browserWSEndpoint: wsUrl }),
            new Promise((_, rej) => setTimeout(() => rej(new Error('Timeout 10s')), 10000))
        ]);
        console.log(`    [OK] Conectado! Version: ${await browser.version()}`);
        await browser.disconnect();
    } catch (err) {
        console.log(`    [FALLO] ${err.message}`);
    }

    // Limpiar
    chrome.kill();
    await new Promise(r => setTimeout(r, 500));
    console.log('\n=== TEST FINALIZADO ===');
}

main().catch(err => { console.error('Fatal:', err); process.exit(1); });
