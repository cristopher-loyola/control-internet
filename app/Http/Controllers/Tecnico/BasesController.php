<?php

namespace App\Http\Controllers\Tecnico;

use App\Http\Controllers\Controller;
use App\Models\Base;
use App\Models\BaseEquipo;
use App\Models\BaseFoto;
use App\Support\Coordenadas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Inventario de bases (Soporte Técnico): equipos (antenas, paneles, controladores,
 * inversores, baterías) y fotos de cada base. Las fotos van al disco local (privado).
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
            ->with('aviso_base', 'Base agregada. Ahora registra sus equipos y sus fotos.');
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

        return redirect()->route('tecnico.bases.show', $base)->with('aviso_base', 'Datos de la base guardados.');
    }

    public function destroy(Base $base): RedirectResponse
    {
        Storage::disk(self::DISCO)->deleteDirectory($this->carpeta($base));
        $base->fotos()->delete();
        $base->equipos()->delete();
        $base->delete();

        return redirect()->route('tecnico.bases.index')->with('aviso_base', "Se eliminó la base {$base->nombre}.");
    }

    public function equiposStore(Request $request, Base $base): RedirectResponse
    {
        $base->equipos()->create($this->validarEquipo($request));

        return $this->volver($base, 'equipos', 'Equipo agregado.');
    }

    public function equiposUpdate(Request $request, Base $base, BaseEquipo $equipo): RedirectResponse
    {
        $equipo->update($this->validarEquipo($request));

        return $this->volver($base, 'equipos', 'Equipo guardado.');
    }

    public function equiposDestroy(Base $base, BaseEquipo $equipo): RedirectResponse
    {
        $equipo->delete();

        return $this->volver($base, 'equipos', 'Equipo quitado.');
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
        $mensajes = ['nombre.required' => 'Escribe el nombre de la base.', 'nombre.unique' => 'Ya hay una base con ese nombre.'];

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
        // Campo opcional que no llega = vacío (al editar no se queda el valor anterior)
        return $request->validateWithBag('equipo', [
            'tipo' => ['required', Rule::in(array_keys(BaseEquipo::TIPOS))],
            'descripcion' => ['nullable', 'string', 'max:150'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:9999'],
            'notas' => ['nullable', 'string', 'max:255'],
        ], [
            'tipo.required' => 'Elige qué equipo es.',
            'cantidad.required' => 'Escribe cuántos hay.',
            'cantidad.min' => 'La cantidad debe ser al menos 1.',
        ]) + ['descripcion' => null, 'notas' => null];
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
