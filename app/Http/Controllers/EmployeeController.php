<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Department;
use App\Models\Company;
use App\Models\Meeting;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\EmployeeCredentials;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    /**
     * Listing shell — rows load via /employees/data (server-side DataTables).
     * Restrictions are applied in baseQuery() (used by data()/export()).
     */
    public function index()
    {
        return view('employees.index');
    }

    /**
     * DataTables server-side endpoint (no extra packages).
     * Restrictions preserved:
     *  - Exclude users with role = 'admin'
     *  - If current user's designation !== 'System Administrator', scope by company_id
     * Meeting count uses selected date range (defaults to THIS MONTH).
     */
    public function data(Request $request)
    {
        try {
            $draw   = (int) $request->input('draw', 1);
            $start  = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);

            // DT column map (EmployeeID, Name, Dept, Desig, Role, MeetingCount, Actions, created_at[hidden])
            $columnsMap = [
                0 => 'employee_id',
                1 => 'name',
                2 => 'department',     // sort by users.name as a stable fallback
                3 => 'designation',
                4 => 'role',
                5 => 'meeting_count',  // sortable via withCount
                6 => 'id',
                7 => 'created_at',
            ];

            // Date range for meeting_count
            [$from, $to] = $this->parseDateRange($request);

            // Base query with restrictions + meeting_count and department
            $base = $this->baseQuery($from, $to)
                ->with('department')
                ->addSelect(
                    'users.id',
                    'users.employee_id',
                    'users.name',
                    'users.designation',
                    'users.role',
                    'users.created_at'
                );

            $recordsTotal = (clone $base)->count();

            // Global search (also allow department name)
            if ($search = trim((string) $request->input('search.value', ''))) {
                $base->where(function ($q) use ($search) {
                    $q->where('users.employee_id', 'like', "%{$search}%")
                      ->orWhere('users.name', 'like', "%{$search}%")
                      ->orWhere('users.designation', 'like', "%{$search}%")
                      ->orWhere('users.role', 'like', "%{$search}%")
                      ->orWhereHas('department', function ($dq) use ($search) {
                          $dq->where('name', 'like', "%{$search}%");
                      });
                });
            }

            $recordsFiltered = (clone $base)->count();

            // Ordering
            $orderIndex = (int) $request->input('order.0.column', 7);
            $orderDir   = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
            $orderCol   = $columnsMap[$orderIndex] ?? 'created_at';

            if ($orderCol === 'meeting_count') {
                $base->orderBy('meeting_count', $orderDir);
            } elseif ($orderCol === 'department') {
                // no join; use a stable fallback
                $base->orderBy('users.name', $orderDir);
            } else {
                $base->orderBy("users.{$orderCol}", $orderDir);
            }

            $rows = (clone $base)->skip($start)->take($length)->get();

            // Build response rows
            $data = [];
			$isSuperAdmin = auth('superadmin')->check();
            $routePrefix  = $isSuperAdmin ? 'admin.' : '';
            foreach ($rows as $u) {
                $btns = [];

                if (Route::has($routePrefix.'employees.edit')) {
                    $btns[] = '<a href="'.e(route($routePrefix.'employees.edit', $u->id)).'" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-indigo-600 text-white hover:bg-indigo-700">Edit</a>';
                }
                if (!$isSuperAdmin && Route::has($routePrefix.'employees.client-meetings')) {
                    $btns[] = '<a href="'.e(route($routePrefix.'employees.client-meetings', $u->id)).'" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-indigo-600 text-white hover:bg-emerald-700">View Clients</a>';
                }
                if (!$isSuperAdmin && Route::has($routePrefix.'employees.meetings')) {
                    $btns[] = '<a href="'.e(route($routePrefix.'employees.meetings', $u->id)).'" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-gray-700 text-white hover:bg-gray-800">View Meetings</a>';
                }
                if (!$isSuperAdmin && Route::has($routePrefix.'employees.teams')) {
                    $btns[] = '<a href="'.e(route($routePrefix.'employees.teams', $u->id)).'" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-indigo-600 text-white hover:bg-sky-700">View Teams</a>';
                }
                if (Route::has($routePrefix.'employees.destroy')) {
                    $csrf   = csrf_field();
                    $method = method_field('DELETE');
                    $btns[] = <<<HTML
                <form action="{$this->safeUrl($routePrefix.'employees.destroy', $u->id)}" method="POST" onsubmit="return confirm('Are you sure you want to delete this employee?')">
                {$csrf}{$method}
                <button type="submit" class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-md bg-red-600 text-white hover:bg-red-700">Delete</button>
                </form>
                HTML;
                }

                $actions   = '<div class="flex justify-end flex-wrap gap-2">'.implode("\n", $btns).'</div>';
                $roleBadge = '<span class="px-2 py-1 text-xs rounded-full bg-blue-200 text-blue-800">'.e(ucfirst(str_replace('_',' ',$u->role))).'</span>';

                $data[] = [
                    'employee_id'   => e($u->employee_id),
                    'name'          => e($u->name),
                    'department'    => e(optional($u->department)->name ?? 'N/A'),
                    'designation'   => e($u->designation),
                    'role_badge'    => $roleBadge,
                    'meeting_count' => (int) ($u->meeting_count ?? 0),
                    'action_html'   => $actions,
                    'created_at'    => optional($u->created_at)->format('Y-m-d H:i:s'),
                ];
            }

            return response()->json([
                'draw'            => $draw,
                'recordsTotal'    => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data'            => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('employees.data failed', [
                'user_id' => optional(auth()->user())->id,
                'company' => optional(auth()->user())->company_id,
                'msg'     => $e->getMessage(),
            ]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * CSV export with same restrictions + date range.
     */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->parseDateRange($request);

        $query = $this->baseQuery($from, $to)
            ->with('department')
            ->addSelect(
                'users.id',
                'users.employee_id',
                'users.name',
                'users.designation',
                'users.role',
                'users.created_at'
            )
            ->orderBy('users.created_at', 'desc');

        $filename = 'employees-'.now()->format('Ymd-His').'.csv';
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $columns = ['Employee ID','Name','Department','Designation','Role','Meeting Count','Created At'];

        return response()->stream(function () use ($query, $columns) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
            fputcsv($out, $columns);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $u) {
                    fputcsv($out, [
                        $u->employee_id,
                        $u->name,
                        optional($u->department)->name ?? 'N/A',
                        $u->designation,
                        $u->role,
                        (int) ($u->meeting_count ?? 0),
                        optional($u->created_at)->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($out);
        }, 200, $headers);
    }

    // ======================= ORIGINAL PAGES (kept intact) =======================

    public function clients(User $employee)
    {
        $clients = Client::whereHas('meetings', function($query) use ($employee) {
                $query->where('user_id', $employee->id);
            })
            ->with(['category', 'locations'])
            ->withCount(['meetings' => function($query) use ($employee) {
                $query->where('user_id', $employee->id);
            }])
            ->latest()
            ->paginate(10);

        return view('employees.clients', compact('employee', 'clients'));
    }

    public function clientMeetings(User $employee, Client $client)
    {
        $meetings = Meeting::where('user_id', $employee->id)
            ->where('client_id', $client->id)
            ->latest()
            ->paginate(10);

        return view('employees.clientmeetings', compact('employee', 'client', 'meetings'));
    }

    public function create()
    {	
		$authUser = auth()->user();
    	$selectedCompanyId = $authUser->company_id;
        $departments = Department::where('status', 'active')
                ->where('company_id', $authUser->company_id)
                ->get();
        $company = Company::all();
        if ($authUser->role === 'admin' && $authUser->designation === 'System Administrator') {
			$employees = User::query()
				->orderBy('first_name')
				->orderBy('last_name')
				->get();
		} 
		// Otherwise show only same-company employees
		else {
			$employees = User::query()
				->where('company_id', $authUser->company_id)
				->orderBy('first_name')
				->orderBy('last_name')
				->get();
		}
        return view('employees.form', compact('departments', 'employees', 'company'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|string|unique:users',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'designation' => 'required|string|max:255',
            'mobile' => 'required|string|max:20',
            'department_id' => 'required|exists:departments,id',
            'reporting_to' => 'nullable|exists:users,id',
            'role' => 'required|in:admin,sales_manager,sales,account',
            'web_meeting_form' => 'required|in:yes,no',
            'address_line1' => 'nullable|string',
            'address_line2' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'country' => 'nullable|string',
            'zip' => 'nullable|string',
            'location_interval' => 'required|in:15min,30min,60min,120min',
            'assign_forms' => 'nullable|array',
            'meeting_target' => 'required|integer|min:0',
            'calling_target' => 'required|integer|min:0',
            'target_completion' => 'required|integer|min:0|max:100',
            'bonus_metric' => 'required|integer|min:0|max:100',
            'web_access' => 'required|in:yes,no',
            'email_reports' => 'nullable|array',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'password' => 'required|string|min:6'
        ]);

        $authUser = auth()->user();
        $validated['company_id'] = $authUser->company_id;
        $plainPassword = $validated['password'];
        $validated['password'] = Hash::make($plainPassword);
        $validated['password_plain'] = base64_encode($plainPassword);
        $validated['name'] = $validated['first_name'] . ' ' . $validated['last_name'];

        if ($request->hasFile('profile_image')) {
            $path = $request->file('profile_image')->store('profile_images', 'public');
            $validated['profile_image'] = $path;
        }

        $user = User::create($validated);

        if ($request->has('send_email')) {
            Mail::to($user->email)->send(new EmployeeCredentials($user, $plainPassword));
        }

        return redirect()->route(auth('superadmin')->check() ? 'admin.employees.index' : 'employees.index')
    ->with('success', 'Employee created successfully.');
    }

    public function show(User $employee)
    {
        return view('employees.show', compact('employee'));
    }

    public function edit(User $employee)
    {   
        $selectedCompanyId = old('company_id', $employee->company_id ?? auth()->user()->company_id);
        $departments = Department::where('status', 'active')
                        ->where('company_id', $selectedCompanyId)
                        ->get();
        $company = Company::where('id', '!=', $employee->id)->get();
        $employees = User::query()
            ->where('company_id', $selectedCompanyId)
            ->where('id', '!=', $employee->id)
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        return view('employees.form', compact('employee', 'departments', 'employees', 'company'));
    }

    public function update(Request $request, User $employee)
    {
        // Who is editing?
        $editorIsAdmin = auth()->user()->role === 'admin';

        // Base rules (always editable)
        $rules = [
            'first_name'        => 'required|string|max:255',
            'last_name'         => 'required|string|max:255',
            'designation'       => 'required|string|max:255',
            'mobile'            => 'required|string|max:20',
            'department_id'     => 'required|exists:departments,id',
            'address_line1'     => 'nullable|string',
            'address_line2'     => 'nullable|string',
            'city'              => 'nullable|string',
            'state'             => 'nullable|string',
            'country'           => 'nullable|string',
            'zip'               => 'nullable|string',
            'meeting_target'    => 'required|integer|min:0',
            'calling_target'    => 'required|integer|min:0',
            'target_completion' => 'required|integer|min:0|max:100',
            'bonus_metric'      => 'required|integer|min:0|max:100',
            'email_reports'     => 'nullable|array',
            'profile_image'     => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'password'          => 'nullable|string|min:6',
        ];

        // Admins can also change these
        if ($editorIsAdmin) {
            $rules = array_merge($rules, [
                'employee_id'       => ['required','string', Rule::unique('users','employee_id')->ignore($employee->id)],
                'reporting_to'      => ['nullable','exists:users,id'],
                'role'              => ['required','in:admin,sales_manager,sales,account'],
                'company_id'        => ['nullable','exists:companies,id'],
                'web_meeting_form'  => ['required','in:yes,no'],
                'location_interval' => ['required','in:15min,30min,60min,120min'],
                'assign_forms'      => ['nullable','array'],
                'web_access'        => ['required','in:yes,no'],
                'email'             => ['required','string','email','max:255', Rule::unique('users','email')->ignore($employee->id)],
            ]);
        }

        $validated = $request->validate($rules);

        if (empty($validated['company_id'])) {
            $validated['company_id'] = $employee->company_id;
        }

        // Compose full name
        $validated['name'] = trim(($validated['first_name'] ?? $employee->first_name) . ' ' . ($validated['last_name'] ?? $employee->last_name));

        // Build payload (allowed keys only)
        $payload = Arr::only($validated, [
            'first_name','last_name','name','designation','mobile','department_id',
            'address_line1','address_line2','city','state','country','zip',
            'meeting_target','calling_target','target_completion','bonus_metric','email_reports',
        ]);

        if ($editorIsAdmin) {
            $payload = array_merge($payload, Arr::only($validated, [
                'employee_id','reporting_to','role','company_id',
                'web_meeting_form','location_interval','assign_forms','web_access','email',
            ]));
        }

        // Update password if provided
        if (!empty($validated['password'])) {
            $plain = $validated['password'];
            $payload['password'] = Hash::make($plain);
            $payload['password_plain'] = base64_encode($plain);
        }

        // Profile image upload
        if ($request->hasFile('profile_image')) {
            if ($employee->profile_image && Storage::disk('public')->exists($employee->profile_image)) {
                Storage::disk('public')->delete($employee->profile_image);
            }
            $payload['profile_image'] = $request->file('profile_image')->store('profile_images', 'public');
        }

        $employee->update($payload);
		return redirect()->route(auth('superadmin')->check() ? 'admin.employees.index' : 'employees.index')
    ->with('success', 'Employee updated successfully.');
    }

   public function meetings(Request $request, $id)
{	
	$employee = User::findOrFail($id);
    $query = Meeting::with(['client', 'clientcontact'])->where('user_id', $id);

    if ($request->has('daterange') && !empty($request->daterange)) {
        $dates = explode(' - ', $request->daterange);
        if (count($dates) === 2) {
            $startDate = Carbon::createFromFormat('m/d/Y', trim($dates[0]))->startOfDay();
            $endDate   = Carbon::createFromFormat('m/d/Y', trim($dates[1]))->endOfDay();
            $query->whereBetween('meeting_date', [$startDate, $endDate]);
        }
    }

    $meetings = $query->latest()->paginate(10);

    // 👇 add this:
    $employeeId = (int) $id;
	return view('meetings.index', [
        'meetings'     => $meetings,
        'employeeId'   => $employee->id,
        'employeeName' => $employee->name,  // 👈 ADD THIS
    ]);
}


    public function destroy(User $employee)
    {
        if ($employee->profile_image) {
            Storage::disk('public')->delete($employee->profile_image);
        }

        $employee->delete();
		return redirect()->route(auth('superadmin')->check() ? 'admin.employees.index' : 'employees.index')
    	->with('success', 'Employee deleted successfully.');
     }

    public function generatePassword()
    {
        $password = Str::random(10);
        return response()->json([
            'password' => $password,
            'password_plain' => base64_encode($password),
            'password_hash' => Hash::make($password)
        ]);
    }

    public function viewteams($id)
    {
        $teamlead = User::with(['department', 'reportingTo'])->find($id);
        $teamleadname = $teamlead?->name;

        $query = User::with(['department', 'reportingTo'])
            ->where('role', '!=', 'admin')
            ->where('reporting_to', $id);

        if (auth()->user()->designation !== 'System Administrator') {
            $query->where('company_id', auth()->user()->company_id);
        }

        $employees = $query->latest()->paginate(10);
        return view('employees.teams', compact('employees', 'teamleadname'));
    }

    private function baseQuery(Carbon $from, Carbon $to)
    {   
        $fromDate = $from->toDateString();
        $toDate   = $to->toDateString();
        $q = User::query()
            ->when(!auth('superadmin')->check(), function ($q) {
                $q->where('role', '!=', 'admin');  // normal users (old behavior)
            })
            ->withCount([
                'meetings as meeting_count' => function ($mq) use ($fromDate, $toDate) {
                    $mq->where(function ($w) use ($fromDate, $toDate) {
                        $w->whereBetween(DB::raw('DATE(meeting_date)'), [$fromDate, $toDate])
                          ->orWhere(function ($f) use ($fromDate, $toDate) {
                              $f->where(function ($z) {
                                  $z->whereNull('meeting_date')
                                    ->orWhere('meeting_date', '0000-00-00 00:00:00');
                              })->whereBetween(DB::raw('DATE(meetings.created_at)'), [$fromDate, $toDate]);
                          });
                    });
                },
            ]);

        if (!auth('superadmin')->check() && auth()->user()->designation !== 'System Administrator') {
        $q->where('company_id', auth()->user()->company_id);
        }

        if (auth('superadmin')->check()) {
            $q->where('role', 'admin');
        }

        return $q;
    }

    /**
     * Returns [from, to] Carbon. Defaults to current month.
     * Accepts Y-m-d inputs: start_date, end_date.
     */
    private function parseDateRange(Request $request): array
    {
        $start = $request->input('start_date');
        $end   = $request->input('end_date');

        try {
            if ($start && $end) {
                $from = Carbon::createFromFormat('Y-m-d', $start)->startOfDay();
                $to   = Carbon::createFromFormat('Y-m-d', $end)->endOfDay();
            } else {
                $from = Carbon::now()->startOfMonth();
                $to   = Carbon::now()->endOfDay();
            }
        } catch (\Throwable $e) {
            $from = Carbon::now()->startOfMonth();
            $to   = Carbon::now()->endOfDay();
        }

        return [$from, $to];
    }

    /** Only build a URL if the route exists */
    private function safeUrl(string $name, $param): string
    {
        return Route::has($name) ? route($name, $param) : '#';
    }
}
