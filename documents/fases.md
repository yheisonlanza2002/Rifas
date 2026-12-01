# Plan de trabajo — 3 fases

> Creado: 2026-11-19. Reemplaza los planes anteriores (ya ejecutados).
> Regla de commits: **solo se hace commit cuando el usuario lo indique.**

---

## Contexto (estado actual)

- Multi-empresa por `company_id` ya implementado en 15 tablas.
- Rol `SUPER_ADMIN` existe en BD (scope `GLOBAL`, 45 permisos).
- La landing irá **fuera del proyecto** (carpeta aparte, dominio aparte).

---

## Fase 1 — Super Admin + multi-tenant + planes (EN EL PROYECTO)

### 1.1 Helpers de rol — HECHO
- [x] `isSuperAdmin()` → `in_array('SUPER_ADMIN', session('roles'))`
- [x] `companyId()` → `session('company_id')`, o parámetro `_c` **solo si** es super admin (vista global sin impersonar)
- [x] Filtro `superadmin` (exige rol GLOBAL) registrado en `Config/Filters.php`

### 1.2 Módulo `/super-admin` — HECHO
- [x] **Dashboard global**: totales de empresas, usuarios, ventas, rifas, tickets abiertos
- [x] **Empresas**: lista + crear/editar/suspender/activar + detalle (ajustes, usuarios, suscripción)
- [x] **Usuarios globales**: ver/editar usuarios de cualquier empresa, reset contraseña, cambiar rol
- [x] **Soporte global**: todos los tickets de todas las empresas
- [x] **Suscripciones**: aprobar pagos manuales, asignar plan, historial
- [x] **Vistas globales** rifas/ventas con selector de empresa (`?c=ID`)
- [x] Sidebar: sección "Super Admin" visible solo con ese rol
- [x] Rutas agrupadas bajo `super-admin` con filtro `superadmin`

### 1.3 Tablas de planes — HECHO
- [x] Migración `plans` + `subscriptions`
- [x] Seeder con 3 planes:

| Límite | Básico | Normal | Premium |
|---|---|---|---|
| Rifas activas | 1 | 5 | Ilimitadas |
| Usuarios | 2 | 5 | Ilimitados |
| Boletas por rifa | 1.000 | 5.000 | Ilimitadas |
| Pasarelas de pago | 1 | 3 | Ilimitadas |
| Tienda pública | Sí | Sí | Sí |
| Marca propia | No | Sí | Sí + dominio custom |
| Soporte | Email | Prioritario | Dedicado |

- [x] Modelo `PlanModel` + `SubscriptionModel`
- [x] Límites aplicados en `Raffles::store`, `Users::store` y `PaymentGateways::store`
- [x] Helper `currentPlan()` / `planLimit()` / `planLimitExceeded()` / `planFeature()`
- [x] Feature `store_enabled` → bloquea `/mi-tienda` si el plan no la incluye

### 1.4 Alta de tenants — HECHO
- [x] `UserSeeder` crea **solo** el SUPER_ADMIN (`admin@rifas.com`); los admin de empresa se crean al pagarse la suscripción
- [x] `SuperAdmin::companyStore` crea admin de empresa (flujo manual con plan → ACTIVE de inmediato)
- [x] `subscriptionApprove` → activa empresa **y** usuarios `PENDING` de la empresa (flujo de la landing: admin entra recién al pagar)
- [x] Al crear empresa se genera **subdominio único** (`companies.subdomain`, desde el slug, con desempate numérico)
- [x] Backfill de subdominios para empresas existentes

### 1.5 Subdominio + Mi Suscripción (tenant) — HECHO
- [x] Migración `companies.subdomain` (VARCHAR 180, UNIQUE, nullable)
- [x] Página **`/mi-suscripcion`** (`MySubscription::index`): plan actual, fechas, monto, uso vs límites (rifas, usuarios, boletas, pasarelas), funciones incluidas, botón "Solicitar cambio de plan"
- [x] Visualización del subdominio (`subdominio.dominio_base`, base desde env `platform.base_domain`, default `rifasplatform.local`) con botón copiar
- [x] Subdominio visible en panel super admin: dashboard, lista y detalle de empresas
- [x] Enlace "Mi Suscripción" en sidebar (ES/EN: `Sidebar.mi_suscripcion`)

### 1.6 Verificación Fase 1 — HECHO
- [x] Login como admin normal **no** ve el menú super admin ni accede a `/super-admin` (redirect)
- [x] Login `admin@rifas.com` (SUPER_ADMIN) ve y usa todo el módulo (9 páginas 200)
- [x] Crear empresa #2 (con suscripción ACTIVE) y verla en el panel global
- [x] Límite de plan bloquea crear rifa fuera de cupo (mensaje "Tu plan Normal permite máximo 5,000 boletas...")
- [x] `php -l` / lint de todos los archivos tocados; log sin errores nuevos

### 1.7 Parte A (arreglos UI + roles) — HECHO
- [x] Header: typo `avascript:` → `javascript:;`, botón "Ver Tienda" solo ícono, dropdown de idioma limpio (globe + ES/EN)
- [x] SUPER_ADMIN no ve "Ver Tienda" ni "Mi Tienda"; sidebar oculta Gestión/Ventas/Reportes/Tienda Web (solo Inicio, Configuración, Administración, Super Admin)
- [x] `/roles` desbloqueado para super admin: puede editar/eliminar roles `is_system` (`Roles::update/delete` + botón visible en índice); los admin normales siguen bloqueados

---

## Fase 2 — API de altas + Landing (FUERA del proyecto) — COMPLETADA

### 2.1 API en el software — HECHO
- [x] `GET /api/v1/planes` — planes activos (precio, límites, features)
- [x] `POST /api/v1/suscripciones` — alta completa: company **PENDING** + admin **PENDING** + suscripción **AWAITING_PAYMENT** + folio (`subscriptions.folio`, VARCHAR 20 UNIQUE) + subdominio autogenerado; transacción
- [x] `GET /api/v1/suscripciones/estado/{folio}` — estado para la landing
- [x] CORS (`Config/Cors.php`: `http://localhost:8080` + env `platform.cors_origin`), filtro `cors` en rutas `api/v1` + rutas OPTIONS para preflight
- [x] CSRF exento para `api/*` (`Config/Filters.php`)
- [x] Rate limit: Throttler 10 POST/hora/IP (key sanitizada para IPv6)
- [x] Validación estricta `apiSubscription` en `Config/Validation.php` (422 con errores)
- [x] `Auth::attemptLogin` rechaza usuarios `PENDING` ("Tu cuenta está pendiente de aprobación") y guarda `company_slug` en sesión

### 2.2 Landing `C:\xampp\htdocs\rifas-landing\` — HECHO
- [x] `index.html`: hero + features + sección demo (credenciales + botón "Abrir demo" → `/auth/login?demo=1&email=` con pre-relleno) + pricing desde API + cómo funciona + CTA + footer
- [x] `checkout.html` + `js/checkout.js`: plan desde query, datos de pago placeholder en `js/config.js`, formulario empresa/admin/referencia → POST → redirige a gracias
- [x] `gracias.html`: folio + subdominio + monto + botón consultar estado
- [x] `estado.html` + `js/estado.js`: consulta por folio → badge de estado + detalle + botón ingresar si ACTIVE
- [x] `js/config.js`: **único archivo a cambiar** en producción (`API_URL`, `APP_URL`, `DEMO`, `PAGO`)
- [x] Servido dev con `php -S localhost:8080 -t C:\xampp\htdocs\rifas-landing`

### 2.3 Demo (empresa separada) — HECHO
- [x] `DemoSeeder`: empresa "Demo" (slug `demo`) + `demo@rifas.com`/`demo123` (ADMIN) + suscripción NORMAL ACTIVE + 2 rifas (ACTIVE/DRAFT)
- [x] `AuthFilter` bloquea rutas `/eliminar` cuando `session.company_slug === 'demo'` (mensaje "En el modo demo no se pueden eliminar registros..."); crear/editar/explorar sí
- [x] Login con `?demo=1` pre-rellena credenciales y muestra aviso

### 2.4 Verificación Fase 2 — HECHO
- [x] Flujo completo: landing → POST API → empresa/admin PENDING → aprobación super admin (activa 1 usuario) → login del tenant → dashboard
- [x] Tenant **sin** aprobar → login bloqueado ("pendiente de aprobación"); **con** aprobación → entra
- [x] `GET estado/{folio}` devuelve `AWAITING_PAYMENT` antes y `ACTIVE` + subdominio después
- [x] CORS: preflight OPTIONS 204 + `Access-Control-Allow-Origin: http://localhost:8080` en GET/POST
- [x] Demo: login OK, delete bloqueado con flash, rifa persiste
- [x] Badges super admin: `PENDING` (empresa/usuario) y `AWAITING_PAYMENT` en amarillo; folio visible en suscripciones
- [x] Lint 20 archivos OK; log sin errores nuevos

### 2.5 Futuro (Fase 4 diferida)
- [ ] Módulo de pasarela de pago para la landing (igual que el de boletas; plantilla: webhook Wompi existente)
- [ ] Routing por subdominio en producción (Hostinger/cPanel: dominio wildcard → entrada de `public/`)

---

## Fase 3 — Instancia de prueba aislada + reset diario

- [ ] Crear BD **`rifas_test`** (esquema separado; jamás se toca `rifas_db`)
- [ ] Copia de instancia `C:\xampp\htdocs\RifasTest\` con su propio `.env`
- [ ] Script `scripts/sync-test.ps1` (robocopy incremental de `app/ public/ writable/`)
- [ ] Snapshot limpio `scripts/rifas_test_clean.sql` (mysqldump tras migrate+seed)
- [ ] `scripts/reset-test-db.php` con **guard de seguridad**: aborta si la BD no termina en `_test`
- [ ] Programación local: Programador de Tareas Windows diario 3am → `php.exe scripts\reset-test-db.php`
- [ ] Documentar comando para Cron Job de cPanel (Hostinger) para cuando se suba al servidor

### Verificación Fase 3
- [ ] Reset manual deja `rifas_test` limpia y sembrada
- [ ] `rifas_db` intacta tras ejecutar el reset (guard probarlo con nombre equivocado → aborta)
- [ ] `RifasTest` corre en paralelo sin chocar con `Rifas`

---

## Orden de ejecución

1. **Fase 1** (super admin + planes + Parte A) — ✅ COMPLETADA
2. **Fase 2** (API + demo + landing) — ✅ COMPLETADA
3. **Fase 3** (instancia de prueba + reset) — pendiente

## Reglas

- **No hacer commits salvo orden expresa del usuario.**
- No limpiar/eliminar datos de `rifas_db` sin pedir permiso.
- No crear usuarios admin adicionales sin pedir permiso.
- Lint (`php -l`) en cada archivo PHP tocado; verificar log sin errores nuevos.
