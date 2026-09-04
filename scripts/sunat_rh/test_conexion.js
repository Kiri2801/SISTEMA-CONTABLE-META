const puppeteer = require('puppeteer-core');
const fs = require('fs');
const path = require('path');

function getChromePath() {
    if (process.env.PUPPETEER_EXECUTABLE_PATH && fs.existsSync(process.env.PUPPETEER_EXECUTABLE_PATH)) {
        return process.env.PUPPETEER_EXECUTABLE_PATH;
    }
    if (process.env.CHROME_PATH && fs.existsSync(process.env.CHROME_PATH)) {
        return process.env.CHROME_PATH;
    }
    const candidatePaths = [
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe'
    ];
    for (const p of candidatePaths) {
        if (fs.existsSync(p)) return p;
    }
    return null;
}

async function runDiagnostic() {
    console.log('====================================================');
    console.log(' DIAGNOSTICO DE CHROME / PUPPETEER EN EL SERVIDOR');
    console.log('====================================================\n');

    const chromePath = getChromePath();
    console.log('1. Buscando navegador en el sistema...');
    if (!chromePath) {
        console.error(' [ERROR] No se encontró Google Chrome ni Microsoft Edge en las rutas estándar.');
        console.error(' Rutas revisadas:');
        console.error(' - C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
        console.error(' - C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe');
        console.error(' - C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe');
        console.error(' - C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe');
        process.exit(1);
    }
    console.log(` [OK] Navegador encontrado en: ${chromePath}`);

    const stats = fs.statSync(chromePath);
    console.log(`      Tamaño del archivo: ${(stats.size / 1024 / 1024).toFixed(2)} MB\n`);

    console.log('2. Probando inicio de Chrome (modo headless: "shell")...');
    let browser = null;
    try {
        browser = await puppeteer.launch({
            executablePath: chromePath,
            headless: 'shell',
            dumpio: true,
            timeout: 30000,
            args: [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--disable-software-rasterizer',
                '--no-first-run',
                '--no-default-browser-check',
                '--disable-extensions'
            ]
        });

        const version = await browser.version();
        console.log(` [OK] ¡Navegador iniciado exitosamente! Versión: ${version}\n`);

        console.log('3. Probando conexión a SUNAT...');
        const page = await browser.newPage();
        await page.goto('https://e-menu.sunat.gob.pe/cl-ti-itmenu/MenuInternet.htm', {
            waitUntil: 'domcontentloaded',
            timeout: 30000
        });

        const title = await page.title();
        console.log(` [OK] ¡Conexión exitosa a SUNAT! Título de página: "${title}"\n`);
        console.log('====================================================');
        console.log(' DIAGNOSTICO: TODO ESTA CONFIGURADO Y FUNCIONANDO');
        console.log('====================================================');

    } catch (err) {
        console.error('\n [FALLO] Ocurrió un error durante la prueba:');
        console.error(' Mensaje:', err.message);
        if (err.stack) {
            console.error('\n Detalle técnico:');
            console.error(err.stack);
        }
    } finally {
        if (browser) {
            await browser.close().catch(() => {});
        }
    }
}

runDiagnostic();
