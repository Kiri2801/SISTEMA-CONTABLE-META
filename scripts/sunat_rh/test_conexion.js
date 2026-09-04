/**
 * Diagnóstico exhaustivo de Chrome + Puppeteer en Windows Server
 * Prueba AMBOS métodos de conexión: WebSocket vs Pipe
 */
const puppeteer = require('puppeteer-core');
const fs = require('fs');

function getChromePath() {
    const paths = [
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe'
    ];
    for (const p of paths) {
        if (fs.existsSync(p)) return p;
    }
    return null;
}

async function testMethod(name, options) {
    console.log(`\n--- Probando: ${name} ---`);
    const start = Date.now();
    try {
        const browser = await puppeteer.launch(options);
        const elapsed = Date.now() - start;
        const version = await browser.version();
        console.log(`  [OK] Conectado en ${elapsed}ms. Version: ${version}`);
        
        // Probar navegación básica
        const page = await browser.newPage();
        await page.goto('https://www.google.com', { 
            waitUntil: 'domcontentloaded', 
            timeout: 15000 
        });
        console.log(`  [OK] Navegacion exitosa. Titulo: "${await page.title()}"`);
        
        await browser.close();
        console.log(`  [OK] Cerrado correctamente.`);
        return true;
    } catch (err) {
        const elapsed = Date.now() - start;
        console.log(`  [FALLO] Error tras ${elapsed}ms: ${err.message}`);
        return false;
    }
}

async function main() {
    console.log('==========================================================');
    console.log(' DIAGNOSTICO EXHAUSTIVO: Chrome + Puppeteer en Servidor');
    console.log('==========================================================');

    const chromePath = getChromePath();
    if (!chromePath) {
        console.log('\n[ERROR] No se encontro Chrome ni Edge.');
        process.exit(1);
    }
    console.log(`\nNavegador: ${chromePath}`);
    console.log(`Node.js:   ${process.version}`);
    console.log(`OS:        ${process.platform} ${process.arch}`);

    const baseArgs = [
        '--no-sandbox',
        '--disable-setuid-sandbox',
        '--disable-gpu',
        '--disable-dev-shm-usage',
        '--disable-software-rasterizer',
        '--no-first-run',
        '--no-default-browser-check',
        '--disable-extensions'
    ];

    // METODO 1: Pipe (sin red, comunicación directa por stdin/stdout)
    const pipeOk = await testMethod('PIPE (sin red)', {
        executablePath: chromePath,
        pipe: true,
        headless: 'shell',
        timeout: 20000,
        args: baseArgs
    });

    // METODO 2: WebSocket estándar (conexión por red 127.0.0.1)
    const wsOk = await testMethod('WEBSOCKET (red local 127.0.0.1)', {
        executablePath: chromePath,
        headless: 'shell',
        timeout: 20000,
        args: baseArgs
    });

    // METODO 3: headless: true (por si 'shell' no funciona)
    const hOk = await testMethod('PIPE + headless:true', {
        executablePath: chromePath,
        pipe: true,
        headless: true,
        timeout: 20000,
        args: baseArgs
    });

    console.log('\n==========================================================');
    console.log(' RESULTADOS:');
    console.log(`   PIPE (sin red):         ${pipeOk ? 'FUNCIONA' : 'NO FUNCIONA'}`);
    console.log(`   WEBSOCKET (red local):  ${wsOk   ? 'FUNCIONA' : 'NO FUNCIONA'}`);
    console.log(`   PIPE + headless:true:   ${hOk    ? 'FUNCIONA' : 'NO FUNCIONA'}`);
    console.log('==========================================================');

    if (pipeOk) {
        console.log('\n>>> SOLUCION: Usar pipe:true en extraer_rh.js');
    } else if (wsOk) {
        console.log('\n>>> SOLUCION: Usar websocket estandar (sin pipe)');
    } else if (hOk) {
        console.log('\n>>> SOLUCION: Usar pipe:true + headless:true');
    } else {
        console.log('\n>>> NINGÚN MÉTODO FUNCIONO. Verificar:');
        console.log('    - Que Chrome arranca manualmente en el servidor');
        console.log('    - Que no hay antivirus bloqueando');
        console.log('    - Permisos del usuario que ejecuta Node');
    }
}

main().catch(err => {
    console.error('Error fatal:', err);
    process.exit(1);
});
