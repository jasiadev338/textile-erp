<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Factory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** One controller for every simple master-data screen, driven by config/masters.php. */
class MasterController extends Controller
{
    public function index(Request $request, string $entity)
    {
        $cfg = $this->config($entity);
        $this->authorizeAction($cfg, 'view');

        $q = $cfg['model']::query();
        if ($term = trim((string) $request->get('q'))) {
            $q->where(function ($w) use ($cfg, $term) {
                foreach ($cfg['search'] ?? [] as $col) {
                    $w->orWhere($col, 'like', "%{$term}%");
                }
            });
        }

        return view('master.index', [
            'entity' => $entity, 'cfg' => $cfg,
            'rows'   => $q->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(string $entity)
    {
        $cfg = $this->config($entity);
        $this->authorizeAction($cfg, 'create');

        $model = new $cfg['model']($cfg['defaults'] ?? []);

        return view('master.form', ['entity' => $entity, 'cfg' => $cfg, 'row' => $model, 'options' => $this->options($cfg)]);
    }

    public function store(Request $request, string $entity)
    {
        $cfg = $this->config($entity);
        $this->authorizeAction($cfg, 'create');

        $data = $this->validated($request, $cfg);
        if ($cfg['company'] ?? false) {
            $data['company_id'] = $this->user()->company_id;
        }
        $cfg['model']::create($data);

        return redirect()->route('masters.index', $entity)->with('success', 'Saved.');
    }

    public function edit(string $entity, int $id)
    {
        $cfg = $this->config($entity);
        $this->authorizeAction($cfg, 'edit');

        return view('master.form', [
            'entity' => $entity, 'cfg' => $cfg, 'row' => $cfg['model']::findOrFail($id), 'options' => $this->options($cfg),
        ]);
    }

    public function update(Request $request, string $entity, int $id)
    {
        $cfg = $this->config($entity);
        $this->authorizeAction($cfg, 'edit');

        $row = $cfg['model']::findOrFail($id);
        $row->update($this->validated($request, $cfg, $row));

        return redirect()->route('masters.index', $entity)->with('success', 'Updated.');
    }

    public function destroy(string $entity, int $id)
    {
        $cfg = $this->config($entity);
        $this->authorizeAction($cfg, 'delete');

        try {
            $cfg['model']::findOrFail($id)->delete();
        } catch (QueryException) {
            return back()->with('error', 'This record is in use and cannot be deleted.');
        }

        return back()->with('success', 'Deleted.');
    }

    // ------------------------------------------------------------------------------------

    protected function config(string $entity): array
    {
        $cfg = config("masters.{$entity}");
        abort_unless($cfg, 404);

        return $cfg;
    }

    /** masterdata.* for most; administration.view / administration.manage for factories & departments. */
    protected function authorizeAction(array $cfg, string $action): void
    {
        $module = $cfg['permission'] ?? 'masterdata';
        $perm = $module === 'administration'
            ? ($action === 'view' ? 'administration.view' : 'administration.manage')
            : "{$module}.{$action}";

        abort_unless($this->user()->hasPermission($perm), 403, 'You do not have permission to do this.');
    }

    protected function validated(Request $request, array $cfg, $row = null): array
    {
        $rules = [];
        foreach ($cfg['fields'] as [$name, , $type, $rule]) {
            $rules[$name] = $rule;
        }

        if ($uniqueCol = $cfg['unique'] ?? null) {
            $table = (new $cfg['model'])->getTable();
            $u = Rule::unique($table, $uniqueCol)->ignore($row?->getKey());
            if ($cfg['company'] ?? false) {
                $u->where('company_id', $this->user()->company_id);
            }
            $rules[$uniqueCol] = array_merge(explode('|', $rules[$uniqueCol]), [$u]);
        }

        $data = $request->validate($rules);

        // unchecked checkboxes are absent from the request
        foreach ($cfg['fields'] as [$name, , $type]) {
            if ($type === 'checkbox') {
                $data[$name] = $request->boolean($name);
            }
        }

        return $data;
    }

    protected function options(array $cfg): array
    {
        $out = [];
        foreach ($cfg['fields'] as $f) {
            if (($f[2] ?? null) !== 'select') {
                continue;
            }
            $src = $f[4] ?? [];
            $out[$f[0]] = is_array($src) ? $src : match ($src) {
                'units'           => Unit::orderBy('name')->pluck('name', 'id')->all(),
                'categories'      => ProductCategory::orderBy('name')->pluck('name', 'id')->all(),
                'factories'       => Factory::orderBy('name')->pluck('name', 'id')->all(),
                'departments'     => Department::orderBy('name')->pluck('name', 'id')->all(),
                'product_types'   => Product::TYPES,
                'factory_types'   => Factory::TYPES,
                'warehouse_types' => ['raw_material' => 'Raw material', 'yarn' => 'Yarn', 'greige' => 'Greige fabric',
                    'chemical' => 'Chemical & dye', 'spare_parts' => 'Spare parts', 'wip' => 'Work in progress',
                    'finished' => 'Finished goods', 'quarantine' => 'Quarantine'],
                default           => [],
            };
        }

        return $out;
    }
}
