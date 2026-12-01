// ============================================================
// CONFIGURACIÓN DE LA LANDING — ÚNICO ARCHIVO A CAMBIAR
// al llevar la landing a producción.
// ============================================================
window.LANDING_CONFIG = {
  // URL base de la API del software Rifas (sin barra final)
  API_URL: 'http://localhost/Rifas/public/api/v1',

  // URL del software (login / demo)
  APP_URL: 'http://localhost/Rifas/public',

  // Credenciales de la demo (visibles en la landing)
  DEMO: {
    email: 'demo@rifas.com',
    password: 'demo123',
  },

  // Datos de pago (placeholders — editar aquí)
  PAGO: {
    nequi: {
      titulo: 'Nequi',
      numero: '300 000 0000',
      titular: 'Rifas Platform S.A.S.',
    },
    banco: {
      titulo: 'Transferencia bancaria',
      banco: 'Bancolombia',
      cuenta: '000-000000-00',
      titular: 'Rifas Platform S.A.S.',
      tipo: 'Cuenta corriente',
    },
  },
};
