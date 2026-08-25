/**
 * FastTable Engine - High Performance Client Side Renderer for 20,000+ Records
 */
function FastTable(config) {
    this.wrapperId = config.wrapperId;
    this.tableId = config.tableId;
    this.filterType = config.filterType || null;

    if (this.filterType && window.conciliacionData) {
        if (this.filterType === 'sin_saldo') {
            this.data = window.conciliacionData.filter(function (row) {
                let s_i = Math.abs(parseFloat(row.saldo_i || 0));
                let s_e = Math.abs(parseFloat(row.saldo_e || 0));
                return s_i < 0.0001 && s_e < 0.0001;
            });
        } else if (this.filterType === 'no_concuerda') {
            this.data = window.conciliacionData.filter(function (row) {
                let c_i = parseFloat(row.CAN_INGRESO || 0);
                let c_e = parseFloat(row.CAN_EGRESO || 0);
                let i   = parseFloat(row.ingreso || 0);
                let e   = parseFloat(row.egreso || 0);
                return Math.abs(c_i - i) > 0.0001 || Math.abs(c_e - e) > 0.0001;
            });
        } else if (this.filterType === 'con_saldo') {
            this.data = window.conciliacionData.filter(function (row) {
                let s_i = Math.abs(parseFloat(row.saldo_i || 0));
                let s_e = Math.abs(parseFloat(row.saldo_e || 0));
                return s_i > 0.0001 || s_e > 0.0001;
            });
        } else {
            this.data = window.conciliacionData;
        }
    } else {
        this.data = config.data || [];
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
            self.filteredData = self.data.filter(function (row) {
                return (
                    (row.TXT_CATEGORIA_MONEDA && row.TXT_CATEGORIA_MONEDA.toLowerCase().indexOf(term) !== -1) ||
                    (row.COD_CAJA_BANCO && row.COD_CAJA_BANCO.toLowerCase().indexOf(term) !== -1) ||
                    (row.TXT_BANCO && row.TXT_BANCO.toLowerCase().indexOf(term) !== -1) ||
                    (row.TXT_REFERENCIA && row.TXT_REFERENCIA.toLowerCase().indexOf(term) !== -1) ||
                    (row.COD_CONCEPTO_CUENTA && row.COD_CONCEPTO_CUENTA.toLowerCase().indexOf(term) !== -1) ||
                    (row.COD_OPERACION && row.COD_OPERACION.toLowerCase().indexOf(term) !== -1)
                );
            });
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
    for (let i = start; i < end; i++) {
        let item = self.filteredData[i];
        let saldo_i = parseFloat(item.saldo_i || 0);
        let saldo_e = parseFloat(item.saldo_e || 0);

        let cls_i = Math.abs(saldo_i) > 0.0001 ? 'negrita text-danger' : '';
        let cls_e = Math.abs(saldo_e) > 0.0001 ? 'negrita text-danger' : '';

        let isApertura = (item.COD_OPERACION === 'SINICIAL');
        let rowAttr = isApertura ? 'style="background-color: #fcf8e3; font-weight: bold;"' : 'class="fila-operacion-clickable" data-cod-operacion="' + (item.COD_OPERACION || '') + '" style="cursor: pointer;"';
        let codOpHtml = isApertura ? '<span class="label label-warning" style="font-size: 11px;">SINICIAL</span>' : (item.COD_OPERACION || '');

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
