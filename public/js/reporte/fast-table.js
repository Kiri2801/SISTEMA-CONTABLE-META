/**
 * FastTable Engine - High Performance Client Side Renderer for 20,000+ Records
 */
function FastTable(config) {
    this.wrapperId = config.wrapperId;
    this.tableId = config.tableId;
    this.mode = config.mode || 'operativo';
    this.filterType = config.filterType || null;

    if (this.mode === 'contable') {
        let rawData = config.data || window.conciliacionDataContable || [];
        if (this.filterType) {
            if (this.filterType === 'contable_cuadrados') {
                this.data = rawData.filter(function (row) {
                    let est = row.ESTADO_CONCILIACION || '';
                    return est === 'CUADRADO' || est === 'MULTIASIENTO_CUADRADO' || est === 'APERTURA';
                });
            } else if (this.filterType === 'contable_asiento_de_mas') {
                this.data = rawData.filter(function (row) {
                    return (row.ESTADO_CONCILIACION || '') === 'ASIENTO_DE_MAS';
                });
            } else if (this.filterType === 'contable_sin_operativo') {
                this.data = rawData.filter(function (row) {
                    return (row.ESTADO_CONCILIACION || '') === 'SIN_OPERATIVO';
                });
            } else if (this.filterType === 'contable_op_anulada') {
                this.data = rawData.filter(function (row) {
                    return (row.ESTADO_CONCILIACION || '') === 'OP_ANULADA';
                });
            } else if (this.filterType === 'contable_monto_difiere') {
                this.data = rawData.filter(function (row) {
                    return (row.ESTADO_CONCILIACION || '') === 'MONTO_DIFIERE';
                });
            } else if (this.filterType === 'contable_fecha_cruzada') {
                this.data = rawData.filter(function (row) {
                    return (row.ESTADO_CONCILIACION || '') === 'FECHA_CRUZADA';
                });
            } else {
                this.data = rawData;
            }
        } else {
            this.data = rawData;
        }
    } else {
        // Modo Operativo
        if (this.filterType && window.conciliacionData) {
            if (this.filterType === 'sin_saldo') {
                this.data = window.conciliacionData.filter(function (row) {
                    if (row.TIPO === 'ASIENTO_SIN_OP') return false;
                    let s_i = Math.abs(parseFloat(row.saldo_i || 0));
                    let s_e = Math.abs(parseFloat(row.saldo_e || 0));
                    let i   = Math.abs(parseFloat(row.ingreso || 0));
                    let e   = Math.abs(parseFloat(row.egreso || 0));
                    return s_i < 0.0001 && s_e < 0.0001 && (i > 0.0001 || e > 0.0001 || row.TIPO === 'SINICIAL');
                });
            } else if (this.filterType === 'no_concuerda') {
                this.data = window.conciliacionData.filter(function (row) {
                    if (row.TIPO === 'ASIENTO_SIN_OP' || row.TIPO === 'SINICIAL') return false;
                    let c_i = Math.abs(parseFloat(row.CAN_INGRESO || 0));
                    let c_e = Math.abs(parseFloat(row.CAN_EGRESO || 0));
                    let i   = Math.abs(parseFloat(row.ingreso || 0));
                    let e   = Math.abs(parseFloat(row.egreso || 0));
                    let has_op = (c_i > 0.0001 || c_e > 0.0001);
                    let has_asiento = (i > 0.0001 || e > 0.0001);
                    return has_op && has_asiento && (Math.abs(c_i - i) > 0.0001 || Math.abs(c_e - e) > 0.0001);
                });
            } else if (this.filterType === 'sin_asiento') {
                this.data = window.conciliacionData.filter(function (row) {
                    if (row.TIPO === 'ASIENTO_SIN_OP' || row.TIPO === 'SINICIAL') return false;
                    let c_i = Math.abs(parseFloat(row.CAN_INGRESO || 0));
                    let c_e = Math.abs(parseFloat(row.CAN_EGRESO || 0));
                    let i   = Math.abs(parseFloat(row.ingreso || 0));
                    let e   = Math.abs(parseFloat(row.egreso || 0));
                    let has_op = (c_i > 0.0001 || c_e > 0.0001);
                    let has_asiento = (i > 0.0001 || e > 0.0001);
                    return has_op && !has_asiento;
                });
            } else if (this.filterType === 'asiento_sin_op') {
                this.data = window.conciliacionData.filter(function (row) {
                    return row.TIPO === 'ASIENTO_SIN_OP';
                });
            } else {
                this.data = window.conciliacionData;
            }
        } else {
            this.data = config.data || [];
        }
    }

    this.pageSize = config.pageSize || 100;
    this.currentPage = 1;
    this.filteredData = this.data;
    this.totales = config.totales || null;

    this.init();
}

FastTable.prototype.init = function () {
    let self = this;
    let $wrapper = $('#' + self.wrapperId);

    $wrapper.find('.selector-paginacion-custom').off('change').on('change', function () {
        self.pageSize = parseInt($(this).val());
        self.currentPage = 1;
        self.render();
    });

    $wrapper.find('.buscador-custom').off('keyup search input').on('keyup search input', function () {
        let term = $(this).val().toLowerCase().trim();
        if (term === '') {
            self.filteredData = self.data;
        } else {
            if (self.mode === 'contable') {
                self.filteredData = self.data.filter(function (row) {
                    return (
                        (row.COD_ASIENTO && row.COD_ASIENTO.toLowerCase().indexOf(term) !== -1) ||
                        (row.TXT_CATEGORIA_MONEDA && row.TXT_CATEGORIA_MONEDA.toLowerCase().indexOf(term) !== -1) ||
                        (row.TXT_TIPO_ASIENTO && row.TXT_TIPO_ASIENTO.toLowerCase().indexOf(term) !== -1) ||
                        (row.COD_CUENTA_CONTABLE && row.COD_CUENTA_CONTABLE.toLowerCase().indexOf(term) !== -1) ||
                        (row.TXT_BANCO && row.TXT_BANCO.toLowerCase().indexOf(term) !== -1) ||
                        (row.TXT_GLOSA && row.TXT_GLOSA.toLowerCase().indexOf(term) !== -1) ||
                        (row.COD_OPERACION && row.COD_OPERACION.toLowerCase().indexOf(term) !== -1) ||
                        (row.NRO_REFERENCIA && row.NRO_REFERENCIA.toLowerCase().indexOf(term) !== -1) ||
                        (row.ESTADO_CONCILIACION && row.ESTADO_CONCILIACION.toLowerCase().indexOf(term) !== -1)
                    );
                });
            } else {
                self.filteredData = self.data.filter(function (row) {
                    return (
                        (row.TXT_CATEGORIA_MONEDA && row.TXT_CATEGORIA_MONEDA.toLowerCase().indexOf(term) !== -1) ||
                        (row.COD_CAJA_BANCO && row.COD_CAJA_BANCO.toLowerCase().indexOf(term) !== -1) ||
                        (row.TXT_BANCO && row.TXT_BANCO.toLowerCase().indexOf(term) !== -1) ||
                        (row.TXT_REFERENCIA && row.TXT_REFERENCIA.toLowerCase().indexOf(term) !== -1) ||
                        (row.COD_CONCEPTO_CUENTA && row.COD_CONCEPTO_CUENTA.toLowerCase().indexOf(term) !== -1) ||
                        (row.COD_OPERACION && row.COD_OPERACION.toLowerCase().indexOf(term) !== -1) ||
                        (row.TXT_GLOSA && row.TXT_GLOSA.toLowerCase().indexOf(term) !== -1) ||
                        (row.TIPO && row.TIPO.toLowerCase().indexOf(term) !== -1)
                    );
                });
            }
        }
        self.currentPage = 1;
        self.render();
    });

    self.render();
};

FastTable.prototype.render = function () {
    let self = this;
    let $wrapper = $('#' + self.wrapperId);
    let $tbody = $wrapper.find('tbody');
    let totalRecords = self.filteredData.length;

    let start = 0;
    let end = totalRecords;

    if (self.pageSize > 0) {
        start = (self.currentPage - 1) * self.pageSize;
        end = Math.min(start + self.pageSize, totalRecords);
    }

    let html = '';

    if (self.mode === 'contable') {
        for (let i = start; i < end; i++) {
            let item = self.filteredData[i];
            let est = item.ESTADO_CONCILIACION || 'CUADRADO';
            let ast_debe = parseFloat(item.AST_DEBE || 0);
            let ast_haber = parseFloat(item.AST_HABER || 0);
            let op_debe = parseFloat(item.OP_DEBE || 0);
            let op_haber = parseFloat(item.OP_HABER || 0);

            let rowBg = '';
            let badgeHtml = '';

            if (est === 'APERTURA') {
                rowBg = 'background-color: #fcf8e3; font-weight: bold;';
                badgeHtml = '<span class="label label-warning" style="font-size: 9px;">APERTURA</span>';
            } else if (est === 'ASIENTO_DE_MAS') {
                rowBg = 'background-color: #fdedec;';
                badgeHtml = '<span class="label label-danger" style="font-size: 9px; font-weight: bold;"><i class="mdi mdi-alert"></i> ASIENTO DE MÁS</span>';
            } else if (est === 'SIN_OPERATIVO') {
                rowBg = 'background-color: #ebf5fb;';
                badgeHtml = '<span class="label label-info" style="font-size: 9px;"><i class="mdi mdi-help-circle"></i> SIN OP OSIRIS</span>';
            } else if (est === 'OP_ANULADA') {
                rowBg = 'background-color: #fadbd8;';
                badgeHtml = '<span class="label label-danger" style="font-size: 9px; background-color: #c0392b;"><i class="mdi mdi-close"></i> OP ANULADA</span>';
            } else if (est === 'MONTO_DIFIERE') {
                rowBg = 'background-color: #fef9e7;';
                badgeHtml = '<span class="label label-warning" style="font-size: 9px; background-color: #f39c12;"><i class="mdi mdi-swap-vertical"></i> DIFIERE</span>';
            } else if (est === 'FECHA_CRUZADA') {
                rowBg = 'background-color: #fdf2e9;';
                badgeHtml = '<span class="label label-warning" style="font-size: 9px; background-color: #d35400;"><i class="mdi mdi-calendar"></i> FECHA CRUZADA</span>';
            } else if (est === 'MULTIASIENTO_CUADRADO') {
                badgeHtml = '<span class="label label-primary" style="font-size: 9px;" title="Desglose de varias facturas en 1 operación"><i class="mdi mdi-check-all"></i> DESGLOSE OK</span>';
            } else {
                badgeHtml = '<span class="label label-success" style="font-size: 9px;"><i class="mdi mdi-check"></i> CUADRADO</span>';
            }

            let fecAstStr = item.FEC_ASIENTO ? String(item.FEC_ASIENTO).substring(0, 10) : '';
            let fecOpStr = item.OP_FEC_OPERACION ? String(item.OP_FEC_OPERACION).substring(0, 10) : '';

            let rowAttr = 'class="fila-asiento-clickable" data-cod-asiento="' + (item.COD_ASIENTO || '') + '" data-cod-operacion="' + (item.COD_OPERACION || '') + '" style="cursor: pointer; ' + rowBg + '"';

            html += '<tr ' + rowAttr + '>' +
                '<td class="text-center">' + (i + 1) + '</td>' +
                '<td class="text-center">' + (item.TXT_CATEGORIA_MONEDA || '') + '</td>' +
                '<td class="text-center negrita" style="color: #2c3e50;">' + (item.COD_ASIENTO || '') + '</td>' +
                '<td class="text-center">' + fecAstStr + '</td>' +
                '<td class="text-center">' + (item.TXT_TIPO_ASIENTO || '') + '</td>' +
                '<td class="text-center negrita" style="color: #8e44ad;">' + (item.COD_CUENTA_CONTABLE || '') + '</td>' +
                '<td>' + (item.TXT_BANCO || '') + '</td>' +
                '<td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="' + (item.TXT_GLOSA || '') + '">' + (item.TXT_GLOSA || '') + '</td>' +
                '<td class="text-right">' + self.formatNumber(ast_debe) + '</td>' +
                '<td class="text-right">' + self.formatNumber(ast_haber) + '</td>' +
                '<td class="text-center negrita" style="color: #2980b9;">' + (item.COD_OPERACION || item.NRO_REFERENCIA || '-') + '</td>' +
                '<td class="text-center">' + fecOpStr + '</td>' +
                '<td class="text-right">' + self.formatNumber(op_debe) + '</td>' +
                '<td class="text-right">' + self.formatNumber(op_haber) + '</td>' +
                '<td class="text-center">' + (item.CANT_ASIENTOS_REF || '0') + '</td>' +
                '<td class="text-center">' + badgeHtml + '</td>' +
                '</tr>';
        }

        if (totalRecords === 0) {
            html = '<tr><td colspan="16" class="text-center" style="padding: 20px;">No se encontraron asientos contables.</td></tr>';
        }
    } else {
        // Modo Operativo
        for (let i = start; i < end; i++) {
            let item = self.filteredData[i];
            let saldo_i = parseFloat(item.saldo_i || 0);
            let saldo_e = parseFloat(item.saldo_e || 0);
            let c_i = Math.abs(parseFloat(item.CAN_INGRESO || 0));
            let c_e = Math.abs(parseFloat(item.CAN_EGRESO || 0));
            let i_ast = Math.abs(parseFloat(item.ingreso || 0));
            let e_ast = Math.abs(parseFloat(item.egreso || 0));

            let cls_i = Math.abs(saldo_i) > 0.0001 ? 'negrita text-danger' : '';
            let cls_e = Math.abs(saldo_e) > 0.0001 ? 'negrita text-danger' : '';

            let isApertura = (item.COD_OPERACION === 'SINICIAL' || item.TIPO === 'SINICIAL');
            let isSinOp = (item.TIPO === 'ASIENTO_SIN_OP');
            let hasOp = (c_i > 0.0001 || c_e > 0.0001);
            let hasAst = (i_ast > 0.0001 || e_ast > 0.0001);

            let rowBg = '';
            if (isApertura) {
                rowBg = 'background-color: #fcf8e3; font-weight: bold;';
            } else if (isSinOp) {
                rowBg = 'background-color: #fef9e7;';
            } else if (hasOp && !hasAst) {
                rowBg = 'background-color: #fdf2e9;';
            }

            let rowAttr = isApertura 
                ? 'style="' + rowBg + '"' 
                : 'class="fila-operacion-clickable" data-cod-operacion="' + (item.COD_OPERACION || '') + '" style="cursor: pointer; ' + rowBg + '"';

            let badgeHtml = '';
            if (isApertura) {
                badgeHtml = '<span class="label label-warning" style="font-size: 10px; margin-right: 3px;">APERTURA</span>';
            } else if (isSinOp) {
                badgeHtml = '<span class="label label-info" style="font-size: 9px; margin-right: 3px;">SIN OP OSIRIS</span>';
            } else if (hasOp && !hasAst) {
                badgeHtml = '<span class="label label-danger" style="font-size: 9px; margin-right: 3px;">SIN ASIENTO</span>';
            } else if (Math.abs(saldo_i) > 0.0001 || Math.abs(saldo_e) > 0.0001) {
                badgeHtml = '<span class="label label-warning" style="font-size: 9px; margin-right: 3px;">NO CONCUERDA</span>';
            } else {
                badgeHtml = '<span class="label label-success" style="font-size: 9px; margin-right: 3px;">CUADRADO</span>';
            }

            let codOpHtml = badgeHtml + ' ' + (item.COD_OPERACION || '');

            html += '<tr ' + rowAttr + '>' +
                '<td class="text-center">' + (i + 1) + '</td>' +
                '<td class="text-center">' + (item.TXT_CATEGORIA_MONEDA || '') + '</td>' +
                '<td class="text-center">' + (item.COD_CAJA_BANCO || '') + '</td>' +
                '<td>' + (item.TXT_BANCO || '') + '</td>' +
                '<td class="text-center">' + (item.TXT_REFERENCIA || '') + '</td>' +
                '<td>' + (item.TXT_GLOSA || item.COD_CONCEPTO_CUENTA || '') + '</td>' +
                '<td class="text-center">' + codOpHtml + '</td>' +
                '<td class="text-right">' + self.formatNumber(item.CAN_INGRESO) + '</td>' +
                '<td class="text-right">' + self.formatNumber(item.CAN_EGRESO) + '</td>' +
                '<td class="text-right">' + self.formatNumber(item.ingreso) + '</td>' +
                '<td class="text-right">' + self.formatNumber(item.egreso) + '</td>' +
                '<td class="text-right ' + cls_i + '">' + self.formatNumber(saldo_i) + '</td>' +
                '<td class="text-right ' + cls_e + '">' + self.formatNumber(saldo_e) + '</td>' +
                '</tr>';
        }

        if (totalRecords === 0) {
            html = '<tr><td colspan="13" class="text-center">No se encontraron registros.</td></tr>';
        }
    }

    $tbody.html(html);

    let infoStr = '';
    if (totalRecords > 0) {
        let displayStart = self.pageSize > 0 ? (start + 1) : 1;
        let displayEnd = self.pageSize > 0 ? end : totalRecords;
        infoStr = 'Mostrando ' + displayStart + ' a ' + displayEnd + ' de ' + totalRecords.toLocaleString() + ' registros';
    } else {
        infoStr = 'Mostrando 0 de 0 registros';
    }
    $wrapper.find('.info-paginacion-custom').text(infoStr);

    self.renderPagination(totalRecords);
    self.renderFooter();
};

FastTable.prototype.renderFooter = function () {
    let self = this;
    let $wrapper = $('#' + self.wrapperId);
    let $tfoot = $wrapper.find('tfoot');
    if ($tfoot.length === 0) return;

    if (self.mode === 'contable') {
        let tot_ast_debe = 0, tot_ast_haber = 0;
        let tot_op_debe = 0, tot_op_haber = 0;

        for (let i = 0; i < self.filteredData.length; i++) {
            let item = self.filteredData[i];
            tot_ast_debe  += parseFloat(item.AST_DEBE || 0);
            tot_ast_haber += parseFloat(item.AST_HABER || 0);
            tot_op_debe   += parseFloat(item.OP_DEBE || 0);
            tot_op_haber  += parseFloat(item.OP_HABER || 0);
        }

        let tot_neto_ast = tot_ast_debe - tot_ast_haber;
        let tot_neto_op  = tot_op_debe - tot_op_haber;
        let tot_dif      = tot_neto_ast - tot_neto_op;

        let fHtml = '<tr class="negrita" style="background-color: #f5f5f5;">' +
            '<td colspan="8" class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">TOTALES:</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_ast_debe) + '</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_ast_haber) + '</td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">-</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_op_debe) + '</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_op_haber) + '</td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">-</td>' +
            '</tr>' +
            '<tr style="background-color: #ebf5fb; font-size: 11px;">' +
            '<td colspan="8" class="text-right" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10; font-weight: bold;">RESTAS Y DIFERENCIA NETOS:</td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10; font-weight: bold;">Neto Asiento: ' + self.formatNumber(tot_neto_ast) + '</td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10;"></td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10; font-weight: bold;">Neto Operativo: ' + self.formatNumber(tot_neto_op) + '</td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10; font-weight: bold; color: ' + (Math.abs(tot_dif) < 0.0001 ? '#27ae60' : '#c0392b') + ';">Dif: ' + self.formatNumber(tot_dif) + '</td>' +
            '</tr>';

        $tfoot.html(fHtml);
    } else {
        // Modo Operativo
        let tot_can_ingreso = 0, tot_can_egreso = 0;
        let tot_ingreso = 0, tot_egreso = 0;
        let tot_saldo_i = 0, tot_saldo_e = 0;

        for (let i = 0; i < self.filteredData.length; i++) {
            let item = self.filteredData[i];
            tot_can_ingreso += parseFloat(item.CAN_INGRESO || 0);
            tot_can_egreso  += parseFloat(item.CAN_EGRESO || 0);
            tot_ingreso     += parseFloat(item.ingreso || 0);
            tot_egreso      += parseFloat(item.egreso || 0);
            tot_saldo_i     += parseFloat(item.saldo_i || 0);
            tot_saldo_e     += parseFloat(item.saldo_e || 0);
        }

        let tot_resta_op = tot_can_ingreso - tot_can_egreso;
        let tot_resta_asiento = tot_ingreso - tot_egreso;
        let tot_dif_netos = tot_resta_op - tot_resta_asiento;

        let fHtml = '<tr class="negrita" style="background-color: #f5f5f5;">' +
            '<td colspan="7" class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">TOTALES:</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_can_ingreso) + '</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_can_egreso) + '</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_ingreso) + '</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_egreso) + '</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_saldo_i) + '</td>' +
            '<td class="text-right" style="position: sticky; bottom: 30px; background: #f5f5f5; z-index: 5;">' + self.formatNumber(tot_saldo_e) + '</td>' +
            '</tr>' +
            '<tr style="background-color: #ebf5fb; font-size: 11px;">' +
            '<td colspan="7" class="text-right" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10; font-weight: bold;">RESTAS Y DIFERENCIA NETOS:</td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10; font-weight: bold;">Neto Op: ' + self.formatNumber(tot_resta_op) + '</td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10; font-weight: bold;">Neto Asiento: ' + self.formatNumber(tot_resta_asiento) + '</td>' +
            '<td colspan="2" class="text-center" style="position: sticky; bottom: 0; background: #ebf5fb; z-index: 10; font-weight: bold; color: ' + (Math.abs(tot_dif_netos) < 0.0001 ? '#27ae60' : '#c0392b') + ';">Dif: ' + self.formatNumber(tot_dif_netos) + '</td>' +
            '</tr>';

        $tfoot.html(fHtml);
    }
};

FastTable.prototype.renderPagination = function (totalRecords) {
    let self = this;
    let $wrapper = $('#' + self.wrapperId);
    let $ul = $wrapper.find('.pagination-custom');
    $ul.empty();

    if (self.pageSize <= 0 || totalRecords <= self.pageSize) {
        return;
    }

    let totalPages = Math.ceil(totalRecords / self.pageSize);

    let $prev = $('<li class="' + (self.currentPage === 1 ? 'disabled' : '') + '"><a href="#">&laquo;</a></li>');
    $prev.find('a').on('click', function (e) {
        e.preventDefault();
        if (self.currentPage > 1) {
            self.currentPage--;
            self.render();
        }
    });
    $ul.append($prev);

    let startPage = Math.max(1, self.currentPage - 2);
    let endPage = Math.min(totalPages, self.currentPage + 2);

    for (let p = startPage; p <= endPage; p++) {
        let $li = $('<li class="' + (p === self.currentPage ? 'active' : '') + '"><a href="#">' + p + '</a></li>');
        (function (pageNum) {
            $li.find('a').on('click', function (e) {
                e.preventDefault();
                self.currentPage = pageNum;
                self.render();
            });
        })(p);
        $ul.append($li);
    }

    let $next = $('<li class="' + (self.currentPage === totalPages ? 'disabled' : '') + '"><a href="#">&raquo;</a></li>');
    $next.find('a').on('click', function (e) {
        e.preventDefault();
        if (self.currentPage < totalPages) {
            self.currentPage++;
            self.render();
        }
    });
    $ul.append($next);
};

FastTable.prototype.formatNumber = function (num) {
    let val = parseFloat(num || 0);
    return val.toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
};
