<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    /** List view shell; rows load via AJAX */
    public function index()
    {   
        $this->authorize('viewAny', Client::class);
        return view('clients.index');
    }

    public function data(Request $request)
    {
        $this->authorize('viewAny', Client::class);

        $draw   = (int) $request->input('draw', 1);
        $start  = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        // 0:id, 1:name, 2:category_name, 3:locations_count, 4:action, 5:created_at(hidden)
        $columnsMap = [
            0 => 'id',
            1 => 'name',
            2 => 'category_name',
            3 => 'locations_count',
			4 => 'owner', 
            5 => 'id',
            6 => 'created_at',
        ];

        $query = $this->baseQuery()
            ->with(['category', 'user'])
            ->withCount('locations');

        $recordsTotal = (clone $query)->count();

        // Date filter (created_at)
        [$startAt, $endAt] = $this->parseDateRange($request);
        if ($startAt && $endAt) {
            $query->whereBetween('clients.created_at', [$startAt, $endAt]);
        }

        // Global search
        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(function ($q) use ($searchValue) {
                $q->where('name', 'like', "%{$searchValue}%")
                  ->orWhereHas('category', function ($cq) use ($searchValue) {
                      $cq->where('name', 'like', "%{$searchValue}%");
                  });
            });
        }

        $recordsFiltered = (clone $query)->count();

        // Ordering
        $orderIndex = (int) $request->input('order.0.column', 6);
        $orderDir   = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderCol   = $columnsMap[$orderIndex] ?? 'created_at';

        if ($orderCol === 'locations_count') {
            $query->orderBy('locations_count', $orderDir);
        } elseif ($orderCol === 'category_name') {
            $query->orderBy('name', $orderDir);
        } elseif ($orderCol === 'owner') {
			$query->leftJoin('users', 'clients.user_id', '=', 'users.id')
				->orderBy('users.name', $orderDir)
				->addSelect('clients.*');
		}
		 else {
            $query->orderBy($orderCol, $orderDir);
        }

        $rows = (clone $query)
            ->skip($start)
            ->take($length)
            ->get();

        $data = [];
        foreach ($rows as $c) {
            $viewUrl      = route('clients.show', $c->id);
            $locationsUrl = route('clients.locations.index', $c->id);
            $editUrl      = route('clients.edit', $c->id);
            $deleteUrl    = route('clients.destroy', $c->id);
            $csrf         = csrf_field();
            $method       = method_field('DELETE');
            $showDelete = auth()->user()->role === 'admin' 
              && auth()->user()->id === 1;
            $deleteBtn = $showDelete ? <<<HTML
<form action="{$deleteUrl}" method="POST" onsubmit="return confirm('Are you sure you want to delete this client? This will also delete all associated locations.')">
  {$csrf}
  {$method}
  <button type="submit" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-red-600 text-white hover:bg-red-700">Delete</button>
</form>
HTML : '';
$actions = <<<HTML
<div class="flex justify-end space-x-2">
  <a href="{$viewUrl}" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-gray-600 text-white hover:bg-gray-700">View</a>
  <a href="{$locationsUrl}" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-indigo-600 text-white hover:bg-emerald-700">Locations</a>
  <a href="{$editUrl}" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-indigo-600 text-white hover:bg-indigo-700">Edit</a>
  {$deleteBtn}
</div>
HTML;

            $data[] = [
                'id'               => $c->id,
                'name'             => e($c->name),
                'category_name'    => e(optional($c->category)->name),
                'locations_count'  => (int) $c->locations_count,
				'owner'            => e(optional($c->user)->name), 
                'action_html'      => $actions,
                'created_at'       => optional($c->created_at)->format('Y-m-d H:i:s'),
            ];
        }

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /** CSV export, same scoping + filters */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Client::class);

        $query = $this->baseQuery()
            ->with(['category'])
            ->withCount('locations');

        [$startAt, $endAt] = $this->parseDateRange($request);
        if ($startAt && $endAt) {
            $query->whereBetween('created_at', [$startAt, $endAt]);
        }

        $filename = 'clients-'.now()->format('Ymd-His').'.csv';
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $columns = ['#', 'Client Name', 'Category', 'Total Locations', 'Created At'];

        return response()->stream(function () use ($query, $columns) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, $columns);
            $i = 0;

            $query->orderBy('created_at', 'desc')->chunk(500, function ($rows) use (&$i, $out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        ++$i,
                        $row->name,
                        optional($row->category)->name,
                        (int) $row->locations_count,
                        optional($row->created_at)->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($out);
        }, 200, $headers);
    }

    // ----------------- Your existing CRUD (unchanged) -----------------

    public function create()
    {
        $this->authorize('create', Client::class);
        if (in_array(auth()->user()->role, ['account', 'sales', 'sales_manager', 'admin'])) {
            $categories = Category::where('company_id', auth()->user()->company_id)->get();
        } else {
            $categories = Category::all();
        }
        return view('clients.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $this->authorize('create', Client::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'contact_person' => 'required|string|max:255',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => 'required|string|max:255',
            'branch_name' => 'required|string|max:255',
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'country' => 'required|string|max:255',
        ]);

        $client = Client::create([
            'name' => $validated['name'],
            'user_id' => $user->id,
            'company_id' => $user->company_id ?? null,
            'category_id' => $validated['category_id']
        ]);

        $client->locations()->create([
            'branch_name' => $validated['branch_name'],
            'address_line1' => $validated['address_line1'],
            'address_line2' => $validated['address_line2'] ?? null,
            'city' => $validated['city'],
            'state' => $validated['state'],
            'country' => $validated['country'],
            'contact_person' => $validated['contact_person'],
            'contact_email' => $validated['contact_email'],
            'contact_phone' => $validated['contact_phone']
        ]);

        return redirect()->route('clients.index')->with('success', 'Client created successfully.');
    }

    public function show(Client $client)
    {
        $this->authorize('view', $client);
        $client->load(['category', 'locations', 'meetings']);
        return view('clients.show', compact('client'));
    }

    public function edit(Client $client)
    {
        $this->authorize('update', $client);
        $user = auth()->user();
        if (
            in_array($user->role, ['account', 'sales', 'sales_manager', 'admin']) &&
            $user->designation !== 'System Administrator'
        ) {
            $categories = Category::where('company_id', $user->company_id)
                ->where('status', 'active')
                ->get();
        } else {
            $categories = Category::where('status', 'active')->get(); // optional: also filter active here
        }
        $client->load('locations');
        return view('clients.edit', compact('client', 'categories'));
    }

    public function update(Request $request, Client $client)
    {
        $this->authorize('update', $client);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|exists:categories,id',
            'contact_person' => 'sometimes|required|string|max:255',
            'contact_email' => 'sometimes|required|email|max:255',
            'contact_phone' => 'sometimes|required|string|max:255',
            'branch_name' => 'sometimes|required|string|max:255',
            'address_line1' => 'sometimes|required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'sometimes|required|string|max:255',
            'state' => 'sometimes|required|string|max:255',
            'zip' => 'nullable|string|max:255',
            'country' => 'sometimes|required|string|max:255',
        ]);

        $client->update(Arr::only($validated, ['name', 'category_id']));

        $locationData = array_merge(
            [
                'user_id' => auth()->id(),
                'company_id' => auth()->user()->company_id ?? null,
                'client_id' => $client->id,
            ],
            Arr::only($validated, [
                'contact_person', 'contact_email', 'contact_phone',
                'branch_name', 'address_line1', 'address_line2',
                'city', 'state', 'zip', 'country'
            ])
        );

        $location = $client->locations()->first();
        if ($location) {
            $location->update($locationData);
        } else {
            $client->locations()->create($locationData);
        }

        return redirect()->route('clients.index')->with('success', 'Client updated successfully.');
    }

    public function destroy(Client $client)
    {   
        $this->authorize('delete', $client);
        $client->delete();
        return redirect()->route('clients.index')->with('success', 'Client deleted successfully.');
    }

    // ----------------- helpers: UPDATED SCOPING -----------------

    private function baseQuery()
    {
        $user = auth()->user();

        // ✅ 1) Admin + System Administrator => ALL clients
        if ($user->role === 'admin' && $user->designation === 'System Administrator') {
            return Client::query();
        }

        // ✅ 2) Admin but NOT System Administrator => clients of same company
        if ($user->role === 'admin' && $user->designation !== 'System Administrator') {
            return Client::where('company_id', $user->company_id);
        }

        // ✅ 3) Everyone else => only their own clients
        return Client::where('user_id', $user->id);
    }

    private function parseDateRange(Request $request): array
    {
        $start = $request->input('start_date');
        $end   = $request->input('end_date');
        if (empty($start) || empty($end)) return [null, null];

        try {
            $startAt = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $start)->startOfDay();
            $endAt   = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $end)->endOfDay();
            return [$startAt, $endAt];
        } catch (\Throwable $e) {
            return [null, null];
        }
    }
}
