<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

echo "Iniciando creación de tabla WEB.CONCILIACION_NAVA...\n";

try {
    // Si la tabla ya existe, no hacemos nada o la reiniciamos
    // En este caso, la creamos si no existe.
    
    $sql = "
    IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[WEB].[CONCILIACION_NAVA]') AND type in (N'U'))
    BEGIN
        CREATE TABLE [WEB].[CONCILIACION_NAVA](
            [ID] [varchar](50) NOT NULL,
            [COD_EMPRESA] [varchar](50) NOT NULL,
            [ANIO] [int] NOT NULL,
            [PERIODO_ID] [varchar](50) NOT NULL,
            [TIPO_ASIENTO_ID] [varchar](50) NOT NULL,
            [COMPRO] [varchar](100) NULL,
            [FECHA] [varchar](20) NULL,
            [GLOSA] [text] NULL,
            [CODDOC] [varchar](20) NULL,
            [NRODOC] [varchar](50) NULL,
            [CODREF] [varchar](20) NULL,
            [NROREF] [varchar](50) NULL,
            [CUENTA] [varchar](50) NULL,
            [DESCRI] [text] NULL,
            [ORIGEN] [varchar](50) NULL,
            [NOMORI] [varchar](200) NULL,
            [MES_AS] [varchar](20) NULL,
            [CCOSTO] [varchar](50) NULL,
            [CODSCC] [varchar](50) NULL,
            [CODPOS] [varchar](50) NULL,
            [DEBE] [decimal](18, 2) NULL,
            [HABER] [decimal](18, 2) NULL,
            [CODSNT] [varchar](50) NULL,
            [IDCOMPRO] [varchar](100) NULL,
            [CODSUB] [varchar](50) NULL,
            [IDREFE] [varchar](100) NULL,
            [NOMREF] [varchar](200) NULL,
            [RUCREF] [varchar](20) NULL,
            [MONEDA] [varchar](10) NULL,
            [TIPCAM] [decimal](18, 4) NULL,
            [FECHAO] [varchar](20) NULL,
            [FECHA_CREA] [datetime] NULL,
            [USUARIO_CREA] [varchar](50) NULL,
            CONSTRAINT [PK_CONCILIACION_NAVA] PRIMARY KEY CLUSTERED ([ID] ASC)
        )
    END";

    DB::connection('sqlsrv')->statement($sql);
    echo "Tabla WEB.CONCILIACION_NAVA creada o ya existente con éxito.\n";

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
