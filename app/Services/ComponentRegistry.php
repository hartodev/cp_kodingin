<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Models\AppComponentDefinition;
use App\Support\PropertySchemaValidator;
use Illuminate\Support\Collection;

class ComponentRegistry
{
    public function __construct(private readonly PropertySchemaValidator $validator) {}

    /**
     * Komponen aktif, opsional disaring per platform.
     *
     * @return Collection<string, AppComponentDefinition> dengan key = component key
     */
    public function active(?string $platform = null): Collection
    {
        return AppComponentDefinition::query()
            ->where('status', RecordStatus::Active->value)
            ->orderBy('category')
            ->orderBy('key')
            ->get()
            ->when($platform !== null, fn(Collection $items) => $items->filter(
                fn(AppComponentDefinition $d) => in_array($platform, $d->platforms ?? [], true)
            ))
            ->keyBy('key');
    }

    /** Termasuk komponen deprecated/inactive, agar layout lama tetap bisa dibaca. */
    public function find(string $key): ?AppComponentDefinition
    {
        return AppComponentDefinition::where('key', $key)->first();
    }

    /** Gabungkan default_config dengan properti yang dikirim (null dianggap tidak diisi). */
    public function resolveProps(AppComponentDefinition $definition, array $props): array
    {
        $props = array_filter($props, fn($value) => $value !== null);

        return array_replace($definition->default_config ?? [], $props);
    }

    /**
     * @param  array<string,mixed> $context ['data_sources' => ['key' => 'GET'|'POST']]
     * @return array{valid: bool, errors: array<string,string>, props: array<string,mixed>}
     */
    public function validate(string $key, array $props, string $platform, array $context = []): array
    {
        $definition = $this->find($key);

        if ($definition === null) {
            return $this->result(['component' => 'Komponen tidak dikenal.'], $props);
        }

        if ($definition->status === RecordStatus::Inactive) {
            return $this->result(['component' => 'Komponen tidak aktif.'], $props);
        }

        if (! in_array($platform, $definition->platforms ?? [], true)) {
            return $this->result(['component' => "Komponen tidak mendukung platform {$platform}."], $props);
        }

        $resolved = $this->resolveProps($definition, $props);
        $errors   = $this->validator->validate($definition->properties_schema ?? [], $resolved, $context);

        return $this->result($errors, $resolved);
    }

    private function result(array $errors, array $props): array
    {
        return ['valid' => $errors === [], 'errors' => $errors, 'props' => $props];
    }
}
