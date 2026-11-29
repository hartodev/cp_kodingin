<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Models\AppNavigationMenu;
use App\Models\Application;
use App\Support\NavigationSchema;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NavigationService
{
    public function create(Application $application, string $key, string $name, string $status): AppNavigationMenu
    {
        $def = NavigationSchema::MENUS[$key];

        return DB::transaction(function () use ($application, $key, $name, $status, $def) {
            $menu = $application->navigationMenus()->create([
                'platform' => $def['platform'],
                'key'      => $key,
                'name'     => $name,
                'status'   => $status,
                'items'    => $this->buildTree(NavigationSchema::defaultRows($key)),
            ]);

            $this->markChanged($application, $def['platform']);

            return $menu;
        });
    }

    /** Kunci pengaman edit bersamaan. Berubah jika nama, status, atau item berubah. */
    public function lockFor(AppNavigationMenu $menu): string
    {
        return sha1(json_encode([$menu->name, $menu->status->value, $menu->items]));
    }

    public function update(AppNavigationMenu $menu, string $name, string $status, array $rows, string $lock): AppNavigationMenu
    {
        return DB::transaction(function () use ($menu, $name, $status, $rows, $lock) {
            $fresh = AppNavigationMenu::whereKey($menu->id)->lockForUpdate()->firstOrFail();

            if (! hash_equals($this->lockFor($fresh), $lock)) {
                throw new DomainException(
                    'Menu ini sudah diubah oleh orang lain atau halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                );
            }

            $fresh->update([
                'name'   => $name,
                'status' => $status,
                'items'  => $this->buildTree($rows),
            ]);

            $this->markChanged($fresh->application, $fresh->platform->value);

            return $fresh;
        });
    }

    public function delete(AppNavigationMenu $menu): void
    {
        $application = $menu->application;
        $platform    = $menu->platform->value;

        $menu->delete();

        $this->markChanged($application, $platform);
    }

    /**
     * Baris datar (level 0 = utama, level 1 = sub-menu dari baris level 0 di atasnya)
     * menjadi pohon JSON. ID kosong dibuatkan otomatis dan dijaga unik.
     */
    public function buildTree(array $rows): array
    {
        $usedIds = [];
        foreach ($rows as $row) {
            if (! empty($row['id'])) {
                $usedIds[] = $row['id'];
            }
        }

        $tree    = [];
        $current = null;

        foreach ($rows as $row) {
            $item = $this->toItem($row, $usedIds);

            if ((int) $row['level'] === 0) {
                $tree[]  = $item;
                $current = array_key_last($tree);
            } else {
                $tree[$current]['children'][] = $item;
            }
        }

        return $tree;
    }

    /** Pohon JSON menjadi baris datar untuk form edit. */
    public function flatten(array $tree): array
    {
        $rows = [];

        foreach ($tree as $item) {
            $rows[] = $this->toRow($item, 0);

            foreach ($item['children'] ?? [] as $child) {
                $rows[] = $this->toRow($child, 1);
            }
        }

        return $rows;
    }

    public function countItems(array $tree): int
    {
        $total = 0;

        foreach ($tree as $item) {
            $total += 1 + count($item['children'] ?? []);
        }

        return $total;
    }

    private function toItem(array $row, array &$usedIds): array
    {
        $id = $row['id'] ?? '';

        if ($id === '' || $id === null) {
            do {
                $id = 'nav_' . Str::lower(Str::random(8));
            } while (in_array($id, $usedIds, true));

            $usedIds[] = $id;
        }

        $type = $row['type'];

        return [
            'id'       => $id,
            'label'    => trim($row['label']),
            'icon'     => ($row['icon'] ?? '') !== '' ? $row['icon'] : null,
            'target'   => [
                'type'  => $type,
                'value' => $type === 'none' ? null : trim((string) $row['value']),
            ],
            'visible'  => filter_var($row['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'children' => [],
        ];
    }

    private function toRow(array $item, int $level): array
    {
        return [
            'id'      => $item['id'] ?? '',
            'label'   => $item['label'] ?? '',
            'icon'    => $item['icon'] ?? '',
            'type'    => $item['target']['type'] ?? 'page',
            'value'   => $item['target']['value'] ?? '',
            'visible' => (bool) ($item['visible'] ?? true),
            'level'   => $level,
        ];
    }

    /** Tandai belum dipublikasikan pada platform yang terdampak. */
    private function markChanged(Application $application, string $platform): void
    {
        $application->platformConfigs()
            ->where('platform', $platform)
            ->update(['has_unpublished_changes' => true]);
    }
}
