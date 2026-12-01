<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Redirige la raíz al dashboard (el filtro auth manda a login si no hay sesión)
$routes->get('/', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);

// Autenticación (rutas públicas)
$routes->group('auth', static function ($routes) {
    $routes->get('login', 'Auth::login');
    $routes->post('login', 'Auth::attemptLogin');
    $routes->get('logout', 'Auth::logout');
    $routes->get('verificar-sesion', 'Auth::verificarSesion');
    $routes->get('register', 'Auth::register');
    $routes->get('forgot-password', 'Auth::forgotPassword');
    $routes->get('reset-password', 'Auth::resetPassword');
});

// Webhooks públicos (sin filtro auth)
$routes->post('webhook/wompi', 'Webhook::wompi');
$routes->post('webhooks/wompi', 'Webhook::wompi');

// TIENDA WEB PÚBLICA (clientes)
$routes->group('tienda', static function ($routes) {
    $routes->get('/', 'Store::index');
    $routes->get('rifa/(:segment)', 'Store::show/$1');
    $routes->get('buscar-numero', 'Store::searchNumber');
    $routes->post('checkout', 'Store::checkout');
    $routes->get('pago/(:segment)', 'Store::payment/$1');
    $routes->post('reportar-pago/(:segment)', 'Store::reportarPago/$1');
    $routes->get('confirmacion/(:segment)', 'Store::confirmation/$1');
    $routes->get('consultar', 'Store::consultar');
    $routes->get('documentos/(:segment)', 'Store::documento/$1');
    $routes->get('soporte', 'Support::create');
    $routes->post('soporte', 'Support::store');
    $routes->get('soporte/consultar', 'Support::consultar');
    $routes->post('soporte/responder', 'Support::reply');
    // Tienda por slug de empresa (AL FINAL del grupo): /tienda/demo
    $routes->get('(:segment)', 'Store::index/$1');
});

// Componentes (demos - protegidos)
$routes->group('componentes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('alertas', 'Components::alerts');
    $routes->post('alertas', 'Components::alertsPost');
    $routes->get('alertas/demo/(:segment)', 'Components::alertsDemo/$1');
});

// MÓDULO 1: Usuarios
$routes->group('usuarios', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Users::index');
    $routes->get('crear', 'Users::create');
    $routes->post('/', 'Users::store');
    $routes->get('(:num)/editar', 'Users::edit/$1');
    $routes->post('(:num)', 'Users::update/$1');
    $routes->get('(:num)/eliminar', 'Users::delete/$1');
});

// MÓDULO 2: Participantes
$routes->group('participantes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Participants::index');
    $routes->get('crear', 'Participants::create');
    $routes->post('rapido', 'Participants::rapido');
    $routes->post('/', 'Participants::store');
    $routes->get('(:num)/editar', 'Participants::edit/$1');
    $routes->post('(:num)', 'Participants::update/$1');
    $routes->get('(:num)/eliminar', 'Participants::delete/$1');
});

// MÓDULO 3: Rifas
$routes->group('rifas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Raffles::index');
    $routes->get('crear', 'Raffles::create');
    $routes->post('/', 'Raffles::store');
    $routes->get('(:num)/editar', 'Raffles::edit/$1');
    $routes->post('(:num)', 'Raffles::update/$1');
    $routes->get('(:num)/eliminar', 'Raffles::delete/$1');
});

// MÓDULO 4: Premios
$routes->group('premios', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Prizes::index');
    $routes->get('crear', 'Prizes::create');
    $routes->post('/', 'Prizes::store');
    $routes->get('(:num)/editar', 'Prizes::edit/$1');
    $routes->post('(:num)', 'Prizes::update/$1');
    $routes->get('(:num)/continuar', 'Prizes::continuarCiclo/$1');
    $routes->get('(:num)/parar', 'Prizes::pararPremio/$1');
    $routes->get('(:num)/eliminar', 'Prizes::delete/$1');
});

// MÓDULO: Promociones y Descuentos
$routes->group('promociones', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Promotions::index');
    $routes->get('crear', 'Promotions::create');
    $routes->post('/', 'Promotions::store');
    $routes->get('(:num)/editar', 'Promotions::edit/$1');
    $routes->post('(:num)', 'Promotions::update/$1');
    $routes->get('(:num)/toggle', 'Promotions::toggleStatus/$1');
    $routes->get('(:num)/eliminar', 'Promotions::delete/$1');
});

// MÓDULO 5: Boletas/Tickets
$routes->group('boletas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Tickets::index');
    $routes->get('cargar', 'Tickets::cargar');
    $routes->get('crear', 'Tickets::create');
    $routes->post('/', 'Tickets::store');
    $routes->get('(:num)/editar', 'Tickets::edit/$1');
    $routes->post('(:num)', 'Tickets::update/$1');
    $routes->get('(:num)/eliminar', 'Tickets::delete/$1');
});

// MÓDULO 6: Ventas (POS)
$routes->group('ventas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Sales::create');         // POS directo al entrar
    $routes->get('historial', 'Sales::index');  // Historial de ventas
    $routes->get('crear', 'Sales::create');
    $routes->get('datos-rifa', 'Sales::datosRifa');
    $routes->get('buscar-numero', 'Sales::buscarNumero');
    $routes->get('boletas', 'Sales::boletas');
    $routes->post('/', 'Sales::store');
$routes->get('(:num)/registrar-pago', 'Sales::formRegistrarPago/$1');
$routes->post('(:num)/registrar-pago', 'Sales::registrarPago/$1');
$routes->get('(:num)/detalle', 'Sales::detalle/$1');
$routes->get('(:num)/eliminar', 'Sales::delete/$1');
});

// MÓDULO 7: Pagos (solo lectura - reportes)
$routes->group('pagos', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Payments::index');
});

// MÓDULO: Reportes y Estadísticas
$routes->group('reportes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Reports::index');
});

// MÓDULO: Comisiones y pagos a empleados
$routes->group('comisiones', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Commissions::index');
    $routes->post('configurar', 'Commissions::guardarConfig');
    $routes->post('pagar', 'Commissions::pagar');
});

$routes->group('pasarelas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'PaymentGateways::index');
    $routes->get('crear', 'PaymentGateways::create');
    $routes->post('/', 'PaymentGateways::store');
    $routes->get('(:num)/editar', 'PaymentGateways::edit/$1');
    $routes->post('(:num)', 'PaymentGateways::update/$1');
    $routes->get('(:num)/eliminar', 'PaymentGateways::delete/$1');
});

// MÓDULO 8: Sorteos y Ganadores
$routes->group('sorteos', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Draws::index');
    $routes->get('crear', 'Draws::create');
    $routes->post('/', 'Draws::store');
    $routes->get('(:num)/editar', 'Draws::edit/$1');
    $routes->post('(:num)', 'Draws::update/$1');
    $routes->get('(:num)/eliminar', 'Draws::delete/$1');
    $routes->post('(:num)/ejecutar', 'Draws::execute/$1');
    $routes->get('(:num)/resultados', 'Draws::results/$1');
    $routes->get('(:num)/cancelar', 'Draws::cancel/$1');
});

// MÓDULO 9: Notificaciones y Emails
$routes->group('plantillas-email', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'EmailTemplates::index');
    $routes->get('crear', 'EmailTemplates::create');
    $routes->post('/', 'EmailTemplates::store');
    $routes->get('(:num)/editar', 'EmailTemplates::edit/$1');
    $routes->post('(:num)', 'EmailTemplates::update/$1');
    $routes->get('(:num)/eliminar', 'EmailTemplates::delete/$1');
    $routes->get('(:num)/vista-previa', 'EmailTemplates::preview/$1');
});

$routes->group('notificaciones', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Notifications::index');
    $routes->get('(:num)/marcar', 'Notifications::markAsRead/$1');
    $routes->get('(:num)/eliminar', 'Notifications::delete/$1');
    $routes->get('marcar-todas', 'Notifications::markAllAsRead');
});

// MÓDULO: Loterías
$routes->post('loterias/guardar', 'Lotteries::guardar');

// MÓDULO: Roles y Permisos
$routes->group('roles', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Roles::index');
    $routes->get('crear', 'Roles::create');
    $routes->post('/', 'Roles::store');
    $routes->get('(:num)/editar', 'Roles::edit/$1');
    $routes->post('(:num)', 'Roles::update/$1');
    $routes->get('(:num)/eliminar', 'Roles::delete/$1');
    $routes->get('permisos/(:num)', 'Roles::permisos/$1');
    $routes->post('actualizar-permisos/(:num)', 'Roles::actualizarPermisos/$1');
});

// MI CUENTA: Perfil
$routes->group('perfil', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Profile::index');
    $routes->post('/', 'Profile::update');
    $routes->post('password', 'Profile::password');
});

// CONFIGURACIÓN: Datos de la empresa
$routes->group('configuracion', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Settings::index');
    $routes->post('/', 'Settings::update');
});

// ADMINISTRAR TIENDA PÚBLICA
$routes->group('mi-tienda', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'StoreSettings::index');
    $routes->post('/', 'StoreSettings::update');
});

// MI SUSCRIPCIÓN (tenant): plan, límites, subdominio
$routes->group('mi-suscripcion', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'MySubscription::index');
});

// GANANCIAS
$routes->group('ganancias', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Earnings::index');
});

// SOPORTE (admin)
$routes->group('soporte', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Support::index');
    // Soporte a la plataforma (empresa → nosotros) — ANTES de (:segment)
    $routes->get('plataforma', 'Support::platformCreate');
    $routes->post('plataforma', 'Support::platformStore');
    $routes->get('(:segment)', 'Support::show/$1');
    $routes->post('responder', 'Support::respond');
    $routes->post('estado', 'Support::setStatus');
});

// IDIOMA de la interfaz (es/en)
$routes->get('idioma/(:segment)', 'Language::switch/$1');

// SUPER ADMIN (proveedor del software) — exige rol SUPER_ADMIN
$routes->group('super-admin', ['filter' => 'superadmin'], static function ($routes) {
    $routes->get('/', 'SuperAdmin::index');
    $routes->get('empresas', 'SuperAdmin::companies');
    $routes->get('empresas/crear', 'SuperAdmin::companyCreate');
    $routes->post('empresas', 'SuperAdmin::companyStore');
    $routes->get('empresas/(:num)', 'SuperAdmin::companyShow/$1');
    $routes->get('empresas/(:num)/editar', 'SuperAdmin::companyEdit/$1');
    $routes->post('empresas/(:num)', 'SuperAdmin::companyUpdate/$1');

    $routes->get('usuarios', 'SuperAdmin::users');
    $routes->post('usuarios/(:num)', 'SuperAdmin::userUpdate/$1');

    $routes->get('soporte', 'SuperAdmin::support');

    $routes->get('suscripciones', 'SuperAdmin::subscriptions');
    $routes->post('suscripciones/(:num)/aprobar', 'SuperAdmin::subscriptionApprove/$1');
    $routes->post('suscripciones/(:num)/rechazar', 'SuperAdmin::subscriptionReject/$1');
    $routes->post('suscripciones/asignar', 'SuperAdmin::subscriptionAssign');

    $routes->get('rifas', 'SuperAdmin::raffles');
    $routes->get('ventas', 'SuperAdmin::sales');
});

// API PÚBLICA v1 (landing externa — sin auth, sin CSRF, con CORS)
$routes->group('api/v1', ['filter' => 'cors'], static function ($routes) {
    $routes->get('planes', 'Api\Subscriptions::planes');
    $routes->post('suscripciones', 'Api\Subscriptions::crear');
    $routes->get('suscripciones/estado/(:segment)', 'Api\Subscriptions::estado/$1');
    $routes->post('suscripciones/activar/(:segment)', 'Api\Subscriptions::activar/$1');
    // Preflight CORS del navegador
    $routes->options('planes', static fn () => service('response'));
    $routes->options('suscripciones', static fn () => service('response'));
    $routes->options('suscripciones/estado/(:segment)', static fn () => service('response'));
    $routes->options('suscripciones/activar/(:segment)', static fn () => service('response'));
});
