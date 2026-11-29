<?php

namespace App\Http\Requests\Admin;

use App\Support\NavigationSchema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateNavigationMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:120'],
            'status'          => ['required', Rule::in(['active', 'inactive'])],
            'lock'            => ['required', 'string'],
            'items'           => ['required', 'array', 'min:1', 'max:60'],
            'items.*.id'      => ['nullable', 'string', 'regex:' . NavigationSchema::ID_REGEX],
            'items.*.label'   => ['required', 'string', 'max:40', 'not_regex:/[<>]/'],
            'items.*.icon'    => ['nullable', Rule::in(array_keys(NavigationSchema::ICONS))],
            'items.*.type'    => ['required', Rule::in(array_keys(NavigationSchema::TARGET_TYPES))],
            'items.*.value'   => ['nullable', 'string', 'max:255'],
            'items.*.level'   => ['required', Rule::in(['0', '1'])],
            'items.*.visible' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*.label.not_regex' => 'Label tidak boleh mengandung tanda < atau >.',
            'items.*.id.regex'        => 'ID item tidak valid.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $menu = $this->route('navigationMenu');
            $def  = NavigationSchema::MENUS[$menu->key] ?? null;

            if ($def === null) {
                $v->errors()->add('items', 'Jenis menu tidak dikenal.');

                return;
            }

            $input = $this->input('items');
            $keys  = array_keys($input);
            $total = count($input);
            $top   = 0;
            $ids   = [];

            if ($total > $def['max_items']) {
                $v->errors()->add('items', "Jumlah item maksimal {$def['max_items']} untuk {$def['label']}.");
            }

            foreach ($keys as $n => $k) {
                $row   = $input[$k];
                $level = (int) $row['level'];
                $type  = $row['type'];
                $value = trim((string) ($row['value'] ?? ''));
                $next  = isset($keys[$n + 1]) ? (int) $input[$keys[$n + 1]]['level'] : null;
                $hasChildren = $next === 1;

                if ($level === 0) {
                    $top++;
                }

                if ($n === 0 && $level !== 0) {
                    $v->errors()->add("items.$k.level", 'Item pertama harus berlevel Utama.');
                }

                if ($level === 1 && $def['max_depth'] < 2) {
                    $v->errors()->add("items.$k.level", "{$def['label']} tidak mendukung sub-menu.");
                }

                if ($def['icon_required'] && trim((string) ($row['icon'] ?? '')) === '') {
                    $v->errors()->add("items.$k.icon", "Ikon wajib diisi untuk {$def['label']}.");
                }

                if ($type === 'page') {
                    if ($value === '' || ! preg_match(NavigationSchema::PAGE_KEY_REGEX, $value) || strlen($value) > 64) {
                        $v->errors()->add("items.$k.value", 'Page key hanya huruf kecil, angka, - dan _ (maks. 64 karakter).');
                    }
                } elseif ($type === 'url') {
                    if (! str_starts_with($value, 'https://') || ! filter_var($value, FILTER_VALIDATE_URL)) {
                        $v->errors()->add("items.$k.value", 'Tautan harus berupa URL yang diawali https://');
                    }
                } else { // none
                    if ($level === 1) {
                        $v->errors()->add("items.$k.type", 'Sub-menu harus memiliki tujuan (halaman atau tautan).');
                    } elseif (! $hasChildren) {
                        $v->errors()->add("items.$k.type", 'Item tanpa tujuan harus memiliki sub-menu di bawahnya.');
                    }

                    if ($value !== '') {
                        $v->errors()->add("items.$k.value", 'Kolom tujuan dikosongkan untuk jenis Grup.');
                    }
                }

                $id = trim((string) ($row['id'] ?? ''));
                if ($id !== '') {
                    if (isset($ids[$id])) {
                        $v->errors()->add("items.$k.id", 'ID item duplikat.');
                    }
                    $ids[$id] = true;
                }
            }

            if ($top < $def['min_items']) {
                $v->errors()->add('items', "Minimal {$def['min_items']} item Utama untuk {$def['label']}.");
            }
        });
    }
}
