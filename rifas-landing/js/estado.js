// ============================================================
// ESTADO — consulta de folio
// ============================================================
(function () {
  const CFG = window.LANDING_CONFIG;
  const params = new URLSearchParams(window.location.search);
  const initial = params.get('folio') || '';

  const form = document.getElementById('searchForm');
  const input = document.getElementById('folioInput');
  const errBox = document.getElementById('formError');
  const resultBox = document.getElementById('resultBox');

  const STATE_LABELS = {
    AWAITING_PAYMENT: 'Esperando verificacion de pago',
    ACTIVE: 'Activa — cuenta habilitada',
    CANCELLED: 'Rechazada / cancelada',
    EXPIRED: 'Expirada',
  };

  if (initial) {
    input.value = initial;
    lookup(initial);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const folio = input.value.trim().toUpperCase();
    if (!folio) return;
    lookup(folio);
  });

  function lookup(folio) {
    errBox.classList.remove('show');
    resultBox.style.display = 'none';

    fetch(`${CFG.API_URL}/suscripciones/estado/${encodeURIComponent(folio)}`)
      .then(async (r) => {
        const json = await r.json().catch(() => ({}));
        if (r.status === 404) throw new Error('Folio no encontrado. Verifica que sea correcto.');
        if (!r.ok) throw new Error(json.message || 'Error al consultar.');
        return json.data;
      })
      .then((d) => {
        document.getElementById('rFolio').textContent = d.folio || '—';
        document.getElementById('rEmpresa').textContent = d.empresa || '—';
        document.getElementById('rPlan').textContent = d.plan || '—';
        document.getElementById('rMonto').textContent =
          '$' + Number(d.monto || 0).toLocaleString('es-CO') + ' ' + (d.moneda || '');
        document.getElementById('rSub').textContent = d.subdominio || '—';
        document.getElementById('rCreada').textContent = fmtDate(d.creado);
        document.getElementById('rAprobada').textContent = fmtDate(d.aprobado);

        const badge = document.getElementById('stateBadge');
        badge.textContent = STATE_LABELS[d.estado] || d.estado;
        badge.className = 'state-badge state-' + (d.estado || '');

        const actions = document.getElementById('activeActions');
        if (d.estado === 'ACTIVE' && d.subdominio) {
          actions.style.display = 'block';
          document.getElementById('btnIngresar').href = `${CFG.APP_URL}/auth/login`;
        } else {
          actions.style.display = 'none';
        }

        resultBox.style.display = 'block';
      })
      .catch((err) => {
        errBox.textContent = err.message || 'No se pudo consultar.';
        errBox.classList.add('show');
      });
  }

  function fmtDate(s) {
    if (!s) return '—';
    try {
      return new Date(s.replace(' ', 'T')).toLocaleString('es-CO', {
        dateStyle: 'medium',
        timeStyle: 'short',
      });
    } catch (e) {
      return s;
    }
  }
})();
