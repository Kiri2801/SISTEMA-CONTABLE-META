/**
 * FastTable Engine - High Performance Client Side Renderer for 20,000+ Records
 */
function FastTable(config) {
    this.wrapperId = config.wrapperId;
    this.tableId = config.tableId;
    this.data = config.data || [];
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

        html += '<tr class="fila-operacion-clickable" data-cod-operacion="' + (item.COD_OPERACION || '') + '" style="cursor: pointer;">' +
            '<td class="text-center">' + (i + 1) + '</td>' +
            '<td class="text-center">' + (item.TXT_CATEGORIA_MONEDA || '') + '</td>' +
            '<td class="text-center">' + (item.COD_CAJA_BANCO || '') + '</td>' +
            '<td>' + (item.TXT_BANCO || '') + '</td>' +
            '<td class="text-center">' + (item.TXT_REFERENCIA || '') + '</td>' +
            '<td>' + (item.COD_CONCEPTO_CUENTA || '') + '</td>' +
            '<td class="text-center">' + (item.COD_OPERACION || '') + '</td>' +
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
