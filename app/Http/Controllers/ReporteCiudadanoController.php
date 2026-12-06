<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReporteCiudadanoController extends Controller
{
    private function verificarCiudadano(Request $request): void
    {
        abort_unless(
            $request->user() && $request->user()->rol === 'ciudadano',
            403,
            'No tienes permiso para consultar estos reportes.'
        );
    }

    private function validarFiltros(Request $request): array
    {
        $datos = $request->validate([
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'centro_id' => ['nullable', 'integer'],
            'material_id' => ['nullable', 'integer', 'exists:materiales,id'],
        ]);

        return [
            'fecha_inicio' => $datos['fecha_inicio'] ?? null,
            'fecha_fin' => $datos['fecha_fin'] ?? null,
            'centro_id' => $datos['centro_id'] ?? null,
            'material_id' => $datos['material_id'] ?? null,
        ];
    }

    private function catalogos(int $usuarioId, array $filtros): array
    {
        // El ciudadano solo puede filtrar por centros donde ha registrado solicitudes.
        $idsCentros = DB::table('solicitudes_acopio')
            ->where('fk_id_usuario', $usuarioId)
            ->distinct()
            ->pluck('fk_id_centro');

        $centros = DB::table('centros_acopio')
            ->whereIn('id', $idsCentros)
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        if ($filtros['centro_id'] !== null) {
            abort_unless(
                $centros->contains(
                    fn ($centro) =>
                        (int) $centro->id === (int) $filtros['centro_id']
                ),
                404
            );
        }

        // Se incluyen materiales inactivos para consultar información histórica.
        $materiales = DB::table('materiales')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'unidad_medida']);

        return compact('centros', 'materiales');
    }

    private function aplicarFiltros(
        Builder $query,
        array $filtros,
        string $columnaFecha,
        string $columnaCentro,
        ?string $columnaMaterial = null
    ): Builder {
        if ($filtros['fecha_inicio']) {
            $query->whereDate(
                $columnaFecha,
                '>=',
                $filtros['fecha_inicio']
            );
        }

        if ($filtros['fecha_fin']) {
            $query->whereDate(
                $columnaFecha,
                '<=',
                $filtros['fecha_fin']
            );
        }

        if ($filtros['centro_id']) {
            $query->where(
                $columnaCentro,
                $filtros['centro_id']
            );
        }

        if ($filtros['material_id'] && $columnaMaterial) {
            $query->where(
                $columnaMaterial,
                $filtros['material_id']
            );
        }

        return $query;
    }

    private function baseSolicitudes(
        int $usuarioId,
        array $filtros
    ): Builder {
        $query = DB::table('solicitudes_acopio as s')
            ->join(
                'centros_acopio as c',
                'c.id',
                '=',
                's.fk_id_centro'
            )
            ->where('s.fk_id_usuario', $usuarioId);

        return $this->aplicarFiltros(
            $query,
            $filtros,
            's.created_at',
            'c.id'
        );
    }

    private function baseDetalleSolicitudes(
        int $usuarioId,
        array $filtros
    ): Builder {
        $query = $this->baseSolicitudes($usuarioId, $filtros)
            ->join(
                'solicitud_acopio_material as sam',
                'sam.fk_id_solicitud',
                '=',
                's.id'
            )
            ->join(
                'materiales as m',
                'm.id',
                '=',
                'sam.fk_id_material'
            );

        if ($filtros['material_id']) {
            $query->where('m.id', $filtros['material_id']);
        }

        return $query;
    }

    private function baseEntregas(
        int $usuarioId,
        array $filtros
    ): Builder {
        $query = DB::table('registros_acopio_diario as r')
            ->join(
                'solicitudes_acopio as s',
                's.id',
                '=',
                'r.fk_id_solicitud'
            )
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
            ->where('s.fk_id_usuario', $usuarioId);

        return $this->aplicarFiltros(
            $query,
            $filtros,
            'r.fecha',
            'c.id',
            'm.id'
        );
    }

    private function construirSolicitudes(
        int $usuarioId,
        array $filtros
    ): array {
        $baseSolicitudes = $this->baseSolicitudes(
            $usuarioId,
            $filtros
        );

        $baseDetalle = $this->baseDetalleSolicitudes(
            $usuarioId,
            $filtros
        );

        $totales = (clone $baseDetalle)
            ->selectRaw('
                COUNT(DISTINCT s.id) as total_solicitudes,
                COUNT(DISTINCT c.id) as total_centros,
                COUNT(DISTINCT m.id) as total_materiales
            ')
            ->first();

        $registros = (clone $baseDetalle)
            ->select([
                's.id as solicitud_id',
                's.created_at',
                's.fecha_entrega_estimada',
                's.estado',
                's.comentarios',
                'c.nombre as centro',
                'm.nombre as material',
                'm.unidad_medida',
                'sam.cantidad_estimada',
            ])
            ->orderByDesc('s.created_at')
            ->orderByDesc('s.id')
            ->get();

        $filas = $registros->map(fn ($r) => [
            'solicitud' => '#' . $r->solicitud_id,
            'fecha_registro' => $this->formatearFecha($r->created_at),
            'fecha_entrega' => $this->formatearFecha(
                $r->fecha_entrega_estimada
            ),
            'centro' => $r->centro,
            'material' => $r->material,
            'cantidad_estimada' => number_format(
                (float) $r->cantidad_estimada,
                3,
                '.',
                ','
            ),
            'unidad' => $r->unidad_medida,
            'estado' => $r->estado,
            'comentarios' => $r->comentarios ?: '—',
        ])->all();

        // La consulta separada mantiene el conteo correcto aunque se filtre por material.
        $totalGeneral = (clone $baseSolicitudes)
            ->selectRaw('COUNT(DISTINCT s.id) as total')
            ->value('total');

        return [
            'titulo' => 'Reporte de mis solicitudes',
            'descripcion' => 'Historial de las solicitudes de acopio que has registrado en EcoMap.',
            'nota' => 'Las cantidades de este reporte son estimaciones que indicaste al registrar la solicitud. El estado "notificada" significa que el centro recibió el aviso, no que el material ya haya sido entregado.',
            'tarjetas' => [
                [
                    'titulo' => 'Solicitudes registradas',
                    'valor' => $totalGeneral ?? 0,
                ],
                [
                    'titulo' => 'Centros utilizados',
                    'valor' => $totales->total_centros ?? 0,
                ],
                [
                    'titulo' => 'Materiales solicitados',
                    'valor' => $totales->total_materiales ?? 0,
                ],
            ],
            'columnas' => [
                ['campo' => 'solicitud', 'titulo' => 'Solicitud'],
                ['campo' => 'fecha_registro', 'titulo' => 'Fecha de registro'],
                ['campo' => 'fecha_entrega', 'titulo' => 'Entrega estimada'],
                ['campo' => 'centro', 'titulo' => 'Centro'],
                ['campo' => 'material', 'titulo' => 'Material'],
                ['campo' => 'cantidad_estimada', 'titulo' => 'Cantidad estimada'],
                ['campo' => 'unidad', 'titulo' => 'Unidad'],
                ['campo' => 'estado', 'titulo' => 'Estado'],
                ['campo' => 'comentarios', 'titulo' => 'Comentarios'],
            ],
            'filas' => $filas,
            'resumenExtraTitulo' => null,
            'resumenExtraColumnas' => [],
            'resumenExtraFilas' => [],
        ];
    }

    private function construirEntregas(
        int $usuarioId,
        array $filtros
    ): array {
        $base = $this->baseEntregas($usuarioId, $filtros);

        $totales = (clone $base)
            ->selectRaw('
                COUNT(DISTINCT r.id) as total_entregas,
                COUNT(DISTINCT c.id) as total_centros,
                COUNT(DISTINCT m.id) as total_materiales
            ')
            ->first();

        $registros = (clone $base)
            ->select([
                'r.id as registro_id',
                'r.fecha',
                'r.cantidad_recibida',
                'r.observaciones',
                's.id as solicitud_id',
                'c.nombre as centro',
                'm.nombre as material',
                'm.unidad_medida',
            ])
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id')
            ->get();

        $filas = $registros->map(fn ($r) => [
            'registro' => '#' . $r->registro_id,
            'solicitud' => '#' . $r->solicitud_id,
            'fecha' => $this->formatearFecha($r->fecha),
            'centro' => $r->centro,
            'material' => $r->material,
            'cantidad' => number_format(
                (float) $r->cantidad_recibida,
                3,
                '.',
                ','
            ),
            'unidad' => $r->unidad_medida,
            'observaciones' => $r->observaciones ?: '—',
        ])->all();

        return [
            'titulo' => 'Reporte de mis entregas',
            'descripcion' => 'Materiales que los centros registraron como recibidos y que fueron vinculados con tus solicitudes.',
            'nota' => 'Solo aparecen recepciones relacionadas con una de tus solicitudes. Los registros anteriores a la vinculación y las entregas sin solicitud asociada no pueden atribuirse a tu cuenta. Las cantidades mostradas son recepciones reales registradas por el encargado.',
            'tarjetas' => [
                [
                    'titulo' => 'Entregas registradas',
                    'valor' => $totales->total_entregas ?? 0,
                ],
                [
                    'titulo' => 'Centros donde entregaste',
                    'valor' => $totales->total_centros ?? 0,
                ],
                [
                    'titulo' => 'Materiales entregados',
                    'valor' => $totales->total_materiales ?? 0,
                ],
            ],
            'columnas' => [
                ['campo' => 'registro', 'titulo' => 'Recepción'],
                ['campo' => 'solicitud', 'titulo' => 'Solicitud relacionada'],
                ['campo' => 'fecha', 'titulo' => 'Fecha de recepción'],
                ['campo' => 'centro', 'titulo' => 'Centro'],
                ['campo' => 'material', 'titulo' => 'Material'],
                ['campo' => 'cantidad', 'titulo' => 'Cantidad recibida'],
                ['campo' => 'unidad', 'titulo' => 'Unidad'],
                ['campo' => 'observaciones', 'titulo' => 'Observaciones'],
            ],
            'filas' => $filas,
            'resumenExtraTitulo' => null,
            'resumenExtraColumnas' => [],
            'resumenExtraFilas' => [],
        ];
    }

    private function construirParticipacion(
        int $usuarioId,
        array $filtros
    ): array {
        // Las estimaciones se filtran por fecha de registro de la solicitud.
        $baseEstimaciones = $this->baseDetalleSolicitudes(
            $usuarioId,
            $filtros
        );

        $estimaciones = (clone $baseEstimaciones)
            ->select(
                'm.id as material_id',
                'm.nombre as material',
                'm.unidad_medida'
            )
            ->selectRaw('
                SUM(sam.cantidad_estimada) as cantidad_estimada,
                COUNT(DISTINCT s.id) as solicitudes
            ')
            ->groupBy(
                'm.id',
                'm.nombre',
                'm.unidad_medida'
            )
            ->get();

        // Las recepciones se filtran por fecha real y solo cuentan si están vinculadas a una solicitud propia.
        $baseEntregas = $this->baseEntregas(
            $usuarioId,
            $filtros
        );

        $entregas = (clone $baseEntregas)
            ->select(
                'm.id as material_id',
                'm.nombre as material',
                'm.unidad_medida'
            )
            ->selectRaw('
                SUM(r.cantidad_recibida) as cantidad_recibida,
                COUNT(r.id) as recepciones
            ')
            ->groupBy(
                'm.id',
                'm.nombre',
                'm.unidad_medida'
            )
            ->get();

        $porMaterial = [];

        foreach ($estimaciones as $item) {
            $porMaterial[$item->material_id] = [
                'material' => $item->material,
                'unidad' => $item->unidad_medida,
                'cantidad_estimada' => (float) $item->cantidad_estimada,
                'cantidad_recibida' => 0.0,
                'solicitudes' => (int) $item->solicitudes,
                'recepciones' => 0,
            ];
        }

        foreach ($entregas as $item) {
            if (!isset($porMaterial[$item->material_id])) {
                $porMaterial[$item->material_id] = [
                    'material' => $item->material,
                    'unidad' => $item->unidad_medida,
                    'cantidad_estimada' => 0.0,
                    'cantidad_recibida' => 0.0,
                    'solicitudes' => 0,
                    'recepciones' => 0,
                ];
            }

            $porMaterial[$item->material_id]['cantidad_recibida'] =
                (float) $item->cantidad_recibida;

            $porMaterial[$item->material_id]['recepciones'] =
                (int) $item->recepciones;
        }

        $filas = collect($porMaterial)
            ->sortBy('material')
            ->values()
            ->map(fn ($item) => [
                'material' => $item['material'],
                'unidad' => $item['unidad'],
                'solicitudes' => $item['solicitudes'],
                'cantidad_estimada' => number_format(
                    $item['cantidad_estimada'],
                    3,
                    '.',
                    ','
                ),
                'recepciones' => $item['recepciones'],
                'cantidad_recibida' => number_format(
                    $item['cantidad_recibida'],
                    3,
                    '.',
                    ','
                ),
            ])
            ->all();

        $totalSolicitudes = (clone $this->baseSolicitudes(
            $usuarioId,
            $filtros
        ))
            ->selectRaw('COUNT(DISTINCT s.id) as total')
            ->value('total');

        $totalEntregas = (clone $baseEntregas)
            ->selectRaw('COUNT(DISTINCT r.id) as total')
            ->value('total');

        $totalCentros = (clone $this->baseSolicitudes(
            $usuarioId,
            $filtros
        ))
            ->selectRaw('COUNT(DISTINCT c.id) as total')
            ->value('total');

        $totalMaterialesSolicitados = (clone $baseEstimaciones)
            ->selectRaw('COUNT(DISTINCT m.id) as total')
            ->value('total');

        return [
            'titulo' => 'Reporte de mi participación',
            'descripcion' => 'Resumen de tus solicitudes y de las recepciones que los centros vincularon con ellas.',
            'nota' => 'Las cantidades estimadas y recibidas se muestran por separado y por unidad de medida. EcoMap no registra actualmente asistencia individual a campañas; por ello este reporte resume tu actividad mediante solicitudes y entregas vinculadas.',
            'tarjetas' => [
                [
                    'titulo' => 'Solicitudes registradas',
                    'valor' => $totalSolicitudes ?? 0,
                ],
                [
                    'titulo' => 'Entregas confirmadas',
                    'valor' => $totalEntregas ?? 0,
                ],
                [
                    'titulo' => 'Centros utilizados',
                    'valor' => $totalCentros ?? 0,
                ],
                [
                    'titulo' => 'Materiales solicitados',
                    'valor' => $totalMaterialesSolicitados ?? 0,
                ],
            ],
            'columnas' => [
                ['campo' => 'material', 'titulo' => 'Material'],
                ['campo' => 'unidad', 'titulo' => 'Unidad'],
                ['campo' => 'solicitudes', 'titulo' => 'Solicitudes'],
                ['campo' => 'cantidad_estimada', 'titulo' => 'Cantidad estimada'],
                ['campo' => 'recepciones', 'titulo' => 'Recepciones confirmadas'],
                ['campo' => 'cantidad_recibida', 'titulo' => 'Cantidad recibida'],
            ],
            'filas' => $filas,
            'resumenExtraTitulo' => null,
            'resumenExtraColumnas' => [],
            'resumenExtraFilas' => [],
        ];
    }

    private function mostrar(
        Request $request,
        string $tipo,
        bool $pdf = false
    ) {
        $this->verificarCiudadano($request);

        $filtros = $this->validarFiltros($request);
        $usuarioId = (int) $request->user()->id;
        $catalogos = $this->catalogos($usuarioId, $filtros);

        $datos = match ($tipo) {
            'solicitudes' => $this->construirSolicitudes($usuarioId, $filtros),
            'entregas' => $this->construirEntregas($usuarioId, $filtros),
            'participacion' => $this->construirParticipacion($usuarioId, $filtros),
            default => abort(404),
        };

        $datos = array_merge($datos, $catalogos, [
            'filtros' => $filtros,
            'rutaWeb' => 'ciudadano.reportes.' . $tipo,
            'rutaPdf' => 'ciudadano.reportes.' . $tipo . '.pdf',
        ]);

        if ($pdf) {
            $datos['fechaGeneracion'] = now();

            return Pdf::loadView(
                'ecomap.reportes.ciudadano-pdf',
                $datos
            )
                ->setPaper('a4', 'landscape')
                ->download('reporte-ciudadano-' . $tipo . '.pdf');
        }

        return view('ecomap.reportes.ciudadano', $datos);
    }

    private function formatearFecha($fecha): string
    {
        return $fecha
            ? Carbon::parse($fecha)->format('d/m/Y')
            : '—';
    }

    public function solicitudes(Request $request)
    {
        return $this->mostrar($request, 'solicitudes');
    }

    public function solicitudesPdf(Request $request)
    {
        return $this->mostrar($request, 'solicitudes', true);
    }

    public function entregas(Request $request)
    {
        return $this->mostrar($request, 'entregas');
    }

    public function entregasPdf(Request $request)
    {
        return $this->mostrar($request, 'entregas', true);
    }

    public function participacion(Request $request)
    {
        return $this->mostrar($request, 'participacion');
    }

    public function participacionPdf(Request $request)
    {
        return $this->mostrar($request, 'participacion', true);
    }
}