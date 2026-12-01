// ============================================================
// CHECKOUT — envio de alta a la API
// ============================================================
(function () {
  const CFG = window.LANDING_CONFIG;
  const params = new URLSearchParams(window.location.search);
  const planCode = (params.get('plan') || 'NORMAL').toUpperCase();
  const cycle = (params.get('cycle') || 'MONTHLY').toUpperCase();

  const planNameEl = document.getElementById('planName');
  const planPriceEl = document.getElementById('planPrice');
  const planCycleEl = document.getElementById('planCycle');
  const planInput = document.getElementById('plan');
  const cycleInput = document.getElementById('billing_cycle');

  planInput.value = planCode;
  cycleInput.value = cycle === 'YEARLY' ? 'YEARLY' : 'MONTHLY';

  // Datos de pago desde config
  const pago = CFG.PAGO;
  document.getElementById('payNequiTitle').textContent = pago.nequi.titulo;
  document.getElementById('payNequiNum').textContent = pago.nequi.numero;
  document.getElementById('payNequiHolder').textContent = pago.nequi.titulo;
  document.getElementById('payBankTitle').textContent = pago.banco.titulo;
  document.getElementById('payBankDetails').innerHTML =
    `${escapeHtml(pago.banco.banco)}<br>Cuenta: <strong>${escapeHtml(pago.banco.cuenta)}</strong><br>` +
    `Tipo: ${escapeHtml(pago.banco.tipo)}<br>Titular: <strong>${escapeHtml(pago.banco.titular)}</strong>`;

  // Cargar plan
  fetch(`${CFG.API_URL}/planes`)
    .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
    .then((json) => {
      const plans = json.data || [];
      const plan = plans.find((p) => p.code === planCode) || plans[0];
      if (!plan) {
        planNameEl.textContent = 'Plan no encontrado';
        return;
      }
      planInput.value = plan.code;
      planNameEl.textContent = plan.name;
      const yearly = cycleInput.value === 'YEARLY';
      planPriceEl.textContent = `$${fmt(yearly ? plan.price_yearly : plan.price_monthly)} COP`;
      planCycleEl.textContent = yearly ? 'Facturacion anual' : 'Facturacion mensual';
    })
    .catch(() => {
      planNameEl.textContent = planCode;
      planPriceEl.textContent = '—';
    });

  // Submit
  const form = document.getElementById('checkoutForm');
  const errBox = document.getElementById('formError');
  const okBox = document.getElementById('formSuccess');
  const btn = document.getElementById('btnSubmit');

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    errBox.classList.remove('show');
    okBox.classList.remove('show');

    const data = {
      plan: planInput.value,
      billing_cycle: cycleInput.value,
      company_name: val('company_name'),
      document_type: val('document_type'),
      document_number: val('document_number'),
      phone: val('phone'),
      admin_name: val('admin_name'),
      admin_last_name: val('admin_last_name'),
      admin_email: val('admin_email'),
      admin_password: val('admin_password'),
      payment_method: val('payment_method'),
      payment_reference: val('payment_reference'),
    };

    // Validacion rapida en cliente
    const missing = [];
    if (!data.company_name) missing.push('nombre de la empresa');
    if (!data.admin_name) missing.push('nombre');
    if (!data.admin_email) missing.push('email');
    if (!data.admin_password || data.admin_password.length < 8) missing.push('contrasena (min. 8)');
    if (missing.length) {
      showError('Completa: ' + missing.join(', ') + '.');
      return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Enviando...';

    fetch(`${CFG.API_URL}/suscripciones`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    })
      .then(async (r) => {
        const json = await r.json().catch(() => ({}));
        if (!r.ok) {
          const errs = json.errors ? Object.values(json.errors).join(' · ') : '';
          throw new Error(json.message || errs || 'Error al procesar la solicitud.');
        }
        return json;
      })
      .then((json) => {
        okBox.textContent = json.message || 'Solicitud recibida.';
        okBox.classList.add('show');
        btn.textContent = 'Enviado';
        setTimeout(() => {
          const q = new URLSearchParams({
            folio: json.folio || '',
            subdominio: json.subdominio || '',
            plan: json.plan || '',
            monto: json.monto || '',
          });
          window.location.href = `gracias.html?${q.toString()}`;
        }, 900);
      })
      .catch((err) => {
        showError(err.message || 'No se pudo enviar. Intenta de nuevo.');
        btn.disabled = false;
        btn.textContent = 'Enviar solicitud';
      });
  });

  function showError(msg) {
    errBox.textContent = msg;
    errBox.classList.add('show');
    errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function val(id) {
    const el = document.getElementById(id);
    return el ? el.value.trim() : '';
  }

  function fmt(n) {
    return Number(n).toLocaleString('es-CO', { maximumFractionDigits: 0 });
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }
})();
