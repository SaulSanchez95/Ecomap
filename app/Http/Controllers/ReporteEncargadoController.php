<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReporteEncargadoController extends Controller
{
    private function verificarDueno(Request $request): void
    {
        abort_unless(
            $request->user() && $request->user()->rol === 'dueno',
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

    private function catalogos(Request $request, array $filtros): array
    {
        // Se incluyen centros dados de baja lógica para conservar el historial.
        $centros = DB::table('centros_acopio')
            ->where('fk_id_usuario', $request->user()->id)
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

        // Se incluyen materiales inactivos porque pueden aparecer en registros históricos.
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

    private function baseRecepciones(
        int $usuarioId,
        array $filtros
    ): Builder {
        $query = DB::table('registros_acopio_diario as r')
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
                'users as ur',
                'ur.id',
                '=',
                'r.fk_id_usuario_registra'
            )
            ->leftJoin(
                'solicitudes_acopio as s',
                's.id',
                '=',
                'r.fk_id_solicitud'
            )
            ->leftJoin(
                'users as uc',
                'uc.id',
                '=',
                's.fk_id_usuario'
            )
            ->where('c.fk_id_usuario', $usuarioId);

        return $this->aplicarFiltros(
            $query,
            $filtros,
            'r.fecha',
            'c.id',
            'm.id'
        );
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
            ->join(
                'users as u',
                'u.id',
                '=',
                's.fk_id_usuario'
            )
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
            )
            ->where('c.fk_id_usuario', $usuarioId);

        return $this->aplicarFiltros(
            $query,
            $filtros,
            's.created_at',
            'c.id',
            'm.id'
        );
    }

    private function baseCampanias(
        int $usuarioId,
        array $filtros
    ): Builder {
        $query = DB::table('campanias as cp')
            ->join(
                'centros_acopio as c',
                'c.id',
                '=',
                'cp.fk_id_centro'
            )
            ->join(
                'campania_material as cm',
                'cm.fk_id_campania',
                '=',
                'cp.id'
            )
            ->join(
                'materiales as m',
                'm.id',
                '=',
                'cm.fk_id_material'
            )
            ->where('c.fk_id_usuario', $usuarioId);

        return $this->aplicarFiltros(
            $query,
            $filtros,
            'cp.fecha_inicio',
            'c.id',
            'm.id'
        );
    }

    private function construirRecepcion(
        int $usuarioId,
        array $filtros
    ): array {
        $base = $this->baseRecepciones($usuarioId, $filtros);

        $totales = (clone $base)
            ->selectRaw('
                COUNT(DISTINCT r.id) as total_recepciones,
                COUNT(DISTINCT c.id) as total_centros,
                COUNT(DISTINCT m.id) as total_materiales
            ')
            ->first();

        $registros = (clone $base)
            ->select([
                'r.id',
                'r.fecha',
                'c.nombre as centro',
                'm.nombre as material',
                'm.unidad_medida',
                'r.cantidad_recibida',
                'ur.name as usuario_registra',
                's.id as solicitud_id',
                'uc.name as ciudadano',
                'r.observaciones',
            ])
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id')
            ->get();

        $resumen = (clone $base)
            ->select(
                'm.nombre as material',
                'm.unidad_medida'
            )
            ->selectRaw('
                COUNT(r.id) as recepciones,
                SUM(r.cantidad_recibida) as cantidad_total
            ')
            ->groupBy(
                'm.id',
                'm.nombre',
                'm.unidad_medida'
            )
            ->orderBy('m.nombre')
            ->get()
            ->map(fn ($item) => [
                'material' => $item->material,
                'recepciones' => $item->recepciones,
                'cantidad_total' => number_format(
                    (float) $item->cantidad_total,
                    3,
                    '.',
                    ','
                ),
                'unidad' => $item->unidad_medida,
            ])
            ->all();

        $filas = $registros->map(fn ($r) => [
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
            'solicitud' => $r->solicitud_id
                ? 'Solicitud #' . $r->solicitud_id
                : 'Sin solicitud asociada',
            'ciudadano' => $r->ciudadano ?? 'No identificado',
            'registrado_por' => $r->usuario_registra
                ?? 'Usuario no disponible',
            'observaciones' => $r->observaciones ?: '—',
        ])->all();

        return [
            'titulo' => 'Reporte de recepción de materiales',
            'descripcion' => 'Historial de las cantidades reales recibidas en los centros de acopio que te pertenecen.',
            'nota' => 'Este reporte contiene recepciones reales. Cuando una recepción se vinculó con una solicitud, también se muestra el ciudadano relacionado. Las cantidades se resumen por material y unidad de medida.',
            'tarjetas' => [
                [
                    'titulo' => 'Recepciones registradas',
                    'valor' => $totales->total_recepciones ?? 0,
                ],
                [
                    'titulo' => 'Centros con actividad',
                    'valor' => $totales->total_centros ?? 0,
                ],
                [
                    'titulo' => 'Materiales recibidos',
                    'valor' => $totales->total_materiales ?? 0,
                ],
            ],
            'columnas' => [
                ['campo' => 'fecha', 'titulo' => 'Fecha'],
                ['campo' => 'centro', 'titulo' => 'Centro'],
                ['campo' => 'material', 'titulo' => 'Material'],
                ['campo' => 'cantidad', 'titulo' => 'Cantidad'],
                ['campo' => 'unidad', 'titulo' => 'Unidad'],
                ['campo' => 'solicitud', 'titulo' => 'Solicitud relacionada'],
                ['campo' => 'ciudadano', 'titulo' => 'Ciudadano'],
                ['campo' => 'registrado_por', 'titulo' => 'Registrado por'],
                ['campo' => 'observaciones', 'titulo' => 'Observaciones'],
            ],
            'filas' => $filas,
            'resumenExtraTitulo' => 'Resumen de cantidades recibidas por material',
            'resumenExtraColumnas' => [
                ['campo' => 'material', 'titulo' => 'Material'],
                ['campo' => 'recepciones', 'titulo' => 'Recepciones'],
                ['campo' => 'cantidad_total', 'titulo' => 'Cantidad total'],
                ['campo' => 'unidad', 'titulo' => 'Unidad'],
            ],
            'resumenExtraFilas' => $resumen,
        ];
    }

    private function construirSolicitudes(
        int $usuarioId,
        array $filtros
    ): array {
        $base = $this->baseSolicitudes($usuarioId, $filtros);

        $totales = (clone $base)
            ->selectRaw('
                COUNT(DISTINCT s.id) as total_solicitudes,
                COUNT(DISTINCT s.fk_id_usuario) as total_ciudadanos,
                COUNT(DISTINCT m.id) as total_materiales
            ')
            ->first();

        $registros = (clone $base)
            ->select([
                's.id as solicitud_id',
                's.created_at',
                's.fecha_entrega_estimada',
                's.estado',
                's.comentarios',
                'c.nombre as centro',
                'u.name as ciudadano',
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
            'ciudadano' => $r->ciudadano,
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

        return [
            'titulo' => 'Reporte de solicitudes recibidas',
            'descripcion' => 'Solicitudes informativas enviadas por ciudadanos a tus centros de acopio.',
            'nota' => 'Las cantidades mostradas son estimaciones proporcionadas por los ciudadanos. Una solicitud notificada no significa que el material ya haya sido recibido.',
            'tarjetas' => [
                [
                    'titulo' => 'Solicitudes recibidas',
                    'valor' => $totales->total_solicitudes ?? 0,
                ],
                [
                    'titulo' => 'Ciudadanos',
                    'valor' => $totales->total_ciudadanos ?? 0,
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
                ['campo' => 'ciudadano', 'titulo' => 'Ciudadano'],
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

    private function construirCampanias(
        int $usuarioId,
        array $filtros
    ): array {
        $base = $this->baseCampanias($usuarioId, $filtros);

        $totales = (clone $base)
            ->selectRaw('
                COUNT(DISTINCT cp.id) as total_campanias,
                COUNT(DISTINCT m.id) as total_materiales
            ')
            ->first();

        $registros = (clone $base)
            ->select([
                'cp.id as campania_id',
                'cp.titulo',
                'cp.descripcion',
                'cp.fecha_inicio',
                'cp.fecha_fin',
                'cp.estado',
                'c.nombre as centro',
                'm.nombre as material',
                'm.unidad_medida',
                'cm.cantidad_solicitada',
            ])
            ->orderByDesc('cp.fecha_inicio')
            ->orderByDesc('cp.id')
            ->get();

        $filas = $registros->map(fn ($r) => [
            'campania' => '#' . $r->campania_id . ' - ' . $r->titulo,
            'centro' => $r->centro,
            'fecha_inicio' => $this->formatearFecha($r->fecha_inicio),
            'fecha_fin' => $this->formatearFecha($r->fecha_fin),
            'material' => $r->material,
            'cantidad_solicitada' => $r->cantidad_solicitada === null
                ? 'No especificada'
                : number_format(
                    (float) $r->cantidad_solicitada,
                    3,
                    '.',
                    ','
                ),
            'unidad' => $r->unidad_medida,
            'estado' => $r->estado,
            'descripcion' => $r->descripcion ?: '—',
        ])->all();

        return [
            'titulo' => 'Reporte de campañas',
            'descripcion' => 'Campañas registradas en los centros que te pertenecen.',
            'nota' => 'Las cantidades son metas solicitadas para las campañas, no cantidades realmente recibidas. El estado disponible actualmente en el sistema es borrador.',
            'tarjetas' => [
                [
                    'titulo' => 'Campañas',
                    'valor' => $totales->total_campanias ?? 0,
                ],
                [
                    'titulo' => 'Materiales diferentes',
                    'valor' => $totales->total_materiales ?? 0,
                ],
            ],
            'columnas' => [
                ['campo' => 'campania', 'titulo' => 'Campaña'],
                ['campo' => 'centro', 'titulo' => 'Centro'],
                ['campo' => 'fecha_inicio', 'titulo' => 'Inicio'],
                ['campo' => 'fecha_fin', 'titulo' => 'Fin'],
                ['campo' => 'material', 'titulo' => 'Material'],
                ['campo' => 'cantidad_solicitada', 'titulo' => 'Cantidad solicitada'],
                ['campo' => 'unidad', 'titulo' => 'Unidad'],
                ['campo' => 'estado', 'titulo' => 'Estado'],
                ['campo' => 'descripcion', 'titulo' => 'Descripción'],
            ],
            'filas' => $filas,
            'resumenExtraTitulo' => null,
            'resumenExtraColumnas' => [],
            'resumenExtraFilas' => [],
        ];
    }

    private function construirRendimiento(
        int $usuarioId,
        array $filtros
    ): array {
        $base = $this->baseRecepciones($usuarioId, $filtros);

        $totales = (clone $base)
            ->selectRaw('
                COUNT(DISTINCT r.id) as total_recepciones,
                COUNT(DISTINCT c.id) as total_centros,
                COUNT(DISTINCT m.id) as total_materiales
            ')
            ->first();

        $porCentroMaterial = (clone $base)
            ->select(
                'c.nombre as centro',
                'm.nombre as material',
                'm.unidad_medida'
            )
            ->selectRaw('
                COUNT(r.id) as recepciones,
                SUM(r.cantidad_recibida) as cantidad_total
            ')
            ->groupBy(
                'c.id',
                'c.nombre',
                'm.id',
                'm.nombre',
                'm.unidad_medida'
            )
            ->orderBy('c.nombre')
            ->orderBy('m.nombre')
            ->get();

        $filas = $porCentroMaterial->map(fn ($r) => [
            'centro' => $r->centro,
            'material' => $r->material,
            'recepciones' => $r->recepciones,
            'cantidad_total' => number_format(
                (float) $r->cantidad_total,
                3,
                '.',
                ','
            ),
            'unidad' => $r->unidad_medida,
        ])->all();

        $porCentro = (clone $base)
            ->select('c.nombre as centro')
            ->selectRaw('
                COUNT(DISTINCT r.id) as recepciones,
                COUNT(DISTINCT m.id) as materiales_diferentes
            ')
            ->groupBy('c.id', 'c.nombre')
            ->orderBy('c.nombre')
            ->get()
            ->map(fn ($r) => [
                'centro' => $r->centro,
                'recepciones' => $r->recepciones,
                'materiales' => $r->materiales_diferentes,
            ])
            ->all();

        return [
            'titulo' => 'Reporte de rendimiento de mis centros',
            'descripcion' => 'Indicadores de actividad basados en las recepciones reales registradas en tus centros.',
            'nota' => 'El rendimiento se calcula con registros reales de recepción. Las cantidades se presentan separadas por material y unidad de medida; no se suman unidades distintas.',
            'tarjetas' => [
                [
                    'titulo' => 'Recepciones registradas',
                    'valor' => $totales->total_recepciones ?? 0,
                ],
                [
                    'titulo' => 'Centros con actividad',
                    'valor' => $totales->total_centros ?? 0,
                ],
                [
                    'titulo' => 'Materiales recibidos',
                    'valor' => $totales->total_materiales ?? 0,
                ],
            ],
            'columnas' => [
                ['campo' => 'centro', 'titulo' => 'Centro'],
                ['campo' => 'material', 'titulo' => 'Material'],
                ['campo' => 'recepciones', 'titulo' => 'Recepciones'],
                ['campo' => 'cantidad_total', 'titulo' => 'Cantidad recibida'],
                ['campo' => 'unidad', 'titulo' => 'Unidad'],
            ],
            'filas' => $filas,
            'resumenExtraTitulo' => 'Actividad resumida por centro',
            'resumenExtraColumnas' => [
                ['campo' => 'centro', 'titulo' => 'Centro'],
                ['campo' => 'recepciones', 'titulo' => 'Recepciones'],
                ['campo' => 'materiales', 'titulo' => 'Materiales diferentes'],
            ],
            'resumenExtraFilas' => $porCentro,
        ];
    }

    private function mostrar(
        Request $request,
        string $tipo,
        bool $pdf = false
    ) {
        $this->verificarDueno($request);

        $filtros = $this->validarFiltros($request);
        $catalogos = $this->catalogos($request, $filtros);
        $usuarioId = (int) $request->user()->id;

        $datos = match ($tipo) {
            'recepcion' => $this->construirRecepcion($usuarioId, $filtros),
            'solicitudes' => $this->construirSolicitudes($usuarioId, $filtros),
            'campanias' => $this->construirCampanias($usuarioId, $filtros),
            'rendimiento' => $this->construirRendimiento($usuarioId, $filtros),
            default => abort(404),
        };

        $datos = array_merge($datos, $catalogos, [
            'filtros' => $filtros,
            'rutaWeb' => 'encargado.reportes.' . $tipo,
            'rutaPdf' => 'encargado.reportes.' . $tipo . '.pdf',
        ]);

        if ($pdf) {
            $datos['fechaGeneracion'] = now();

            return Pdf::loadView(
                'ecomap.reportes.encargado-pdf',
                $datos
            )
                ->setPaper('a4', 'landscape')
                ->download('reporte-encargado-' . $tipo . '.pdf');
        }

        return view('ecomap.reportes.encargado', $datos);
    }

    private function formatearFecha($fecha): string
    {
        return $fecha
            ? Carbon::parse($fecha)->format('d/m/Y')
            : '—';
    }

    public function recepcion(Request $request)
    {
        return $this->mostrar($request, 'recepcion');
    }

    public function recepcionPdf(Request $request)
    {
        return $this->mostrar($request, 'recepcion', true);
    }

    public function solicitudes(Request $request)
    {
        return $this->mostrar($request, 'solicitudes');
    }

    public function solicitudesPdf(Request $request)
    {
        return $this->mostrar($request, 'solicitudes', true);
    }

    public function campanias(Request $request)
    {
        return $this->mostrar($request, 'campanias');
    }

    public function campaniasPdf(Request $request)
    {
        return $this->mostrar($request, 'campanias', true);
    }

    public function rendimiento(Request $request)
    {
        return $this->mostrar($request, 'rendimiento');
    }

    public function rendimientoPdf(Request $request)
    {
        return $this->mostrar($request, 'rendimiento', true);
    }
}