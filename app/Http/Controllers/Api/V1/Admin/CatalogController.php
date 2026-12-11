<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Admin\ComponentController as WebComponentController;
use App\Http\Controllers\Api\V1\ApiController;
use App\Models\AppComponentDefinition;
use App\Support\AppAssetTypes;
use App\Support\DataEndpointRegistry;
use App\Support\LayoutSchema;
use App\Support\NavigationSchema;
use App\Support\ThemeTokenSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Data acuan (hanya baca) untuk klien admin: komponen, endpoint data, ikon, token tema, batas layout. */
class CatalogController extends ApiController
{
    public function components(Request $request): JsonResponse
    {
        $platform = (string) $request->query('platform', '');

        $items = AppComponentDefinition::query()
            ->orderBy('category')
            ->orderBy('key')
            ->get()
            ->filter(fn(AppComponentDefinition $d) => $platform === '' || in_array($platform, $d->platforms ?? [], true))
            ->map(fn(AppComponentDefinition $d) => $this->present($d))
            ->values()
            ->all();

        return $this->ok($items);
    }

    public function component(string $key): JsonResponse
    {
        $definition = AppComponentDefinition::where('key', $key)->first();

        abort_if($definition === null, 404);

        return $this->ok($this->present($definition));
    }

    public function dataEndpoints(): JsonResponse
    {
        return $this->ok(DataEndpointRegistry::all());
    }

    public function meta(): JsonResponse
    {
        return $this->ok([
            'component_categories' => WebComponentController::CATEGORIES,
            'icons'                => NavigationSchema::ICONS,
            'navigation_menus'     => NavigationSchema::MENUS,
            'navigation_targets'   => NavigationSchema::TARGET_TYPES,
            'theme'                => ['colors' => ThemeTokenSchema::COLORS, 'groups' => ThemeTokenSchema::GROUPS],
            'layout'               => [
                'breakpoints' => LayoutSchema::BREAKPOINTS,
                'limits'      => [
                    'depth'    => LayoutSchema::MAX_DEPTH,
                    'nodes'    => LayoutSchema::MAX_NODES,
                    'children' => LayoutSchema::MAX_CHILDREN,
                    'pages'    => LayoutSchema::MAX_PAGES,
                ],
                'style_schema' => LayoutSchema::styleSchema(),
            ],
            'asset_types'          => AppAssetTypes::TYPES,
            'asset_slots'          => AppAssetTypes::SLOTS,
        ]);
    }

    private function present(AppComponentDefinition $d): array
    {
        return [
            'key'               => $d->key,
            'name'              => $d->name,
            'description'       => $d->description,
            'category'          => $d->category,
            'platforms'         => $d->platforms,
            'is_container'      => (bool) $d->is_container,
            'schema_version'    => $d->schema_version,
            'status'            => $d->status->value,
            'properties_schema' => $d->properties_schema,
            'default_config'    => $d->default_config,
        ];
    }
}
