<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Models\AppComponentDefinition;
use App\Support\LayoutSchema;
use App\Support\PropertySchemaValidator;

/**
 * Memvalidasi satu dokumen layout: {"root": node}.
 * Dipakai oleh Template Management sekarang, dan oleh Layout Builder dan Publish nanti.
 */
class LayoutValidator
{
    public function __construct(
        private readonly ComponentRegistry $registry,
        private readonly PropertySchemaValidator $props
    ) {}

    /**
     * @param  array<string,mixed> $context ['data_sources' => [key => method], 'asset_ids' => [int]] (opsional)
     * @return array{errors: array<string,string>, components: string[]}
     */
    public function validate(mixed $document, string $platform, array $context = []): array
    {
        $state = [
            'definitions' => AppComponentDefinition::query()->get()->keyBy('key'),
            'platform'    => $platform,
            'context'     => $context,
            'count'       => 0,
            'ids'         => [],
            'components'  => [],
            'errors'      => [],
        ];

        if (! $this->isObject($document)) {
            $state['errors']['_'] = 'Dokumen layout harus berupa objek.';

            return $this->result($state);
        }

        foreach (array_keys($document) as $key) {
            if ($key !== 'root') {
                $state['errors'][(string) $key] = 'Properti tidak dikenal.';
            }
        }

        if (! array_key_exists('root', $document)) {
            $state['errors']['root'] = 'Wajib diisi.';

            return $this->result($state);
        }

        $this->node($document['root'], 'root', 1, true, $state);

        return $this->result($state);
    }

    private function node(mixed $node, string $path, int $depth, bool $isRoot, array &$state): void
    {
        if (! $this->isObject($node)) {
            $state['errors'][$path] = 'Node harus berupa objek.';

            return;
        }

        $state['count']++;

        if ($state['count'] > LayoutSchema::MAX_NODES) {
            $state['errors'][$path] = 'Jumlah node melebihi batas ' . LayoutSchema::MAX_NODES . ' per halaman.';

            return;
        }

        if ($depth > LayoutSchema::MAX_DEPTH) {
            $state['errors'][$path] = 'Kedalaman melebihi batas ' . LayoutSchema::MAX_DEPTH . ' tingkat.';

            return;
        }

        foreach (array_keys($node) as $key) {
            if (! in_array($key, LayoutSchema::NODE_KEYS, true)) {
                $state['errors']["{$path}.{$key}"] = 'Properti tidak dikenal.';
            }
        }

        // ── id ──
        $id = $node['id'] ?? null;

        if (! is_string($id) || ! preg_match(LayoutSchema::ID_REGEX, $id)) {
            $state['errors']["{$path}.id"] = 'ID wajib diisi (huruf kecil, angka, _; 3 sampai 40 karakter).';
        } elseif (isset($state['ids'][$id])) {
            $state['errors']["{$path}.id"] = 'ID duplikat dalam halaman.';
        } else {
            $state['ids'][$id] = true;
        }

        // ── type ──
        $type       = $node['type'] ?? null;
        $definition = null;

        if (! is_string($type) || $type === '') {
            $state['errors']["{$path}.type"] = 'Tipe komponen wajib diisi.';
        } else {
            $found = $state['definitions']->get($type);

            if ($found === null) {
                $state['errors']["{$path}.type"] = 'Komponen tidak dikenal.';
            } elseif ($found->status === RecordStatus::Inactive) {
                $state['errors']["{$path}.type"] = 'Komponen tidak aktif.';
            } elseif (! in_array($state['platform'], $found->platforms ?? [], true)) {
                $state['errors']["{$path}.type"] = "Komponen tidak mendukung platform {$state['platform']}.";
            } else {
                $definition = $found;
            }
        }

        // ── props ──
        if ($definition !== null) {
            $state['components'][$type] = true;

            $props = $node['props'] ?? [];

            if (! $this->isObject($props)) {
                $state['errors']["{$path}.props"] = 'Harus berupa objek.';
            } else {
                $resolved = $this->registry->resolveProps($definition, $props);

                foreach ($this->props->validate($definition->properties_schema ?? [], $resolved, $state['context']) as $p => $message) {
                    $state['errors']["{$path}.props.{$p}"] = $message;
                }
            }

            if ($isRoot && ! $definition->is_container) {
                $state['errors']["{$path}.type"] = 'Root harus berupa container (container, column, row, atau grid).';
            }
        }

        // ── style ──
        if (array_key_exists('style', $node)) {
            $this->checkStyle($node['style'], "{$path}.style", $state);
        }

        // ── responsive ──
        if (array_key_exists('responsive', $node)) {
            $this->checkResponsive($node['responsive'], "{$path}.responsive", $state);
        }

        // ── visible ──
        if (array_key_exists('visible', $node) && ! is_bool($node['visible'])) {
            $state['errors']["{$path}.visible"] = 'Harus berupa true atau false.';
        }

        // ── children ──
        if (array_key_exists('children', $node)) {
            $children = $node['children'];

            if (! is_array($children) || ($children !== [] && ! array_is_list($children))) {
                $state['errors']["{$path}.children"] = 'Harus berupa daftar node.';
            } elseif ($children !== [] && $definition !== null) {
                if (! $definition->is_container) {
                    $state['errors']["{$path}.children"] = 'Komponen ini bukan container dan tidak boleh memiliki anak.';
                } elseif (count($children) > LayoutSchema::MAX_CHILDREN) {
                    $state['errors']["{$path}.children"] = 'Maksimal ' . LayoutSchema::MAX_CHILDREN . ' anak per node.';
                } else {
                    foreach ($children as $index => $child) {
                        $this->node($child, "{$path}.children.{$index}", $depth + 1, false, $state);
                    }
                }
            }
        }
    }

    private function checkStyle(mixed $style, string $path, array &$state): void
    {
        if (! $this->isObject($style)) {
            $state['errors'][$path] = 'Harus berupa objek.';

            return;
        }

        $errors = $this->props->validate(LayoutSchema::styleSchema(), $style);

        foreach ($errors as $p => $message) {
            $state['errors']["{$path}.{$p}"] = $message;
        }

        if ($errors === []) {
            $this->styleRules($style, $path, $state);
        }
    }

    private function checkResponsive(mixed $responsive, string $path, array &$state): void
    {
        if (! $this->isObject($responsive)) {
            $state['errors'][$path] = 'Harus berupa objek.';

            return;
        }

        $errors = $this->props->validate(LayoutSchema::responsiveSchema(), $responsive);

        foreach ($errors as $p => $message) {
            $state['errors']["{$path}.{$p}"] = $message;
        }

        if ($errors === []) {
            foreach (['tablet', 'desktop'] as $step) {
                if (isset($responsive[$step]['style']) && is_array($responsive[$step]['style'])) {
                    $this->styleRules($responsive[$step]['style'], "{$path}.{$step}.style", $state);
                }
            }
        }
    }

    /** Aturan lintas-properti yang tidak bisa dinyatakan oleh skema sederhana. */
    private function styleRules(array $style, string $path, array &$state): void
    {
        foreach (['width', 'height'] as $dimension) {
            $spec = $style[$dimension] ?? null;

            if (! is_array($spec)) {
                continue;
            }

            $mode = $spec['mode'] ?? null;

            if (in_array($mode, ['auto', 'fill'], true) && array_key_exists('value', $spec)) {
                $state['errors']["{$path}.{$dimension}.value"] = 'Nilai tidak dipakai untuk mode ini.';
            }

            if ($mode === 'percent' && isset($spec['value']) && is_int($spec['value']) && $spec['value'] > 100) {
                $state['errors']["{$path}.{$dimension}.value"] = 'Maksimal 100 untuk persen.';
            }
        }

        foreach (['background', 'border'] as $group) {
            $spec = $style[$group] ?? null;

            if (is_array($spec) && isset($spec['color'], $spec['token'])) {
                $state['errors']["{$path}.{$group}"] = 'Isi salah satu: color atau token, bukan keduanya.';
            }
        }
    }

    private function isObject(mixed $value): bool
    {
        return is_array($value) && ($value === [] || ! array_is_list($value));
    }

    private function result(array $state): array
    {
        $components = array_keys($state['components']);
        sort($components);

        return ['errors' => $state['errors'], 'components' => $components];
    }
}
