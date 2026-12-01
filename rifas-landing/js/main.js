// ============================================================
// LANDING — lógica principal (planes, demo, login)
// ============================================================
(function () {
  const CFG = window.LANDING_CONFIG;

  // ---------- Planes desde la API ----------
  const plansGrid = document.getElementById('plansGrid');

  const FEATURE_LABELS = {
    raffles_active: 'Rifas activas',
    users: 'Usuarios',
    tickets_per_raffle: 'Boletas por rifa',
    payment_gateways: 'Pasarelas de pago',
  };

  const FEATURE_BOOLS = {
    custom_brand: 'Marca personalizada',
    custom_domain: 'Dominio propio',
    reports_basic: 'Reportes basicos',
    store_enabled: 'Tienda web incluida',
  };

  function limitText(v) {
    const n = Number(v);
    if (n < 0) return 'Ilimitado';
    return String(n);
  }

  function renderPlans(plans) {
    if (!plans.length) {
      plansGrid.innerHTML = '<div class="plans-loading">No hay planes disponibles.</div>';
      return;
    }

    const popularCode = plans.some((p) => p.code === 'NORMAL') ? 'NORMAL' : plans[0].code;

    plansGrid.innerHTML = plans
      .map((p) => {
        const limits = p.limits || {};
        const features = p.features || {};
        const isPopular = p.code === popularCode;

        const limitItems = Object.keys(FEATURE_LABELS)
          .filter((k) => k in limits)
          .map((k) => `<li>${FEATURE_LABELS[k]}: <b>${limitText(limits[k])}</b></li>`)
          .join('');

        const featureItems = Object.keys(FEATURE_BOOLS)
          .filter((k) => features[k] === true)
          .map((k) => `<li>${FEATURE_BOOLS[k]}</li>`)
          .join('');

        return `
          <div class="plan ${isPopular ? 'popular' : ''}">
            ${isPopular ? '<span class="tag">Mas popular</span>' : ''}
            <h3>${escapeHtml(p.name)}</h3>
            <div class="plan-desc">${escapeHtml(p.description || '')}</div>
            <div class="price">
              <div class="amount">$${formatCOP(p.price_monthly)} <small>/mes</small></div>
              <div class="cycle">o $${formatCOP(p.price_yearly)} / ano</div>
            </div>
            <ul>${limitItems}${featureItems}</ul>
            <a class="btn ${isPopular ? 'btn-primary' : 'btn-outline'} btn-block" href="checkout.php?plan=${encodeURIComponent(p.code)}">Elegir plan</a>
          </div>`;
      })
      .join('');
  }

  function formatCOP(n) {
    return Number(n).toLocaleString('es-CO', { maximumFractionDigits: 0 });
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  if (plansGrid) {
    fetch(`${CFG.API_URL}/planes`)
      .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
      .then((json) => renderPlans(json.data || []))
      .catch(() => {
        plansGrid.innerHTML =
          '<div class="plans-loading">No se pudieron cargar los planes. Recarga la pagina.</div>';
      });
  }

  // ---------- Demo ----------
  const demo = CFG.DEMO;
  const demoEmail = document.getElementById('demoEmail');
  const demoPass = document.getElementById('demoPass');
  if (demoEmail) demoEmail.textContent = demo.email;
  if (demoPass) demoPass.textContent = demo.password;

  function openDemo(e) {
    if (e) e.preventDefault();
    const url = `${CFG.APP_URL}/auth/login?demo=1&email=${encodeURIComponent(demo.email)}`;
    window.open(url, '_blank');
  }

  const btnDemo = document.getElementById('btnDemo');
  if (btnDemo) btnDemo.addEventListener('click', openDemo);

  // ---------- Login ----------
  const btnLogin = document.getElementById('btnLogin');
  if (btnLogin) {
    btnLogin.addEventListener('click', function (e) {
      e.preventDefault();
      window.location.href = `${CFG.APP_URL}/auth/login`;
    });
  }
})();
