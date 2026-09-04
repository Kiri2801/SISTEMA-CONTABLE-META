/**
 * Diagnóstico PROFUNDO - Lanza Chrome manualmente y prueba conectar paso a paso
 * Para Windows Server 2012 R2 con Chrome 109
 */
const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const net = require('net');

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
        const timeout = setTimeout(() => reject(new Error('HTTP timeout 10s')), 10000);
        http.get(url, (res) => {
            clearTimeout(timeout);
            let data = '';
            res.on('data', c => data += c);
            res.on('end', () => resolve(data));
        }).on('error', (err) => {
            clearTimeout(timeout);
            reject(err);
        });
    });
}

function testTcpConnect(host, port) {
    return new Promise((resolve, reject) => {
        const timeout = setTimeout(() => {
            socket.destroy();
            reject(new Error(`TCP timeout 5s conectando a ${host}:${port}`));
        }, 5000);
        const socket = net.createConnection({ host, port }, () => {
            clearTimeout(timeout);
            socket.destroy();
            resolve(true);
        });
        socket.on('error', (err) => {
            clearTimeout(timeout);
            reject(err);
        });
    });
}

async function main() {
    console.log('==========================================================');
    console.log(' DIAGNOSTICO PROFUNDO - Chrome + Red en Windows Server');
    console.log('==========================================================');

    const chromePath = getChromePath();
    if (!chromePath) {
        console.log('[ERROR] No se encontro Chrome.');
        process.exit(1);
    }
    console.log(`\nChrome: ${chromePath}`);
    console.log(`Node:   ${process.version}`);

    const PORT = 9333;

    // Paso 1: Lanzar Chrome manualmente con puerto fijo
    console.log(`\n[PASO 1] Lanzando Chrome en puerto ${PORT}...`);
    const chromeArgs = [
        '--headless',
        '--no-sandbox',
        '--disable-gpu',
        '--disable-dev-shm-usage',
        '--disable-software-rasterizer',
        '--no-first-run',
        '--no-default-browser-check',
        '--disable-extensions',
        `--remote-debugging-port=${PORT}`
    ];

    console.log(`  Comando: "${chromePath}" ${chromeArgs.join(' ')}`);
    
    const chrome = spawn(chromePath, chromeArgs, {
        stdio: ['ignore', 'pipe', 'pipe']
    });

    let chromePid = chrome.pid;
    console.log(`  Chrome PID: ${chromePid}`);

    // Capturar salida de Chrome
    let stderrData = '';
    chrome.stderr.on('data', (data) => {
        stderrData += data.toString();
    });

    chrome.on('error', (err) => {
        console.log(`  [ERROR] Chrome no pudo iniciar: ${err.message}`);
        process.exit(1);
    });

    chrome.on('exit', (code) => {
        console.log(`  [INFO] Chrome cerrado con codigo: ${code}`);
    });

    // Esperar 3 segundos para que Chrome arranque
    await new Promise(r => setTimeout(r, 3000));

    console.log(`  Chrome stderr (primeros 500 chars): ${stderrData.substring(0, 500)}`);

    // Verificar que Chrome siga corriendo
    try {
        process.kill(chromePid, 0);
        console.log(`  [OK] Chrome sigue corriendo (PID ${chromePid})`);
    } catch (e) {
        console.log(`  [FALLO] Chrome NO esta corriendo. Se cerro inesperadamente.`);
        console.log(`  stderr completo: ${stderrData}`);
        process.exit(1);
    }

    // Paso 2: Probar conexión TCP raw al puerto
    console.log(`\n[PASO 2] Probando conexion TCP a 127.0.0.1:${PORT}...`);
    try {
        await testTcpConnect('127.0.0.1', PORT);
        console.log(`  [OK] Conexion TCP a 127.0.0.1:${PORT} exitosa`);
    } catch (err) {
        console.log(`  [FALLO] TCP a 127.0.0.1:${PORT}: ${err.message}`);
    }

    // Probar con localhost
    console.log(`\n[PASO 2b] Probando conexion TCP a localhost:${PORT}...`);
    try {
        await testTcpConnect('localhost', PORT);
        console.log(`  [OK] Conexion TCP a localhost:${PORT} exitosa`);
    } catch (err) {
        console.log(`  [FALLO] TCP a localhost:${PORT}: ${err.message}`);
    }

    // Paso 3: Probar HTTP
    console.log(`\n[PASO 3] Probando HTTP a http://127.0.0.1:${PORT}/json/version...`);
    try {
        const data = await httpGet(`http://127.0.0.1:${PORT}/json/version`);
        console.log(`  [OK] Respuesta HTTP: ${data.substring(0, 200)}`);
    } catch (err) {
        console.log(`  [FALLO] HTTP: ${err.message}`);
    }

    // Probar con localhost
    console.log(`\n[PASO 3b] Probando HTTP a http://localhost:${PORT}/json/version...`);
    try {
        const data = await httpGet(`http://localhost:${PORT}/json/version`);
        console.log(`  [OK] Respuesta HTTP: ${data.substring(0, 200)}`);
    } catch (err) {
        console.log(`  [FALLO] HTTP: ${err.message}`);
    }

    // Paso 4: Probar con puppeteer.connect
    console.log(`\n[PASO 4] Probando puppeteer.connect a 127.0.0.1:${PORT}...`);
    try {
        const puppeteer = require('puppeteer-core');
        const browser = await Promise.race([
            puppeteer.connect({ browserURL: `http://127.0.0.1:${PORT}` }),
            new Promise((_, rej) => setTimeout(() => rej(new Error('Timeout 10s')), 10000))
        ]);
        console.log(`  [OK] Puppeteer conectado! Version: ${await browser.version()}`);
        await browser.disconnect();
    } catch (err) {
        console.log(`  [FALLO] puppeteer.connect: ${err.message}`);
    }

    // Limpiar
    console.log(`\n[LIMPIEZA] Cerrando Chrome...`);
    try {
        chrome.kill();
    } catch (e) {}
    
    await new Promise(r => setTimeout(r, 1000));

    console.log('\n==========================================================');
    console.log(' DIAGNOSTICO FINALIZADO');
    console.log('==========================================================');
}

main().catch(err => {
    console.error('Error fatal:', err);
    process.exit(1);
});
