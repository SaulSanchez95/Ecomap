
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Usuarios\RedirigirUsuarioController;
use App\Http\Controllers\Usuarios\PerfilController;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Controllers\ReporteCiudadanoController;
use App\Http\Controllers\ReporteEncargadoController;
use App\Http\Controllers\CentroAcopioController;
use App\Http\Controllers\CatalogoCentroAcopioController;
use App\Http\Controllers\CampaniaController;
use App\Http\Controllers\SolicitudAcopioController;
use App\Http\Controllers\SolicitudActualizacionCentroController;
use App\Http\Controllers\RegistroAcopioDiarioController;

// Página principal de EcoMap
Route::view('/', 'ecomap.inicio')->name('inicio');

// Módulo de usuarios - Anabel
Route::get(
    '/mi-espacio',
    RedirigirUsuarioController::class
)->middleware('auth')->name('usuarios.inicio');

Route::get(
    '/perfil',
    [PerfilController::class, 'edit']
)->middleware('auth')->name('perfil');

Route::patch(
    '/perfil',
    [PerfilController::class, 'update']
)->middleware('auth')->name('perfil.actualizar');

// Portal del ciudadano
Route::middleware([
    'auth',
    EnsureUserRole::class . ':ciudadano'
])->group(function () {

    Route::get(
        '/ciudadano',
        [CatalogoCentroAcopioController::class, 'index']
    )->name('ciudadano');

    Route::get(
        '/centros-publicos/{id}',
        [CatalogoCentroAcopioController::class, 'show']
    )->name('centros.publicos.show');

});

// Panel del encargado
Route::view('/encargado', 'ecomap.encargado')
    ->middleware(['auth', EnsureUserRole::class . ':dueno'])
    ->name('encargado');

// Módulos protegidos de EcoMap
Route::middleware('auth')->group(function () {

    // Centros de acopio
    Route::resource(
        'centros',
        CentroAcopioController::class
    )->only([
        'index',
        'create',
        'store',
        'show',
        'edit',
        'update'
    ]);

    // Campañas
    Route::resource(
        'campanias',
        CampaniaController::class
    );

    // Solicitudes de acopio
    Route::get(
        'solicitudes/create',
        [SolicitudAcopioController::class, 'create']
    )->name('solicitudes.create');

    Route::post(
        'solicitudes',
        [SolicitudAcopioController::class, 'store']
    )->name('solicitudes.store');

    Route::get(
        'solicitudes',
        [SolicitudAcopioController::class, 'index']
    )->name('solicitudes.index');

    Route::get(
        'solicitudes/{id}',
        [SolicitudAcopioController::class, 'show']
    )->name('solicitudes.show');

    // Solicitudes de actualización de centros
    Route::get(
        'actualizaciones',
        [SolicitudActualizacionCentroController::class, 'index']
    )->name('actualizaciones.index');

    Route::get(
        'actualizaciones/{id}',
        [SolicitudActualizacionCentroController::class, 'show']
    )->name('actualizaciones.show');

    // Registros diarios de acopio
    Route::resource(
        'registros',
        RegistroAcopioDiarioController::class
    )->only([
        'index',
        'create',
        'store',
        'show'
    ]);

    // Proteger todas las operaciones administrativas
    Route::middleware(
        EnsureUserRole::class . ':administrador'
    )->group(function () {

        // Panel de administración de EcoMap
        Route::get(
            '/admin',
            [\App\Http\Controllers\Admin\DashboardController::class, 'index']
        )->name('admin.dashboard');

        // Centros pendientes de validación
        Route::get(
            '/admin/centros-pendientes',
            [\App\Http\Controllers\Admin\CentroValidacionController::class, 'index']
        )->name('admin.centros.pendientes');

        // Aprobar un centro nuevo
        Route::post(
            '/admin/centros/{id}/aprobar',
            [\App\Http\Controllers\Admin\CentroValidacionController::class, 'aprobar']
        )->name('admin.centros.aprobar');

        // Rechazar un centro nuevo
        Route::post(
            '/admin/centros/{id}/rechazar',
            [\App\Http\Controllers\Admin\CentroValidacionController::class, 'rechazar']
        )->name('admin.centros.rechazar');

        // Solicitudes de actualización de centros
        Route::get(
            '/admin/solicitudes-actualizacion',
            [\App\Http\Controllers\Admin\SolicitudesActualizacionAdminController::class, 'index']
        )->name('admin.actualizaciones.index');

        // Aprobar una solicitud de actualización
        Route::post(
            '/admin/solicitudes-actualizacion/{id}/aprobar',
            [\App\Http\Controllers\Admin\SolicitudesActualizacionAdminController::class, 'aprobar']
        )->name('admin.actualizaciones.aprobar');

        // Rechazar una solicitud de actualización
        Route::post(
            '/admin/solicitudes-actualizacion/{id}/rechazar',
            [\App\Http\Controllers\Admin\SolicitudesActualizacionAdminController::class, 'rechazar']
        )->name('admin.actualizaciones.rechazar');

        // Mostrar formulario para crear administradores
        Route::get(
            '/admin/administradores/crear',
            [\App\Http\Controllers\Admin\AdministradorController::class, 'create']
        )->name('admin.administradores.create');

        // Lista de usuarios registrados
        Route::get(
            '/admin/usuarios',
            [\App\Http\Controllers\Admin\ListadosController::class, 'usuarios']
        )->name('admin.usuarios.index');

        // Dar de baja a los usuarios seleccionados
        Route::post(
            '/admin/usuarios/baja',
            [\App\Http\Controllers\Admin\BajaUsuariosController::class, 'store']
        )->name('admin.usuarios.baja');

        // Lista de administradores registrados
        Route::get(
            '/admin/administradores',
            [\App\Http\Controllers\Admin\ListadosController::class, 'administradores']
        )->name('admin.administradores.index');

        // Dar de baja a los administradores seleccionados
        Route::post(
            '/admin/administradores/baja',
            [\App\Http\Controllers\Admin\BajaAdministradoresController::class, 'store']
        )->name('admin.administradores.baja');

        // Lista de todos los centros de acopio
        Route::get(
            '/admin/centros',
            [\App\Http\Controllers\Admin\ListadosController::class, 'centros']
        )->name('admin.centros.index');

        // Dar de baja centros de acopio seleccionados
        Route::post(
            '/admin/centros/baja',
            [\App\Http\Controllers\Admin\BajaCentrosController::class, 'store']
        )->name('admin.centros.baja');

        // Guardar un nuevo administrador
        Route::post(
            '/admin/administradores',
            [\App\Http\Controllers\Admin\AdministradorController::class, 'store']
        )->name('admin.administradores.store');

        // Reportes administrativos: centros
        Route::get(
            '/admin/reportes/centros',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'centros']
        )->name('admin.reportes.centros');

        Route::get(
            '/admin/reportes/centros/pdf',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'centrosPdf']
        )->name('admin.reportes.centros.pdf');

        // Reportes administrativos: materiales recibidos
        Route::get(
            '/admin/reportes/materiales',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'materiales']
        )->name('admin.reportes.materiales');

        Route::get(
            '/admin/reportes/materiales/pdf',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'materialesPdf']
        )->name('admin.reportes.materiales.pdf');

        // Reportes administrativos: solicitudes de acopio
        Route::get(
            '/admin/reportes/solicitudes',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'solicitudes']
        )->name('admin.reportes.solicitudes');

        Route::get(
            '/admin/reportes/solicitudes/pdf',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'solicitudesPdf']
        )->name('admin.reportes.solicitudes.pdf');


        // Reportes administrativos: campañas
        Route::get(
            '/admin/reportes/campanias',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'campanias']
        )->name('admin.reportes.campanias');

        Route::get(
            '/admin/reportes/campanias/pdf',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'campaniasPdf']
        )->name('admin.reportes.campanias.pdf');

                // Reportes administrativos: actividad de centros
        Route::get(
            '/admin/reportes/actividad-centros',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'actividadCentros']
        )->name('admin.reportes.actividad-centros');

        Route::get(
            '/admin/reportes/actividad-centros/pdf',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'actividadCentrosPdf']
        )->name('admin.reportes.actividad-centros.pdf');

        // Reportes administrativos: historial de actualizaciones
        Route::get(
            '/admin/reportes/actualizaciones',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'actualizaciones']
        )->name('admin.reportes.actualizaciones');

        Route::get(
            '/admin/reportes/actualizaciones/pdf',
            [\App\Http\Controllers\Admin\ReporteAdminController::class, 'actualizacionesPdf']
        )->name('admin.reportes.actualizaciones.pdf');
    });
});
// ==========================================================
// REPORTES EXCLUSIVOS DEL CIUDADANO
// ==========================================================

Route::middleware([
    'auth',
    EnsureUserRole::class . ':ciudadano',
])
    ->prefix('ciudadano/reportes')
    ->name('ciudadano.reportes.')
    ->group(function () {

        // Reporte de mis solicitudes.
        Route::get(
            '/solicitudes',
            [ReporteCiudadanoController::class, 'solicitudes']
        )->name('solicitudes');

        Route::get(
            '/solicitudes/pdf',
            [ReporteCiudadanoController::class, 'solicitudesPdf']
        )->name('solicitudes.pdf');


        // Reporte de mis entregas.
        Route::get(
            '/entregas',
            [ReporteCiudadanoController::class, 'entregas']
        )->name('entregas');

        Route::get(
            '/entregas/pdf',
            [ReporteCiudadanoController::class, 'entregasPdf']
        )->name('entregas.pdf');


        // Reporte de mi participación.
        Route::get(
            '/participacion',
            [ReporteCiudadanoController::class, 'participacion']
        )->name('participacion');

        Route::get(
            '/participacion/pdf',
            [ReporteCiudadanoController::class, 'participacionPdf']
        )->name('participacion.pdf');

    });


// ==========================================================
// REPORTES EXCLUSIVOS DEL ENCARGADO
// ==========================================================

Route::middleware([
    'auth',
    EnsureUserRole::class . ':dueno',
])
    ->prefix('encargado/reportes')
    ->name('encargado.reportes.')
    ->group(function () {

        // Reporte de recepción de materiales.
        Route::get(
            '/recepcion',
            [ReporteEncargadoController::class, 'recepcion']
        )->name('recepcion');

        Route::get(
            '/recepcion/pdf',
            [ReporteEncargadoController::class, 'recepcionPdf']
        )->name('recepcion.pdf');


        // Reporte de solicitudes recibidas.
        Route::get(
            '/solicitudes',
            [ReporteEncargadoController::class, 'solicitudes']
        )->name('solicitudes');

        Route::get(
            '/solicitudes/pdf',
            [ReporteEncargadoController::class, 'solicitudesPdf']
        )->name('solicitudes.pdf');


        // Reporte de campañas.
        Route::get(
            '/campanias',
            [ReporteEncargadoController::class, 'campanias']
        )->name('campanias');

        Route::get(
            '/campanias/pdf',
            [ReporteEncargadoController::class, 'campaniasPdf']
        )->name('campanias.pdf');


        // Reporte de rendimiento de los centros.
        Route::get(
            '/rendimiento',
            [ReporteEncargadoController::class, 'rendimiento']
        )->name('rendimiento');

        Route::get(
            '/rendimiento/pdf',
            [ReporteEncargadoController::class, 'rendimientoPdf']
        )->name('rendimiento.pdf');

    });