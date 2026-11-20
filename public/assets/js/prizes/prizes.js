document.addEventListener('DOMContentLoaded', function () {
    const prizeTypeSelect = document.getElementById('prize_type');
    const camposMoney = document.querySelectorAll('.campo-money');
    const quantityInput = document.getElementById('quantity');
    const nameInput = document.getElementById('name');
    const lotterySelect = document.getElementById('lottery_id');
    const raffleSelect = document.getElementById('raffle_id');
    const positionInput = document.getElementById('position');
    const valueInput = document.getElementById('value');
    const currencySelect = document.getElementById('currency');
    const recurrenceSelect = document.getElementById('recurrence_days');
    const drawDateInput = document.getElementById('draw_date');
    const statusSelect = document.getElementById('status');
    const imageInput = document.getElementById('prize_image');
    const hintRecurrencia = document.getElementById('hint-recurrencia');
    const vistaPrevia = document.getElementById('vista-previa');
    const form = document.querySelector('form');
    const previewEstadoBadge = document.getElementById('preview-estado-badge');

    let imagenUrl = vistaPrevia?.dataset.imagenActual || '';

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function formatFecha(isoStr) {
        if (!isoStr) return null;
        try {
            let d;
            if (/^\d{4}-\d{2}-\d{2}$/.test(isoStr)) {
                const p = isoStr.split('-');
                d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
            } else {
                d = new Date(isoStr);
            }
            if (isNaN(d.getTime())) return null;
            const meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            return String(d.getDate()).padStart(2, '0') + ' ' + meses[d.getMonth()] + ' ' + d.getFullYear();
        } catch (e) {
            return null;
        }
    }

    function sumarDias(isoStr, dias) {
        if (!isoStr || !dias) return null;
        try {
            const p = isoStr.split('-');
            const d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
            d.setDate(d.getDate() + dias);
            const meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            return String(d.getDate()).padStart(2, '0') + ' ' + meses[d.getMonth()] + ' ' + d.getFullYear();
        } catch (e) {
            return null;
        }
    }

    function textoSelect(sel) {
        if (!sel || !sel.value) return '';
        const opt = sel.options[sel.selectedIndex];
        return opt ? opt.text.trim() : '';
    }

    function textoRifa() {
        const t = textoSelect(raffleSelect);
        return t.replace(/\s*\([^)]*\)\s*$/, '').trim();
    }

    function codigoRifa() {
        const opt = raffleSelect && raffleSelect.value ? raffleSelect.options[raffleSelect.selectedIndex] : null;
        return opt ? (opt.dataset.code || '') : '';
    }

    function valorFormateado() {
        const val = valueInput?.value?.trim() || '';
        const moneda = currencySelect?.value || 'COP';
        return val ? '$ ' + val + ' ' + moneda : '$ 0 ' + moneda;
    }

    function toggleCamposMoney() {
        const esMONEY = prizeTypeSelect?.value === 'MONEY';
        camposMoney.forEach(function (campo) {
            if (esMONEY) {
                campo.classList.add('visible');
            } else {
                campo.classList.remove('visible');
            }
        });

        if (quantityInput) {
            const col = quantityInput.closest('.col-md-4');
            if (esMONEY) {
                if (col) col.style.display = 'none';
                quantityInput.value = '1';
            } else {
                if (col) col.style.display = '';
            }
        }

        if (hintRecurrencia) {
            hintRecurrencia.style.display = esMONEY ? '' : 'none';
        }
    }

    function actualizarVistaPrevia() {
        if (!vistaPrevia) return;

        const nombre = nameInput?.value?.trim() || '';
        const tipo = prizeTypeSelect?.value === 'MONEY' ? 'Premio en Dinero' : 'Premio Físico';
        const esMONEY = prizeTypeSelect?.value === 'MONEY';
        const posicion = parseInt(positionInput?.value) || 0;
        const cantidad = parseInt(quantityInput?.value) || 0;
        const loteria = textoSelect(lotterySelect) || 'Lotería por definir';
        const rifa = textoRifa() || 'Rifa por definir';
        const codigo = codigoRifa();
        const recurrenciaDias = parseInt(recurrenceSelect?.value) || 0;
        const recurrenciaLabel = recurrenceSelect?.value ? textoSelect(recurrenceSelect) : '';
        const fechaInicio = formatFecha(drawDateInput?.value);
        const proximaEntrega = esMONEY && recurrenciaDias ? sumarDias(drawDateInput?.value, recurrenciaDias) : null;
        const estado = textoSelect(statusSelect) || 'Activo';

        const faltantes = [];
        if (!nombre) faltantes.push('nombre');
        if (!raffleSelect?.value) faltantes.push('rifa');
        if (!lotterySelect?.value) faltantes.push('lotería');
        if (!posicion) faltantes.push('posición');
        if (!valueInput?.value?.trim()) faltantes.push('valor');
        if (!drawDateInput?.value) faltantes.push('fecha de inicio');

        let html = '';

        if (faltantes.length) {
            html += '<div class="preview-alert preview-alert-info"><i class="bx bx-info-circle"></i><div>Completa <strong>' +
                esc(faltantes.join(', ')) + '</strong> para personalizar la vista previa.</div></div>';
        }

        const badgeEstado = previewEstadoBadge;
        if (badgeEstado) {
            badgeEstado.innerHTML = '<i class="bx bx-radio-circle-marked me-1"></i> ' + esc(estado);
            const inactivo = (statusSelect?.value || 'ACTIVE') !== 'ACTIVE';
            badgeEstado.className = 'badge px-2 py-1 border ' + (inactivo
                ? 'bg-secondary-subtle text-secondary border-secondary-subtle'
                : 'bg-success-subtle text-success border-success-subtle');
        }

        const metaExtra = esMONEY
            ? (recurrenciaLabel ? esc(recurrenciaLabel) : 'Recurrencia por definir')
            : (cantidad > 0 ? cantidad + (cantidad === 1 ? ' unidad' : ' unidades') : 'Cantidad por definir');

        html += `
        <div class="prize-ticket">
            <div class="prize-ticket-top">
                <div class="prize-ticket-header">
                    <div class="prize-ticket-brand">
                        <i class="bx bxs-gift"></i> PREMIO OFICIAL
                        <span class="prize-ticket-code">${posicion > 0 ? '#' + posicion : '#—'}</span>
                    </div>
                    <div class="prize-ticket-value">
                        <i class="bx bx-dollar-circle"></i> ${esc(valorFormateado())}
                    </div>
                </div>
                <div class="prize-ticket-title">${esc(nombre || 'Nombre del premio')}</div>
                <div class="prize-ticket-meta">
                    <span><i class="bx bx-trophy"></i> ${posicion > 0 ? 'Posición #' + posicion : 'Posición por definir'}</span>
                    <span>•</span>
                    <span>${metaExtra}</span>
                </div>
            </div>

            <div class="prize-ticket-perforated">
                <span class="prize-notch-left"></span>
                <span class="prize-notch-right"></span>
            </div>

            <div class="prize-ticket-body">
                <div class="prize-ticket-main">
                    <div class="prize-ticket-media">
                        ${imagenUrl
                            ? `<img src="${esc(imagenUrl)}" alt="Premio">`
                            : `<div class="prize-ticket-media-placeholder"><i class="bx bxs-gift"></i></div>`}
                    </div>
                    <div class="prize-ticket-info">
                        <div class="prize-info-row">
                            <span class="prize-info-label"><i class="bx bx-category text-primary"></i> Tipo</span>
                            <span class="prize-info-value">${esc(tipo)}</span>
                        </div>
                        <div class="prize-info-row">
                            <span class="prize-info-label"><i class="bx bx-dice-5 text-info"></i> Lotería</span>
                            <span class="prize-info-value">${esc(loteria)}</span>
                        </div>
                        <div class="prize-info-row">
                            <span class="prize-info-label"><i class="bx bx-refresh text-warning"></i> ${esMONEY ? 'Recurrencia' : 'Cantidad'}</span>
                            <span class="prize-info-value">${metaExtra}</span>
                        </div>
                    </div>
                </div>

                <div class="prize-ticket-lottery-bar">
                    <i class="bx bx-gift fs-4"></i>
                    <div>
                        Juega en la rifa <strong>${esc(rifa)}</strong>
                        ${codigo ? `<span class="prize-ticket-code-inline">${esc(codigo)}</span>` : ''}
                        <div class="small text-muted" style="font-size:0.75rem;">
                            ${esMONEY && recurrenciaDias ? 'Entrega automática cada ' + recurrenciaDias + ' días' : 'Premio asociado a esta rifa'}
                        </div>
                    </div>
                </div>

                <div class="prize-ticket-dates-bar">
                    <div class="prize-ticket-date-item">
                        <span class="prize-ticket-date-label"><i class="bx bx-calendar-event text-primary"></i> Fecha de inicio:</span>
                        <span class="prize-ticket-date-value text-primary">${fechaInicio || 'Por definir'}</span>
                    </div>
                    ${proximaEntrega ? `
                    <div class="prize-ticket-date-item">
                        <span class="prize-ticket-date-label"><i class="bx bx-time text-secondary"></i> Próxima entrega:</span>
                        <span class="prize-ticket-date-value">${proximaEntrega}</span>
                    </div>` : ''}
                </div>
            </div>

            <div class="prize-ticket-footer">
                <div>
                    <span class="prize-ticket-footer-badge">
                        <i class="bx bx-check-circle"></i> ${esc(estado)}
                    </span>
                </div>
                <div>
                    <span class="prize-ticket-footer-badge">
                        <i class="bx bx-money"></i> ${esc(currencySelect?.value || 'COP')}
                    </span>
                </div>
            </div>
        </div>`;

        vistaPrevia.innerHTML = html;
    }

    function validarAntesDeGuardar(e) {
        const faltantes = [];
        if (!raffleSelect?.value) faltantes.push('la rifa');
        if (!lotterySelect?.value) faltantes.push('la lotería');
        if (!nameInput?.value?.trim()) faltantes.push('el nombre del premio');
        if (!(parseInt(positionInput?.value) > 0)) faltantes.push('la posición');
        if (!(parseInt(quantityInput?.value) > 0)) faltantes.push('la cantidad');
        if (!valueInput?.value?.trim()) faltantes.push('el valor');
        if (!drawDateInput?.value) faltantes.push('la fecha de inicio');
        if (prizeTypeSelect?.value === 'MONEY' && !recurrenceSelect?.value) faltantes.push('la recurrencia');

        if (faltantes.length) {
            e.preventDefault();
            if (typeof showToast === 'function') {
                showToast('Completa ' + faltantes.join(', '), 'warning');
            }
            return false;
        }
        return true;
    }

    if (prizeTypeSelect) {
        prizeTypeSelect.addEventListener('change', function () {
            toggleCamposMoney();
            actualizarVistaPrevia();
        });
    }

    [nameInput, positionInput, quantityInput, currencySelect, recurrenceSelect, drawDateInput, statusSelect, lotterySelect, raffleSelect]
        .forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', actualizarVistaPrevia);
            el.addEventListener('change', actualizarVistaPrevia);
        });

    if (valueInput) {
        valueInput.addEventListener('input', actualizarVistaPrevia);
        valueInput.addEventListener('formatted-input', actualizarVistaPrevia);
    }

    if (imageInput) {
        imageInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                if (imagenUrl && imagenUrl.indexOf('blob:') === 0) {
                    URL.revokeObjectURL(imagenUrl);
                }
                imagenUrl = URL.createObjectURL(this.files[0]);
                actualizarVistaPrevia();
            }
        });
    }

    if (form) {
        form.addEventListener('submit', validarAntesDeGuardar);
    }

    // ===== Premios Adicionales =====
    const contenedorPremios = document.getElementById('contenedor-premios');
    const templatePremio = document.getElementById('template-premio');
    const btnAgregarPremio = document.getElementById('btn-agregar-premio');
    const sinAdicionales = document.getElementById('sin-adicionales');
    let premioIndex = 0;

    function actualizarVisibilidadVacio() {
        if (!sinAdicionales || !contenedorPremios) return;
        sinAdicionales.style.display = contenedorPremios.children.length > 0 ? 'none' : '';
    }

    function agregarPremio() {
        if (!templatePremio || !contenedorPremios) return;
        const html = templatePremio.innerHTML.split('INDEX').join(premioIndex);
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html;
        const prizeItem = wrapper.firstElementChild;
        prizeItem.querySelector('.prize-num').textContent = 'Premio #' + (premioIndex + 2);
        contenedorPremios.appendChild(prizeItem);

        const typeSelect = prizeItem.querySelector('select[name*="type"]');
        const moneyFields = prizeItem.querySelectorAll('.prize-money-fields');
        if (typeSelect) {
            typeSelect.addEventListener('change', function () {
                moneyFields.forEach(f => f.style.display = this.value === 'MONEY' ? 'block' : 'none');
            });
        }

        const btnEliminar = prizeItem.querySelector('.btn-eliminar-premio');
        if (btnEliminar) {
            btnEliminar.addEventListener('click', function () {
                prizeItem.remove();
                actualizarNumerosPremios();
                actualizarVisibilidadVacio();
            });
        }

        premioIndex++;
        actualizarNumerosPremios();
        actualizarVisibilidadVacio();
    }

    function actualizarNumerosPremios() {
        document.querySelectorAll('.prize-item').forEach(function (item, i) {
            const num = item.querySelector('.prize-num');
            if (num) num.textContent = 'Premio #' + (i + 2);
        });
    }

    if (btnAgregarPremio) {
        btnAgregarPremio.addEventListener('click', agregarPremio);
    }

    toggleCamposMoney();
    actualizarVisibilidadVacio();
    actualizarVistaPrevia();
});
