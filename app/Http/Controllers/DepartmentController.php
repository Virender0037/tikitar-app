<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DepartmentController extends Controller
{
    public function index()
    {
        // Now we’ll render the table shell; data will load with AJAX
        return view('departments.index');
    }

    public function data(Request $request)
{
    $draw   = (int) $request->input('draw', 1);
    $start  = (int) $request->input('start', 0);
    $length = (int) $request->input('length', 10);

    // Column map: must line up with JS columns (id,name,description,status_html,action_html,created_at)
    $columnsMap = [
        0 => 'id',
        1 => 'name',
        2 => 'description',
        3 => 'status',
        4 => 'id',          // actions is not sortable; fall back to id
        5 => 'created_at',
    ];

    $query = $this->baseQuery();

    $recordsTotal = (clone $query)->count();
    $searchValue = trim((string) $request->input('search.value', ''));
    if ($searchValue !== '') {
        $query->where(function ($q) use ($searchValue) {
            $q->where('name', 'like', "%{$searchValue}%")
              ->orWhere('description', 'like', "%{$searchValue}%")
              ->orWhere('status', 'like', "%{$searchValue}%");
        });
    }

    $recordsFiltered = (clone $query)->count();

    $rows = (clone $query)
        ->orderBy('name', 'asc')
        ->skip($start)
        ->take($length)
        ->get();

    $data = [];
    foreach ($rows as $d) {
        $statusClasses = $d->status === 'active'
            ? 'bg-green-200 text-green-800'
            : 'bg-red-200 text-red-800';

        $editUrl   = route('departments.edit', $d->id);
        $deleteUrl = route('departments.destroy', $d->id);
        $csrf  = csrf_field();
        $method = method_field('DELETE');

        $actions = <<<HTML
<div class="flex justify-end space-x-2">
  <a href="{$editUrl}" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-indigo-600 text-white hover:bg-indigo-700">Edit</a>
  <form action="{$deleteUrl}" method="POST" onsubmit="return confirm('Are you sure you want to delete this department?')">
    {$csrf}
    {$method}
    <button type="submit" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-red-600 text-white hover:bg-red-700">Delete</button>
  </form>
</div>
HTML;

        $data[] = [
            'id'          => $d->id,
            'name'        => e($d->name),
            // Fully qualify Str in case the import is still missing
            'description' => \Illuminate\Support\Str::limit((string) $d->description, 50),
            'status_html' => '<span class="px-2 py-1 text-xs rounded-full '.$statusClasses.'">'.e(ucfirst($d->status)).'</span>',
            'action_html' => $actions,
            'created_at'  => optional($d->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    return response()->json([
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data'            => $data,
    ]);
}


    public function export(Request $request): StreamedResponse
    {
        $query = $this->baseQuery();
        $filename = 'departments-'.now()->format('Ymd-His').'.csv';
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $columns = ['#', 'Name', 'Description', 'Status', 'Created At'];

        return response()->stream(function () use ($query, $columns) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM
            fputcsv($out, $columns);
            $i = 0;

            $query->orderBy('created_at', 'desc')->chunk(500, function ($rows) use (&$i, $out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        ++$i,
                        $row->name,
                        $row->description,
                        $row->status,
                        optional($row->created_at)->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($out);
        }, 200, $headers);
    }

    // ----- EXISTING CRUD -----
    public function create()
    {
        $companies = Company::all();
        return view('departments.form', compact('companies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);
		$validated['description'] = $validated['description'] ?? $validated['name'];
        $validated['company_id'] = auth()->user()->company_id;
        Department::create($validated);

        return redirect()->route('departments.index')->with('success', 'Department created successfully.');
    }

    public function show(Department $department)
    {
        return view('departments.show', compact('department'));
    }

    public function edit(Department $department)
    {
        $companies = Company::all();
        return view('departments.form', compact('department', 'companies'));
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);
		$validated['description'] = $validated['description'] ?? $validated['name'];
        $validated['company_id'] = auth()->user()->company_id;
        $department->update($validated);

        return redirect()->route('departments.index')->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department)
    {
        $department->delete();
        return redirect()->route('departments.index')->with('success', 'Department deleted successfully.');
    }

    // ----- helpers -----
    private function baseQuery()
    {
        $user = auth()->user();
        if ($user->role === 'admin' && $user->designation === 'System Administrator') {
            return Department::query();
        }
        return Department::where('company_id', $user->company_id);
    }

}
