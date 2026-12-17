<?php

namespace App\Http\Controllers\Tecnico;

use App\Http\Controllers\Controller;
use App\Models\Base;
use App\Models\BaseEquipo;
use App\Models\BaseFoto;
use App\Support\Coordenadas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Inventario de estaciones (Soporte Técnico; en el código y la BD se llaman "bases"): equipos
 * (antenas, paneles, controladores, inversores, baterías) y fotos de cada una. Las fotos van al disco local (privado).
 */
class BasesController extends Controller
{
    private const DISCO = 'local';

    public function index()
    {
        $bases = Base::query()
            ->with('equipos:id,base_id,tipo,cantidad')
            ->withCount('fotos')
            ->orderBy('nombre')
            ->get();

        return view('tecnico.bases.index', compact('bases'));
    }

    public function store(Request $request): RedirectResponse
    {
        $base = Base::create($this->validarBase($request));

        return redirect()->route('tecnico.bases.show', $base)
            ->with('aviso_base', 'Estación agregada. Ahora registra sus equipos y sus fotos.');
    }

    public function show(Base $base)
    {
        $base->load([
            'equipos' => fn ($q) => $q->orderBy('id'),
            'fotos' => fn ($q) => $q->orderBy('id'),
        ]);

        return view('tecnico.bases.show', [
            'base' => $base,
            'tipos' => BaseEquipo::TIPOS,
            'grupos' => BaseFoto::GRUPOS,
        ]);
    }

    public function update(Request $request, Base $base): RedirectResponse
    {
        $base->update($this->validarBase($request, $base));

        return redirect()->route('tecnico.bases.show', $base)->with('aviso_base', 'Estación guardada.');
    }

    public function destroy(Base $base): RedirectResponse
    {
        Storage::disk(self::DISCO)->deleteDirectory($this->carpeta($base));
        $base->fotos()->delete();
        $base->equipos()->delete();
        $base->delete();

        return redirect()->route('tecnico.bases.index')->with('aviso_base', "Se eliminó la estación {$base->nombre}.");
    }

    public function equiposStore(Request $request, Base $base): RedirectResponse
    {
        $equipo = $base->equipos()->make($this->validarEquipo($request));
        $this->guardarFicha($request, $base, $equipo);
        $equipo->save();

        return $this->volver($base, 'equipos', 'Equipo agregado.');
    }

    public function equiposUpdate(Request $request, Base $base, BaseEquipo $equipo): RedirectResponse
    {
        $equipo->fill($this->validarEquipo($request));
        $this->guardarFicha($request, $base, $equipo);
        $equipo->save();

        return $this->volver($base, 'equipos', 'Equipo guardado.');
    }

    public function equiposDestroy(Base $base, BaseEquipo $equipo): RedirectResponse
    {
        if ($equipo->ficha_ruta) {
            Storage::disk(self::DISCO)->delete($equipo->ficha_ruta);
        }
        $equipo->delete();

        return $this->volver($base, 'equipos', 'Equipo quitado.');
    }

    /** Ficha técnica del equipo: se abre en el navegador (PDF o imagen) con su nombre original. */
    public function fichaVer(Base $base, BaseEquipo $equipo)
    {
        $disco = Storage::disk(self::DISCO);
        abort_unless($equipo->ficha_ruta && $disco->exists($equipo->ficha_ruta), 404);

        return $disco->response($equipo->ficha_ruta, $equipo->ficha_nombre, ['Cache-Control' => 'private, max-age=604800']);
    }

    public function fotosStore(Request $request, Base $base): RedirectResponse
    {
        $datos = $request->validateWithBag('fotos', [
            'grupo' => ['required', Rule::in(array_keys(BaseFoto::GRUPOS))],
            'fotos' => ['required', 'array', 'max:20'],
            'fotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ], [
            'fotos.required' => 'Elige al menos una foto.',
            'fotos.max' => 'Sube máximo 20 fotos a la vez.',
            'fotos.*.image' => 'Solo se pueden subir fotos (JPG, PNG o WebP).',
            'fotos.*.mimes' => 'Solo se pueden subir fotos (JPG, PNG o WebP).',
            'fotos.*.max' => 'Cada foto puede pesar máximo 15 MB.',
            'fotos.*.uploaded' => 'Una foto no se pudo subir; puede ser muy pesada. Intenta de nuevo.',
        ]);

        foreach ($request->file('fotos') as $archivo) {
            $base->fotos()->create([
                'grupo' => $datos['grupo'],
                'ruta' => $archivo->store($this->carpeta($base), self::DISCO),
            ]);
        }

        $total = count($request->file('fotos'));
        $grupo = BaseFoto::GRUPOS[$datos['grupo']];

        return $this->volver($base, 'fotos', $total === 1 ? "Foto agregada a {$grupo}." : "{$total} fotos agregadas a {$grupo}.");
    }

    public function fotosVer(Base $base, BaseFoto $foto)
    {
        $disco = Storage::disk(self::DISCO);
        abort_unless($disco->exists($foto->ruta), 404);

        return $disco->response($foto->ruta, null, ['Cache-Control' => 'private, max-age=604800']);
    }

    public function fotosDestroy(Base $base, BaseFoto $foto): RedirectResponse
    {
        Storage::disk(self::DISCO)->delete($foto->ruta);
        $foto->delete();

        return $this->volver($base, 'fotos', 'Foto eliminada.');
    }

    private function validarBase(Request $request, ?Base $base = null): array
    {
        $request->merge([
            'nombre' => trim((string) $request->input('nombre')),
            'coordenadas' => trim((string) $request->input('coordenadas')),
        ]);

        $reglas = ['nombre' => ['required', 'string', 'max:120', Rule::unique('bases', 'nombre')->ignore($base?->id)]];
        $mensajes = ['nombre.required' => 'Escribe el nombre de la estación.', 'nombre.unique' => 'Ya hay una estación con ese nombre.'];

        // Ubicación y notas ocultas (config/bases.php): solo el nombre; lo ya guardado en ellas no se toca
        if (! config('bases.ubicacion_y_notas')) {
            return $request->validateWithBag('base', $reglas, $mensajes);
        }

        $datos = $request->validateWithBag('base', $reglas + [
            'coordenadas' => ['nullable', 'string', function ($atributo, $valor, $falla) {
                if (! Coordenadas::parsear($valor)) {
                    $falla('Escribe la ubicación como latitud, longitud (ej. 21.123456, -101.654321).');
                }
            }],
            'notas' => ['nullable', 'string', 'max:1000'],
        ], $mensajes);

        $datos += ['notas' => null];
        $coordenadas = $datos['coordenadas'] ? Coordenadas::parsear($datos['coordenadas']) : null;
        $datos['coordenadas'] = $coordenadas ? sprintf('%.6f,%.6f', ...$coordenadas) : null;

        return $datos;
    }

    private function validarEquipo(Request $request): array
    {
        // "mercadolibre.com.mx/..." sin https:// también vale
        $enlace = trim((string) $request->input('enlace_compra'));
        if ($enlace !== '' && ! preg_match('#^[a-z][a-z0-9+.-]*://#i', $enlace)) {
            $enlace = 'https://' . $enlace;
        }
        $request->merge(['enlace_compra' => $enlace === '' ? null : $enlace]);

        $datos = $request->validateWithBag('equipo', [
            'tipo' => ['required', Rule::in(array_keys(BaseEquipo::TIPOS))],
            'descripcion' => ['nullable', 'string', 'max:150'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:9999'],
            'notas' => ['nullable', 'string', 'max:255'],
            'enlace_compra' => ['nullable', 'url:http,https', 'max:500'],
            'ficha' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
        ], [
            'tipo.required' => 'Elige qué equipo es.',
            'cantidad.required' => 'Escribe cuántos hay.',
            'cantidad.min' => 'La cantidad debe ser al menos 1.',
            'enlace_compra.url' => 'Pega el enlace completo de la página donde se compró.',
            'ficha.mimes' => 'La ficha técnica debe ser PDF, imagen, Word o Excel.',
            'ficha.max' => 'La ficha técnica puede pesar máximo 20 MB.',
            'ficha.uploaded' => 'La ficha técnica no se pudo subir; puede ser muy pesada. Intenta de nuevo.',
        ]);

        // Campo opcional que no llega = vacío (al editar no se queda el valor anterior)
        return Arr::only($datos, ['tipo', 'cantidad']) + [
            'descripcion' => $datos['descripcion'] ?? null,
            'notas' => $datos['notas'] ?? null,
            'enlace_compra' => $datos['enlace_compra'] ?? null,
        ];
    }

    /** Ficha nueva reemplaza la anterior; "quitar_ficha" la borra. */
    private function guardarFicha(Request $request, Base $base, BaseEquipo $equipo): void
    {
        $nueva = $request->file('ficha');
        if (! $nueva && ! $request->boolean('quitar_ficha')) {
            return;
        }

        if ($equipo->ficha_ruta) {
            Storage::disk(self::DISCO)->delete($equipo->ficha_ruta);
        }

        $equipo->ficha_ruta = $nueva?->store($this->carpeta($base) . '/fichas', self::DISCO);
        $equipo->ficha_nombre = $nueva ? mb_substr($nueva->getClientOriginalName(), 0, 255) : null;
    }

    private function carpeta(Base $base): string
    {
        return 'bases/' . $base->id;
    }

    private function volver(Base $base, string $seccion, string $aviso): RedirectResponse
    {
        return redirect()->to(route('tecnico.bases.show', $base) . '#' . $seccion)->with('aviso_base', $aviso);
    }
}
