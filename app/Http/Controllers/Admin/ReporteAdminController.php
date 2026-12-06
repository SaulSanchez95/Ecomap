<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteAdminController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | REPORTE DE CENTROS DE ACOPIO
    |--------------------------------------------------------------------------
    */

    public function centros(Request $request)
    {
        $filtros = $request->validate([
            'estado_validacion' => [
                'nullable',
                'in:pendiente,validado,rechazado'
            ],
            'situacion' => [
                'nullable',
                'in:activo,inactivo,baja'
            ],
        ]);

        $consulta = $this->consultaCentros($filtros);
        $total = (clone $consulta)->count();

        $centros = $consulta
            ->orderBy('c.nombre')
            ->paginate(15)
            ->withQueryString();

        return view(
            'ecomap.admin.reportes.centros',
            compact('centros', 'total', 'filtros')
        );
    }

    public function centrosPdf(Request $request)
    {
        $filtros = $request->validate([
            'estado_validacion' => [
                'nullable',
                'in:pendiente,validado,rechazado'
            ],
            'situacion' => [
                'nullable',
                'in:activo,inactivo,baja'
            ],
        ]);

        $centros = $this->consultaCentros($filtros)
            ->orderBy('c.nombre')
            ->get();

        $pdf = Pdf::loadView(
            'ecomap.admin.reportes.centros-pdf',
            [
                'centros' => $centros,
                'filtros' => $filtros,
                'fechaGeneracion' => now(),
            ]
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'reporte-centros-' . now()->format('Ymd_His') . '.pdf'
        );
    }

    private function consultaCentros(array $filtros)
    {
        $consulta = DB::table('centros_acopio as c')
            ->leftJoin('users as u', 'u.id', '=', 'c.fk_id_usuario')
            ->select([
                'c.id',
                'c.nombre',
                'c.direccion',
                'c.colonia',
                'c.municipio',
                'c.estado',
                'c.telefono',
                'c.correo',
                'c.estado_validacion',
                'c.activo',
                'c.fecha_baja',
                'c.deleted_at',
                'c.created_at',
                'u.name as nombre_encargado',
                'u.email as correo_encargado',
            ]);

        if (!empty($filtros['estado_validacion'])) {
            $consulta->where(
                'c.estado_validacion',
                $filtros['estado_validacion']
            );
        }

        if (($filtros['situacion'] ?? null) === 'activo') {
            $consulta->where('c.activo', true)
                ->whereNull('c.deleted_at')
                ->whereNull('c.fecha_baja');
        }

        if (($filtros['situacion'] ?? null) === 'inactivo') {
            $consulta->where('c.activo', false)
                ->whereNull('c.deleted_at')
                ->whereNull('c.fecha_baja');
        }

        if (($filtros['situacion'] ?? null) === 'baja') {
            $consulta->where(function ($query) {
                $query->whereNotNull('c.deleted_at')
                    ->orWhereNotNull('c.fecha_baja');
            });
        }

        return $consulta;
    }

    /*
    |--------------------------------------------------------------------------
    | REPORTE DE MATERIALES RECIBIDOS
    |--------------------------------------------------------------------------
    */

    public function materiales(Request $request)
    {
        $filtros = $this->validarFiltrosMateriales($request);

        $consulta = $this->consultaMateriales($filtros);

        $totalRegistros = (clone $consulta)->count();

        $resumen = $this->resumenMateriales($filtros);

        $registros = $consulta
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id')
            ->paginate(15)
            ->withQueryString();

        $materiales = DB::table('materiales')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        $centros = DB::table('centros_acopio')
            ->whereNull('deleted_at')
            ->whereNull('fecha_baja')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return view(
            'ecomap.admin.reportes.materiales',
            compact(
                'filtros',
                'totalRegistros',
                'resumen',
                'registros',
                'materiales',
                'centros'
            )
        );
    }

    public function materialesPdf(Request $request)
    {
        $filtros = $this->validarFiltrosMateriales($request);

        $registros = $this->consultaMateriales($filtros)
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id')
            ->get();

        $resumen = $this->resumenMateriales($filtros);

        $pdf = Pdf::loadView(
            'ecomap.admin.reportes.materiales-pdf',
            [
                'registros' => $registros,
                'resumen' => $resumen,
                'filtros' => $filtros,
                'fechaGeneracion' => now(),
            ]
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'reporte-materiales-recibidos-' . now()->format('Ymd_His') . '.pdf'
        );
    }

    private function validarFiltrosMateriales(Request $request): array
    {
        return $request->validate([
            'fecha_inicio' => [
                'nullable',
                'date',
            ],
            'fecha_fin' => [
                'nullable',
                'date',
                'after_or_equal:fecha_inicio',
            ],
            'material_id' => [
                'nullable',
                'integer',
                'exists:materiales,id',
            ],
            'centro_id' => [
                'nullable',
                'integer',
                'exists:centros_acopio,id',
            ],
        ]);
    }

    private function consultaMateriales(array $filtros)
    {
        $consulta = DB::table('registros_acopio_diario as r')
            ->join('materiales as m', 'm.id', '=', 'r.fk_id_material')
            ->join('centros_acopio as c', 'c.id', '=', 'r.fk_id_centro')
            ->leftJoin('users as u', 'u.id', '=', 'r.fk_id_usuario_registra')
            ->select([
                'r.id',
                'r.cantidad_recibida',
                'r.fecha',
                'r.observaciones',
                'r.created_at',
                'm.nombre as material',
                'm.unidad_medida',
                'c.nombre as centro',
                'u.name as usuario_registra',
            ]);

        $this->aplicarFiltrosMateriales($consulta, $filtros);

        return $consulta;
    }

    private function resumenMateriales(array $filtros)
    {
        $consulta = DB::table('registros_acopio_diario as r')
            ->join('materiales as m', 'm.id', '=', 'r.fk_id_material');

        $this->aplicarFiltrosMateriales($consulta, $filtros);

        return $consulta
            ->select([
                'm.id as material_id',
                'm.nombre as material',
                'm.unidad_medida',
            ])
            ->selectRaw('SUM(r.cantidad_recibida) as cantidad_total')
            ->selectRaw('COUNT(r.id) as total_registros')
            ->groupBy(
                'm.id',
                'm.nombre',
                'm.unidad_medida'
            )
            ->orderBy('m.nombre')
            ->get();
    }

    private function aplicarFiltrosMateriales($consulta, array $filtros): void
    {
        if (!empty($filtros['fecha_inicio'])) {
            $consulta->whereDate(
                'r.fecha',
                '>=',
                $filtros['fecha_inicio']
            );
        }

        if (!empty($filtros['fecha_fin'])) {
            $consulta->whereDate(
                'r.fecha',
                '<=',
                $filtros['fecha_fin']
            );
        }

        if (!empty($filtros['material_id'])) {
            $consulta->where(
                'r.fk_id_material',
                $filtros['material_id']
            );
        }

        if (!empty($filtros['centro_id'])) {
            $consulta->where(
                'r.fk_id_centro',
                $filtros['centro_id']
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REPORTE DE SOLICITUDES DE ACOPIO
    |--------------------------------------------------------------------------
    */

    public function solicitudes(Request $request)
    {
        $filtros = $this->validarFiltrosSolicitudes($request);

        $consulta = $this->consultaSolicitudes($filtros);

        $total = (clone $consulta)->count();

        $solicitudes = $consulta
            ->orderByDesc('s.created_at')
            ->orderByDesc('s.id')
            ->paginate(15)
            ->withQueryString();

        $this->cargarMaterialesSolicitudes(
            $solicitudes->getCollection()
        );

        $centros = DB::table('centros_acopio')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return view(
            'ecomap.admin.reportes.solicitudes',
            compact('solicitudes', 'total', 'filtros', 'centros')
        );
    }

    public function solicitudesPdf(Request $request)
    {
        $filtros = $this->validarFiltrosSolicitudes($request);

        $centroSeleccionado = null;

        if (!empty($filtros['centro_id'])) {
            $centroSeleccionado = DB::table('centros_acopio')
                ->where('id', $filtros['centro_id'])
                ->value('nombre');
        }

        $solicitudes = $this->consultaSolicitudes($filtros)
            ->orderByDesc('s.created_at')
            ->orderByDesc('s.id')
            ->get();

        $this->cargarMaterialesSolicitudes($solicitudes);

        $pdf = Pdf::loadView(
            'ecomap.admin.reportes.solicitudes-pdf',
            [
                'solicitudes' => $solicitudes,
                'total' => $solicitudes->count(),
                'filtros' => $filtros,
                'fechaGeneracion' => now(),
                'centroSeleccionado' => $centroSeleccionado,
            ]
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'reporte-solicitudes-acopio-' . now()->format('Ymd_His') . '.pdf'
        );
    }

    private function validarFiltrosSolicitudes(Request $request): array
    {
        return $request->validate([
            'fecha_registro_inicio' => [
                'nullable',
                'date',
            ],
            'fecha_registro_fin' => [
                'nullable',
                'date',
                'after_or_equal:fecha_registro_inicio',
            ],
            'fecha_entrega_inicio' => [
                'nullable',
                'date',
            ],
            'fecha_entrega_fin' => [
                'nullable',
                'date',
                'after_or_equal:fecha_entrega_inicio',
            ],
            'centro_id' => [
                'nullable',
                'integer',
                'exists:centros_acopio,id',
            ],
            'estado' => [
                'nullable',
                'in:notificada',
            ],
        ]);
    }

    private function consultaSolicitudes(array $filtros)
    {
        $consulta = DB::table('solicitudes_acopio as s')
            ->join('centros_acopio as c', 'c.id', '=', 's.fk_id_centro')
            ->leftJoin('users as u', 'u.id', '=', 's.fk_id_usuario')
            ->select([
                's.id',
                's.fk_id_centro',
                's.fk_id_usuario',
                's.fecha_entrega_estimada',
                's.comentarios',
                's.estado',
                's.created_at',
                'c.nombre as centro',
                'u.name as ciudadano',
            ]);

        if (!empty($filtros['fecha_registro_inicio'])) {
            $consulta->whereDate(
                's.created_at',
                '>=',
                $filtros['fecha_registro_inicio']
            );
        }

        if (!empty($filtros['fecha_registro_fin'])) {
            $consulta->whereDate(
                's.created_at',
                '<=',
                $filtros['fecha_registro_fin']
            );
        }

        if (!empty($filtros['fecha_entrega_inicio'])) {
            $consulta->whereDate(
                's.fecha_entrega_estimada',
                '>=',
                $filtros['fecha_entrega_inicio']
            );
        }

        if (!empty($filtros['fecha_entrega_fin'])) {
            $consulta->whereDate(
                's.fecha_entrega_estimada',
                '<=',
                $filtros['fecha_entrega_fin']
            );
        }

        if (!empty($filtros['centro_id'])) {
            $consulta->where(
                's.fk_id_centro',
                $filtros['centro_id']
            );
        }

        if (!empty($filtros['estado'])) {
            $consulta->where(
                's.estado',
                $filtros['estado']
            );
        }

        return $consulta;
    }

    private function cargarMaterialesSolicitudes($solicitudes): void
    {
        $ids = $solicitudes->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $materiales = DB::table('solicitud_acopio_material as sam')
            ->join('materiales as m', 'm.id', '=', 'sam.fk_id_material')
            ->whereIn('sam.fk_id_solicitud', $ids)
            ->select([
                'sam.fk_id_solicitud',
                'm.nombre as material',
                'm.unidad_medida',
                'sam.cantidad_estimada',
            ])
            ->orderBy('m.nombre')
            ->get()
            ->groupBy('fk_id_solicitud');

        foreach ($solicitudes as $solicitud) {
            $solicitud->materiales = $materiales->get(
                $solicitud->id,
                collect()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REPORTE DE CAMPAÑAS
    |--------------------------------------------------------------------------
    */

    public function campanias(Request $request)
    {
        $filtros = $this->validarFiltrosCampanias($request);

        $consulta = $this->consultaCampanias($filtros);

        $total = (clone $consulta)->count();

        $idsCampanias = (clone $consulta)->select('ca.id');

        $totalMaterialesDiferentes = DB::table('campania_material as cm')
            ->whereIn('cm.fk_id_campania', $idsCampanias)
            ->distinct()
            ->count('cm.fk_id_material');

        $campanias = $consulta
            ->orderByDesc('ca.fecha_inicio')
            ->orderByDesc('ca.id')
            ->paginate(15)
            ->withQueryString();

        $this->cargarMaterialesCampanias(
            $campanias->getCollection()
        );

        $centros = DB::table('centros_acopio')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return view(
            'ecomap.admin.reportes.campanias',
            compact(
                'campanias',
                'total',
                'totalMaterialesDiferentes',
                'filtros',
                'centros'
            )
        );
    }

    public function campaniasPdf(Request $request)
    {
        $filtros = $this->validarFiltrosCampanias($request);

        $centroSeleccionado = null;

        if (!empty($filtros['centro_id'])) {
            $centroSeleccionado = DB::table('centros_acopio')
                ->where('id', $filtros['centro_id'])
                ->value('nombre');
        }

        $campanias = $this->consultaCampanias($filtros)
            ->orderByDesc('ca.fecha_inicio')
            ->orderByDesc('ca.id')
            ->get();

        $this->cargarMaterialesCampanias($campanias);

        $totalMaterialesDiferentes = DB::table('campania_material as cm')
            ->whereIn(
                'cm.fk_id_campania',
                $campanias->pluck('id')
            )
            ->distinct()
            ->count('cm.fk_id_material');

        $pdf = Pdf::loadView(
            'ecomap.admin.reportes.campanias-pdf',
            [
                'campanias' => $campanias,
                'total' => $campanias->count(),
                'totalMaterialesDiferentes' => $totalMaterialesDiferentes,
                'filtros' => $filtros,
                'fechaGeneracion' => now(),
                'centroSeleccionado' => $centroSeleccionado,
            ]
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'reporte-campanias-' . now()->format('Ymd_His') . '.pdf'
        );
    }

    private function validarFiltrosCampanias(Request $request): array
    {
        return $request->validate([
            'fecha_inicio_desde' => [
                'nullable',
                'date',
            ],
            'fecha_inicio_hasta' => [
                'nullable',
                'date',
                'after_or_equal:fecha_inicio_desde',
            ],
            'fecha_fin_desde' => [
                'nullable',
                'date',
            ],
            'fecha_fin_hasta' => [
                'nullable',
                'date',
                'after_or_equal:fecha_fin_desde',
            ],
            'centro_id' => [
                'nullable',
                'integer',
                'exists:centros_acopio,id',
            ],
            'estado' => [
                'nullable',
                'in:borrador',
            ],
        ]);
    }

    private function consultaCampanias(array $filtros)
    {
        $consulta = DB::table('campanias as ca')
            ->join(
                'centros_acopio as c',
                'c.id',
                '=',
                'ca.fk_id_centro'
            )
            ->select([
                'ca.id',
                'ca.fk_id_centro',
                'ca.titulo',
                'ca.descripcion',
                'ca.fecha_inicio',
                'ca.fecha_fin',
                'ca.estado',
                'ca.created_at',
                'c.nombre as centro',
            ]);

        if (!empty($filtros['fecha_inicio_desde'])) {
            $consulta->whereDate(
                'ca.fecha_inicio',
                '>=',
                $filtros['fecha_inicio_desde']
            );
        }

        if (!empty($filtros['fecha_inicio_hasta'])) {
            $consulta->whereDate(
                'ca.fecha_inicio',
                '<=',
                $filtros['fecha_inicio_hasta']
            );
        }

        if (!empty($filtros['fecha_fin_desde'])) {
            $consulta->whereDate(
                'ca.fecha_fin',
                '>=',
                $filtros['fecha_fin_desde']
            );
        }

        if (!empty($filtros['fecha_fin_hasta'])) {
            $consulta->whereDate(
                'ca.fecha_fin',
                '<=',
                $filtros['fecha_fin_hasta']
            );
        }

        if (!empty($filtros['centro_id'])) {
            $consulta->where(
                'ca.fk_id_centro',
                $filtros['centro_id']
            );
        }

        if (!empty($filtros['estado'])) {
            $consulta->where(
                'ca.estado',
                $filtros['estado']
            );
        }

        return $consulta;
    }

    private function cargarMaterialesCampanias($campanias): void
    {
        $ids = $campanias->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $materiales = DB::table('campania_material as cm')
            ->join(
                'materiales as m',
                'm.id',
                '=',
                'cm.fk_id_material'
            )
            ->whereIn('cm.fk_id_campania', $ids)
            ->select([
                'cm.fk_id_campania',
                'm.nombre as material',
                'm.unidad_medida',
                'cm.cantidad_solicitada',
            ])
            ->orderBy('m.nombre')
            ->get()
            ->groupBy('fk_id_campania');

        foreach ($campanias as $campania) {
            $campania->materiales = $materiales->get(
                $campania->id,
                collect()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REPORTE DE ACTIVIDAD DE CENTROS
    |--------------------------------------------------------------------------
    */

    public function actividadCentros(Request $request)
    {
        $filtros = $this->validarFiltrosActividadCentros($request);

        $consulta = $this->consultaActividadCentros($filtros);

        $totalRecepciones = (clone $consulta)->count();

        $totalCentrosConActividad = (clone $consulta)
            ->distinct()
            ->count('r.fk_id_centro');

        $totalMaterialesDiferentes = (clone $consulta)
            ->distinct()
            ->count('r.fk_id_material');

        $resumenCentros = $this->resumenActividadPorCentro($filtros);

        $resumenMateriales = $this->resumenActividadPorMaterial($filtros);

        $registros = $consulta
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id')
            ->paginate(15)
            ->withQueryString();

        $centros = DB::table('centros_acopio')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        $materiales = DB::table('materiales')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'unidad_medida']);

        return view(
            'ecomap.admin.reportes.actividad-centros',
            compact(
                'filtros',
                'totalRecepciones',
                'totalCentrosConActividad',
                'totalMaterialesDiferentes',
                'resumenCentros',
                'resumenMateriales',
                'registros',
                'centros',
                'materiales'
            )
        );
    }

    public function actividadCentrosPdf(Request $request)
    {
        $filtros = $this->validarFiltrosActividadCentros($request);

        $registros = $this->consultaActividadCentros($filtros)
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id')
            ->get();

        $totalRecepciones = $registros->count();

        $totalCentrosConActividad = $registros
            ->pluck('fk_id_centro')
            ->unique()
            ->count();

        $totalMaterialesDiferentes = $registros
            ->pluck('fk_id_material')
            ->unique()
            ->count();

        $resumenCentros = $this->resumenActividadPorCentro($filtros);

        $resumenMateriales = $this->resumenActividadPorMaterial($filtros);

        $pdf = Pdf::loadView(
            'ecomap.admin.reportes.actividad-centros-pdf',
            [
                'filtros' => $filtros,
                'registros' => $registros,
                'totalRecepciones' => $totalRecepciones,
                'totalCentrosConActividad' => $totalCentrosConActividad,
                'totalMaterialesDiferentes' => $totalMaterialesDiferentes,
                'resumenCentros' => $resumenCentros,
                'resumenMateriales' => $resumenMateriales,
                'fechaGeneracion' => now(),
            ]
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'reporte-actividad-centros-' . now()->format('Ymd_His') . '.pdf'
        );
    }

    private function validarFiltrosActividadCentros(Request $request): array
    {
        return $request->validate([
            'fecha_inicio' => [
                'nullable',
                'date',
            ],
            'fecha_fin' => [
                'nullable',
                'date',
                'after_or_equal:fecha_inicio',
            ],
            'centro_id' => [
                'nullable',
                'integer',
                'exists:centros_acopio,id',
            ],
            'material_id' => [
                'nullable',
                'integer',
                'exists:materiales,id',
            ],
        ]);
    }

    private function consultaActividadCentros(array $filtros)
    {
        $consulta = DB::table('registros_acopio_diario as r')
            ->join(
                'centros_acopio as c',
                'c.id',
                '=',
                'r.fk_id_centro'
            )
            ->join(
                'materiales as m',
                'm.id',
                '=',
                'r.fk_id_material'
            )
            ->leftJoin(
                'users as u',
                'u.id',
                '=',
                'r.fk_id_usuario_registra'
            )
            ->select([
                'r.id',
                'r.fk_id_centro',
                'r.fk_id_material',
                'r.cantidad_recibida',
                'r.fecha',
                'r.observaciones',
                'r.created_at',
                'c.nombre as centro',
                'm.nombre as material',
                'm.unidad_medida',
                'u.name as usuario_registra',
            ]);

        $this->aplicarFiltrosActividadCentros($consulta, $filtros);

        return $consulta;
    }

    private function aplicarFiltrosActividadCentros(
        $consulta,
        array $filtros
    ): void {
        if (!empty($filtros['fecha_inicio'])) {
            $consulta->whereDate(
                'r.fecha',
                '>=',
                $filtros['fecha_inicio']
            );
        }

        if (!empty($filtros['fecha_fin'])) {
            $consulta->whereDate(
                'r.fecha',
                '<=',
                $filtros['fecha_fin']
            );
        }

        if (!empty($filtros['centro_id'])) {
            $consulta->where(
                'r.fk_id_centro',
                $filtros['centro_id']
            );
        }

        if (!empty($filtros['material_id'])) {
            $consulta->where(
                'r.fk_id_material',
                $filtros['material_id']
            );
        }
    }

    private function resumenActividadPorCentro(array $filtros)
    {
        $consulta = DB::table('registros_acopio_diario as r')
            ->join(
                'centros_acopio as c',
                'c.id',
                '=',
                'r.fk_id_centro'
            );

        $this->aplicarFiltrosActividadCentros($consulta, $filtros);

        return $consulta
            ->select([
                'c.id as centro_id',
                'c.nombre as centro',
            ])
            ->selectRaw('COUNT(r.id) as total_recepciones')
            ->selectRaw(
                'COUNT(DISTINCT r.fk_id_material) as materiales_diferentes'
            )
            ->groupBy('c.id', 'c.nombre')
            ->orderBy('c.nombre')
            ->get();
    }

    private function resumenActividadPorMaterial(array $filtros)
    {
        $consulta = DB::table('registros_acopio_diario as r')
            ->join(
                'materiales as m',
                'm.id',
                '=',
                'r.fk_id_material'
            );

        $this->aplicarFiltrosActividadCentros($consulta, $filtros);

        return $consulta
            ->select([
                'm.id as material_id',
                'm.nombre as material',
                'm.unidad_medida',
            ])
            ->selectRaw('SUM(r.cantidad_recibida) as cantidad_total')
            ->selectRaw('COUNT(r.id) as total_recepciones')
            ->groupBy(
                'm.id',
                'm.nombre',
                'm.unidad_medida'
            )
            ->orderBy('m.nombre')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | REPORTE HISTÓRICO DE ACTUALIZACIONES DE CENTROS
    |--------------------------------------------------------------------------
    */

    public function actualizaciones(Request $request)
    {
        $filtros = $this->validarFiltrosActualizaciones($request);

        $consulta = $this->consultaActualizaciones($filtros);

        $total = (clone $consulta)->count('sa.id');

        $resumenEstados = $this->resumenEstadosActualizaciones($filtros);

        $solicitudes = $consulta
            ->orderByDesc('sa.created_at')
            ->orderByDesc('sa.id')
            ->paginate(15)
            ->withQueryString();

        $this->cargarDatosActualizaciones(
            $solicitudes->getCollection()
        );

        $centros = DB::table('centros_acopio')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        $solicitantes = DB::table('users')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view(
            'ecomap.admin.reportes.actualizaciones',
            compact(
                'solicitudes',
                'total',
                'resumenEstados',
                'filtros',
                'centros',
                'solicitantes'
            )
        );
    }

    public function actualizacionesPdf(Request $request)
    {
        $filtros = $this->validarFiltrosActualizaciones($request);

        $solicitudes = $this->consultaActualizaciones($filtros)
            ->orderByDesc('sa.created_at')
            ->orderByDesc('sa.id')
            ->get();

        $this->cargarDatosActualizaciones($solicitudes);

        $resumenEstados = $this->resumenEstadosActualizaciones($filtros);

        $centroSeleccionado = null;

        if (!empty($filtros['centro_id'])) {
            $centroSeleccionado = DB::table('centros_acopio')
                ->where('id', $filtros['centro_id'])
                ->value('nombre');
        }

        $pdf = Pdf::loadView(
            'ecomap.admin.reportes.actualizaciones-pdf',
            [
                'solicitudes' => $solicitudes,
                'total' => $solicitudes->count(),
                'resumenEstados' => $resumenEstados,
                'filtros' => $filtros,
                'fechaGeneracion' => now(),
                'centroSeleccionado' => $centroSeleccionado,
            ]
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'reporte-actualizaciones-centros-' . now()->format('Ymd_His') . '.pdf'
        );
    }

    private function validarFiltrosActualizaciones(Request $request): array
    {
        return $request->validate([
            'fecha_inicio' => [
                'nullable',
                'date',
            ],
            'fecha_fin' => [
                'nullable',
                'date',
                'after_or_equal:fecha_inicio',
            ],
            'estado' => [
                'nullable',
                'in:pendiente,aprobada,rechazada',
            ],
            'centro_id' => [
                'nullable',
                'integer',
                'exists:centros_acopio,id',
            ],
            'solicitante_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
        ]);
    }

    private function consultaActualizaciones(array $filtros)
    {
        $consulta = DB::table('solicitudes_actualizacion_centro as sa')
            ->join(
                'centros_acopio as c',
                'c.id',
                '=',
                'sa.fk_id_centro'
            )
            ->leftJoin(
                'users as solicitante',
                'solicitante.id',
                '=',
                'sa.fk_id_usuario_solicita'
            )
            ->leftJoin(
                'users as revisor',
                'revisor.id',
                '=',
                'sa.fk_id_usuario_revisa'
            )
            ->select([
                'sa.id',
                'sa.fk_id_centro',
                'sa.fk_id_usuario_solicita',
                'sa.fk_id_usuario_revisa',
                'sa.datos_propuestos',
                'sa.estado',
                'sa.observaciones_admin',
                'sa.fecha_revision',
                'sa.created_at',
                'c.nombre as centro',
                'solicitante.name as solicitante',
                'revisor.name as revisor',
            ]);

        if (!empty($filtros['fecha_inicio'])) {
            $consulta->whereDate(
                'sa.created_at',
                '>=',
                $filtros['fecha_inicio']
            );
        }

        if (!empty($filtros['fecha_fin'])) {
            $consulta->whereDate(
                'sa.created_at',
                '<=',
                $filtros['fecha_fin']
            );
        }

        if (!empty($filtros['estado'])) {
            $consulta->where(
                'sa.estado',
                $filtros['estado']
            );
        }

        if (!empty($filtros['centro_id'])) {
            $consulta->where(
                'sa.fk_id_centro',
                $filtros['centro_id']
            );
        }

        if (!empty($filtros['solicitante_id'])) {
            $consulta->where(
                'sa.fk_id_usuario_solicita',
                $filtros['solicitante_id']
            );
        }

        return $consulta;
    }

    private function resumenEstadosActualizaciones(array $filtros)
    {
        $consulta = DB::table('solicitudes_actualizacion_centro as sa');

        if (!empty($filtros['fecha_inicio'])) {
            $consulta->whereDate(
                'sa.created_at',
                '>=',
                $filtros['fecha_inicio']
            );
        }

        if (!empty($filtros['fecha_fin'])) {
            $consulta->whereDate(
                'sa.created_at',
                '<=',
                $filtros['fecha_fin']
            );
        }

        if (!empty($filtros['estado'])) {
            $consulta->where(
                'sa.estado',
                $filtros['estado']
            );
        }

        if (!empty($filtros['centro_id'])) {
            $consulta->where(
                'sa.fk_id_centro',
                $filtros['centro_id']
            );
        }

        if (!empty($filtros['solicitante_id'])) {
            $consulta->where(
                'sa.fk_id_usuario_solicita',
                $filtros['solicitante_id']
            );
        }

        return $consulta
            ->select('sa.estado')
            ->selectRaw('COUNT(sa.id) as total')
            ->groupBy('sa.estado')
            ->orderBy('sa.estado')
            ->get();
    }

    private function cargarDatosActualizaciones($solicitudes): void
    {
        if ($solicitudes->isEmpty()) {
            return;
        }

        foreach ($solicitudes as $solicitud) {
            $datos = $solicitud->datos_propuestos;

            if (is_string($datos)) {
                $datos = json_decode($datos, true);
            }

            $solicitud->datos_propuestos = is_array($datos)
                ? $datos
                : [];
        }

        $ids = $solicitudes->pluck('id');

        $materiales = DB::table(
            'solicitud_actualizacion_material as sam'
        )
            ->join(
                'materiales as m',
                'm.id',
                '=',
                'sam.fk_id_material'
            )
            ->whereIn('sam.fk_id_solicitud_actualizacion', $ids)
            ->select([
                'sam.fk_id_solicitud_actualizacion',
                'm.id as material_id',
                'm.nombre as material',
                'm.unidad_medida',
            ])
            ->orderBy('m.nombre')
            ->get()
            ->groupBy('fk_id_solicitud_actualizacion');

        foreach ($solicitudes as $solicitud) {
            $solicitud->materiales_propuestos = $materiales->get(
                $solicitud->id,
                collect()
            );
        }
    }
}
