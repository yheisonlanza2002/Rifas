# Fase 0 — Landing Hub (centro de operaciones multi-producto)

> Creado: 2026-11-23. Plan de trabajo acordado con el usuario.
> Regla de commits: **solo se hace commit cuando el usuario lo indique.**

---

## Visión

La landing deja de ser "landing de Rifas" y se convierte en el **Hub**:

```
              LANDING = HUB (centro de operaciones)
   catálogo · cobro · "mis compras" · super admin · soporte
                          │
       ┌──────────────────┼──────────────────┐
       ▼                  ▼                  ▼
   ┌────────┐        ┌────────┐        ┌────────┐
   │ RIFAS  │        │FARMACIA│        │ CANCHAS│  ← apps separadas
   │ (BD,   │        │(futuro)│        │(futuro)│     login propio
   │ login, │        │        │        │        │     código propio
   │ admin) │        │        │        │        │
   └────────┘        └────────┘        └────────┘
```

### Decisiones confirmadas

| Tema | Decisión |
|---|---|
| Identidad | **Login independiente por sistema** |
| Código | **Apps separadas** por producto (repos distintos) |
| Cobro | **Plan por producto** |
| Soporte | Hub (cuenta/cobro) + soporte interno en cada sistema |
| Super admin | **Uno solo**, en el hub (panel de la landing) |
| Pago suscripciones | **Manual** (Nequi / transferencia + referencia), preparado para pasarela futura |

### Qué vive en cada lado

**HUB (landing):**
- Catálogo de productos (Rifas activo; Farmacia/Canchas "próximamente")
- Checkout + cobro parametrizado por producto
- Pedidos/órdenes de suscripción con estados
- **Panel de administración** (solo el dueño): pedidos, aprobar/rechazar pagos, productos, ajustes bancarios
- "Consultar estado" por folio u orden

**Cada sistema (spoke):**
- Su BD multi-tenant, auth, roles, admin, soporte interno
- API mínima de altas (contrato abajo)
- Su demo (la landing solo enlaza)

---

## Contrato API (spoke ⇄ hub)

Ya implementado en Rifas (se replica en productos futuros):

```
GET  /api/v1/planes                        → planes activos
POST /api/v1/suscripciones                 → alta tenant (PENDING/AWAITING_PAYMENT)
GET  /api/v1/suscripciones/estado/{folio}  → estado de la solicitud
POST /api/v1/suscripciones/activar/{folio} → NUEVO: activa tras pago (X-Platform-Key)
```

### Flujo de cobro manual (mismo patrón que ventas de rifas)

```
Cliente                         LANDING (hub)                      SISTEMA (ej. Rifas)
  │                                  │                                    │
  │ 1. Checkout (datos + plan)       │                                    │
  │─────────────────────────────────►│ Crea ORDEN (AWAITING_PAYMENT)      │
  │                                  │ POST /suscripciones ──────────────►│ Crea empresa+admin+sub (AWAITING)
  │                                  │◄──────────── folio ────────────────│
  │ 2. Ve datos bancarios            │                                    │
  │    y paga (Nequi/transferencia)  │                                    │
  │ 3. Reporta referencia            │                                    │
  │─────────────────────────────────►│ ORDEN → PAYMENT_REPORTED           │
  │                                  │                                    │
  │                                  │ 4. Admin del HUB aprueba pago      │
  │                                  │ POST /activar/{folio} (key) ──────►│ sub→ACTIVE, empresa→ACTIVE,
  │                                  │                                    │ usuario→ACTIVE
  │                                  │ ORDEN → ACTIVE                     │
  │ 5. Consulta estado / ingresa     │                                    │
```

- **Referencia obligatoria** en transferencia (igual que `Sales::store`).
- El HUB es la **única** fuente de verdad del cobro; el super admin interno de Rifas ya no aprueba pagos que llegan por la landing (solo altas manuales desde su panel).

---

## Stack de la landing (Fase 0)

- **PHP plano** (sin framework) en `C:\xampp\htdocs\rifas-landing\`
- **BD propia** `landing_db` (MySQL) — jamás toca `rifas_db`
- Sirve con `php -S localhost:8080 -t C:\xampp\htdocs\rifas-landing` (ya existente)
- CSS/JS existentes reutilizados; páginas `.html` → `.php`

### Estructura

```
rifas-landing/
├── index.php              ← catálogo + secciones (era index.html)
├── checkout.php           ← checkout + datos de pago (era checkout.html)
├── gracias.php            ← confirmación + reportar pago
├── estado.php             ← consultar orden/folio (era estado.html)
├── admin/
│   ├── index.php          ← dashboard (pedidos, ingresos)
│   ├── login.php
│   ├── logout.php
│   ├── pedidos.php        ← listado + filtros
│   ├── pedido.php         ← detalle + aprobar/rechazar
│   ├── productos.php      ← catálogo de sistemas
│   └── ajustes.php        ← datos bancarios
├── inc/
│   ├── config.php         ← sesión, DB PDO, helpers, auth
│   └── functions.php
├── css/style.css          ← existente
├── js/                    ← existente (adaptado)
└── sql/schema.sql         ← esquema + seeds
```

### Tablas `landing_db`

| Tabla | Propósito |
|---|---|
| `admins` | Usuarios del panel de la landing |
| `products` | Sistemas: nombre, slug, `api_url`, `app_url`, `platform_key`, estado (ACTIVE/COMING_SOON), demo |
| `orders` | Pedidos de suscripción: producto, plan, ciclo, monto, datos empresa/admin, pago (método+referencia), estado, folio del sistema |
| `settings` | Datos bancarios (Nequi, cuenta) y ajustes del hub |

### Estados de `orders`

```
AWAITING_PAYMENT → PAYMENT_REPORTED → ACTIVE
        │                │               ▲
        │                └── REJECTED ───┘ (nuevo intento = nueva orden)
        └── CANCELLED (expirada/manual)
```

### Semillas

- **Admin hub:** `admin@plataforma.com` / `plataforma123`
- **Products:** Rifas (ACTIVE, api_url local, demo rifas), Farmacia (COMING_SOON), Canchas (COMING_SOON)
- **Settings:** Nequi y cuenta bancaria placeholder (editables desde el panel)

---

## Cambios en Rifas (solo lo necesario)

1. **`.env`:** `platform.api_key = <clave compartida>`
2. **Nueva ruta API:** `POST /api/v1/suscripciones/activar/{folio}` (filtro `cors`, exento CSRF)
   - Valida header `X-Platform-Key`
   - Misma lógica que `SuperAdmin::subscriptionApprove` (sub→ACTIVE, empresa→ACTIVE, usuarios PENDING→ACTIVE)
3. **No se mueve** el super admin interno de Rifas (sigue para altas manuales)
4. **No se toca** el resto del módulo de suscripciones existente

---

## Fuera de alcance (Fase 0)

- ❌ Pasarela de pago automática (se deja preparado: `payment_method` + referencia; futuro Wompi/Mercado Pago)
- ❌ Login SSO entre sistemas
- ❌ Migrar soporte de Rifas al hub
- ❌ Farmacia/Canchas reales (solo tarjetas "próximamente")
- ❌ Fase 3 `rifas_test` (se hace después, aparte)

---

## Verificación Fase 0

- [ ] Landing sirve en :8080 con catálogo multi-producto
- [ ] Checkout crea orden + folio en Rifas; muestra datos bancarios
- [ ] Reportar pago → orden `PAYMENT_REPORTED`
- [ ] Panel admin: login, ver pedido, **aprobar** → Rifas activa empresa+usuario+sub
- [ ] Rechazar → orden `REJECTED`
- [ ] Consultar estado por orden/folio
- [ ] Rifas: `POST /activar/{folio}` sin key → 401; con key → activa
- [ ] `rifas_db` intacta (solo se lee/escribe vía API con key)
- [ ] Lint PHP en todos los archivos tocados

---

## Orden de ejecución

1. **Fase 0 (este documento)** — landing hub + cobro manual + panel admin
2. **Fase 3 fases.md** — instancia `rifas_test` de prueba (aparte)
3. Fase 1+ — segundo sistema (Farmacia) cuando se defina su dominio
