<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Company;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryController extends Controller
{
    /** List page now renders the shell; rows are loaded via AJAX */
    public function index()
    {
        return view('categories.index');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->baseQuery();
        $filename = 'categories-'.now()->format('Ymd-His').'.csv';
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

    public function data(Request $request)
    {
        $draw   = (int) $request->input('draw', 1);
        $start  = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        // Base query
        $query = $this->baseQuery();

        $recordsTotal = (clone $query)->count();

        // Global search
        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(function ($q) use ($searchValue) {
                $q->where('name', 'like', "%{$searchValue}%")
                ->orWhere('description', 'like', "%{$searchValue}%")
                ->orWhere('status', 'like', "%{$searchValue}%");
            });
        }

        $recordsFiltered = (clone $query)->count();

        // ✅ Always alphabetical by name (ignore DataTables ordering)
        $orderCol = 'name';
        $orderDir = 'asc';

        $rows = (clone $query)
            ->orderBy($orderCol, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $data = [];
        foreach ($rows as $c) {
            $statusClasses = $c->status === 'active'
                ? 'bg-green-200 text-green-800'
                : 'bg-red-200 text-red-800';

            $editUrl   = route('categories.edit', $c->id);
            $deleteUrl = route('categories.destroy', $c->id);
            $csrf   = csrf_field();
            $method = method_field('DELETE');

            $actions = <<<HTML
    <div class="flex justify-end space-x-2">
    <a href="{$editUrl}" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-indigo-600 text-white hover:bg-indigo-700">Edit</a>
    <form action="{$deleteUrl}" method="POST" onsubmit="return confirm('Are you sure you want to delete this category?')">
        {$csrf}
        {$method}
        <button type="submit" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-red-600 text-white hover:bg-red-700">Delete</button>
    </form>
    </div>
    HTML;

            $data[] = [
                'id'          => $c->id,
                'name'        => e($c->name),
                'description' => \Illuminate\Support\Str::limit((string) $c->description, 50),
                'status_html' => '<span class="px-2 py-1 text-xs rounded-full '.$statusClasses.'">'.e(ucfirst($c->status)).'</span>',
                'action_html' => $actions,
                'created_at'  => optional($c->created_at)->format('Y-m-d H:i:s'),
            ];
        }

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    // -------- Your existing CRUD (kept) --------

    public function create()
    {
        $companies = Company::all();
        return view('categories.form', compact('companies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'required|in:active,inactive',
        ]);
		$validated['description'] = $validated['description'] ?? $validated['name'];
        $validated['company_id'] = auth()->user()->company_id;
        Category::create($validated);

        return redirect()->route('categories.index')->with('success', 'Category created successfully.');
    }

    public function show(Category $category)
    {
        return view('categories.show', compact('category'));
    }

    public function edit(Category $category)
    {
        $companies = Company::all();
        return view('categories.form', compact('category', 'companies'));
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'required|in:active,inactive',
        ]);
		$validated['description'] = $validated['description'] ?? $validated['name'];
        $validated['company_id'] = auth()->user()->company_id;
        $category->update($validated);

        return redirect()->route('categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        $category->delete();
        return redirect()->route('categories.index')->with('success', 'Category deleted successfully.');
    }

    // -------- helpers (same restriction semantics) --------

    private function baseQuery()
    {
        $user = auth()->user();

        if ($user->role === 'admin' && $user->designation === 'System Administrator') {
            return Category::query();
        }
        return Category::where('company_id', $user->company_id);
    }
}
