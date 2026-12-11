<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppComponentDefinition;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComponentController extends Controller
{
    public const CATEGORIES = [
        'layout'     => 'Layout',
        'display'    => 'Tampilan',
        'input'      => 'Input',
        'navigation' => 'Navigasi',
    ];

    public function index(Request $request): View
    {
        $q        = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $platform = (string) $request->query('platform', '');

        $components = AppComponentDefinition::query()
            ->when($q !== '', fn($query) => $query->where(
                fn($w) => $w->where('name', 'like', "%{$q}%")->orWhere('key', 'like', "%{$q}%")
            ))
            ->when(array_key_exists($category, self::CATEGORIES), fn($query) => $query->where('category', $category))
            ->when(in_array($platform, ['mobile', 'web'], true), fn($query) => $query->whereJsonContains('platforms', $platform))
            ->orderBy('category')
            ->orderBy('key')
            ->get();

        return view('admin.components.index', [
            'components' => $components,
            'categories' => self::CATEGORIES,
            'q'          => $q,
            'category'   => $category,
            'platform'   => $platform,
        ]);
    }

    public function show(AppComponentDefinition $componentDefinition): View
    {
        $schema = $componentDefinition->properties_schema ?? [];

        return view('admin.components.show', [
            'component'  => $componentDefinition,
            'categories' => self::CATEGORIES,
            'rows'       => $this->describe($schema, $componentDefinition->default_config ?? []),
            'requiredIf' => $schema['required_if'] ?? [],
        ]);
    }

    /** Ubah schema menjadi baris tabel yang mudah dibaca (properti bersarang diberi awalan). */
    private function describe(array $schema, array $defaults, string $prefix = ''): array
    {
        $rows     = [];
        $required = $schema['required'] ?? [];

        foreach ($schema['properties'] ?? [] as $name => $spec) {
            $path = $prefix . $name;

            $rows[] = [
                'path'     => $path,
                'type'     => $this->typeLabel($spec),
                'required' => in_array($name, $required, true),
                'rules'    => $this->rulesLabel($spec),
                'default'  => ($prefix === '' && array_key_exists($name, $defaults))
                    ? json_encode($defaults[$name], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : '-',
            ];

            $isList = ($spec['type'] ?? null) === 'array';
            $inner  = $isList ? ($spec['items'] ?? []) : $spec;

            if (($inner['type'] ?? null) === 'object') {
                array_push($rows, ...$this->describe($inner, [], $path . ($isList ? '[].' : '.')));
            }
        }

        return $rows;
    }

    private function typeLabel(array $spec): string
    {
        $format = match ($spec['format'] ?? null) {
            'color'       => 'warna #RRGGBB',
            'icon'        => 'kunci ikon',
            'page_key'    => 'page key',
            'url'         => 'URL https',
            'field'       => 'nama field data',
            'data_source' => 'key data source (' . ($spec['method'] ?? 'GET') . ')',
            'asset_id'    => 'ID asset',
            default       => null,
        };

        $base = match ($spec['type'] ?? null) {
            'string'  => isset($spec['enum']) ? 'pilihan' : 'teks',
            'integer' => 'bilangan bulat',
            'number'  => 'angka',
            'boolean' => 'ya/tidak',
            'array'   => 'daftar',
            'object'  => 'objek',
            default   => '?',
        };

        return $format ? "{$base} ({$format})" : $base;
    }

    private function rulesLabel(array $spec): string
    {
        $rules = [];

        if (isset($spec['enum'])) {
            $rules[] = implode(' | ', $spec['enum']);
        }
        if (isset($spec['minLength']) && $spec['minLength'] > 0) {
            $rules[] = "min {$spec['minLength']} karakter";
        }
        if (isset($spec['maxLength']) && ! isset($spec['format'])) {
            $rules[] = "maks {$spec['maxLength']} karakter";
        }
        if (isset($spec['minimum'])) {
            $rules[] = "min {$spec['minimum']}";
        }
        if (isset($spec['maximum'])) {
            $rules[] = "maks {$spec['maximum']}";
        }
        if (isset($spec['minItems']) && $spec['minItems'] > 0) {
            $rules[] = "min {$spec['minItems']} item";
        }
        if (isset($spec['maxItems'])) {
            $rules[] = "maks {$spec['maxItems']} item";
        }

        return $rules === [] ? '-' : implode(', ', $rules);
    }
}
