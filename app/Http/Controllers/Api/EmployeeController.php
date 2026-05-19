<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    /**
     * Get all employees that report to the logged-in user.
     */
    public function reportingEmployees(Request $request)
    {
        $user = $request->user();
        
        $reportingEmployees = User::where('reporting_to', $user->id)
            ->with(['department'])
            ->get();

        return response()->json([
            'status' => true,
            'data' => [
                'total_employees' => $reportingEmployees->count(),
                'employees' => $reportingEmployees->map(function ($employee) {
                    return [
                        'id' => $employee->id,
                        'name' => $employee->name,
                        'email' => $employee->email,
                        'role' => $employee->role,
                        'company_id'=>$employee->company_id,
                        'first_name' => $employee->first_name,
                        'last_name' => $employee->last_name,
                        'designation' => $employee->designation,
                        'mobile' => $employee->mobile,
                        'profile_image' => $employee->profile_image ? asset('storage/' . $employee->profile_image) : null,
                        'department' => $employee->department ? [
                            'id' => $employee->department->id,
                            'name' => $employee->department->name
                        ] : null,
                        'reporting_to' => $employee->reporting_to,
                        'address' => [
                            'line1' => $employee->address_line1,
                            'line2' => $employee->address_line2,
                            'city' => $employee->city,
                            'state' => $employee->state,
                            'country' => $employee->country,
                            'zip' => $employee->zip
                        ],
                        'settings' => [
                            'location_interval' => $employee->location_interval,
                            'assign_forms' => $employee->assign_forms,
                            'meeting_target' => $employee->meeting_target,
                            'calling_target' => $employee->calling_target,
                            'target_completion' => $employee->target_completion,
                            'web_access' => $employee->web_access,
                            'email_reports' => $employee->email_reports
                        ]
                    ];
                })
            ]
        ]);
    }
	
	 public function allReportingEmployees()
{
    $reportingEmployees = User::with('department')->get();

    return response()->json([
        'status' => true,
        'data' => [
            'total_employees' => $reportingEmployees->count(),
            'employees' => $reportingEmployees->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'email' => $employee->email,
                    'role' => $employee->role,
                    'company_id' => $employee->company_id,
                    'first_name' => $employee->first_name,
                    'last_name' => $employee->last_name,
                    'designation' => $employee->designation,
                    'mobile' => $employee->mobile,
                    'profile_image' => $employee->profile_image ? asset('storage/' . $employee->profile_image) : null,
                    'department' => $employee->department ? [
                        'id' => $employee->department->id,
                        'name' => $employee->department->name
                    ] : null,
                    'reporting_to' => $employee->reporting_to,
                    'address' => [
                        'line1' => $employee->address_line1,
                        'line2' => $employee->address_line2,
                        'city' => $employee->city,
                        'state' => $employee->state,
                        'country' => $employee->country,
                        'zip' => $employee->zip
                    ],
                    'settings' => [
                        'location_interval' => $employee->location_interval,
                        'assign_forms' => $employee->assign_forms,
                        'meeting_target' => $employee->meeting_target,
                        'calling_target' => $employee->calling_target,
                        'target_completion' => $employee->target_completion,
                        'web_access' => $employee->web_access,
                        'email_reports' => $employee->email_reports
                    ]
                ];
            })
        ]
    ]);
}

public function SpecificReportingEmployees($id)
{
    $reportingEmployees = User::with('department')
        ->where('reporting_to', $id)
        ->get();

    if ($reportingEmployees->isEmpty()) {
        return response()->json([
            'status' => true,
            'data' => null,
            'message' => 'No employees report to this user.'
        ]);
    }

    return response()->json([
        'status' => true,
        'data' => [
            'total_employees' => $reportingEmployees->count(),
            'employees' => $reportingEmployees->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'email' => $employee->email,
                    'role' => $employee->role,
                    'company_id' => $employee->company_id,
                    'first_name' => $employee->first_name,
                    'last_name' => $employee->last_name,
                    'designation' => $employee->designation,
                    'mobile' => $employee->mobile,
                    'profile_image' => $employee->profile_image ? asset('storage/' . $employee->profile_image) : null,
                    'department' => $employee->department ? [
                        'id' => $employee->department->id,
                        'name' => $employee->department->name
                    ] : null,
                    'reporting_to' => $employee->reporting_to,
                    'address' => [
                        'line1' => $employee->address_line1,
                        'line2' => $employee->address_line2,
                        'city' => $employee->city,
                        'state' => $employee->state,
                        'country' => $employee->country,
                        'zip' => $employee->zip
                    ],
                    'settings' => [
                        'location_interval' => $employee->location_interval,
                        'assign_forms' => $employee->assign_forms,
                        'meeting_target' => $employee->meeting_target,
                        'calling_target' => $employee->calling_target,
                        'target_completion' => $employee->target_completion,
                        'web_access' => $employee->web_access,
                        'email_reports' => $employee->email_reports
                    ]
                ];
            })
        ]
    ]);
}

public function myManager(Request $request)
{
    $user = $request->user(); // Sanctum logged-in user

    $includeSelf = (bool) $request->boolean('include_self', false);

    $managers = collect();

    // Optional: include logged-in user at top of list
    if ($includeSelf) {
        $managers->push($user->loadMissing(['department', 'company']));
    }

    $currentId = $user->reporting_to;

    // safety guards
    $visited = [];
    $maxHops = 25;

    while ($currentId && $maxHops-- > 0) {
        // prevent infinite loop if reporting_to has a cycle
        if (in_array($currentId, $visited, true)) {
            break;
        }
        $visited[] = $currentId;

        $manager = User::query()
            ->with(['department', 'company'])
            ->select(
                'id','name','email','role','company_id','first_name','last_name',
                'designation','mobile','profile_image','department_id','reporting_to'
            )
            ->find($currentId);

        if (!$manager) {
            break;
        }

        $managers->push($manager);

        // move upward in the chain
        $currentId = $manager->reporting_to;
    }

    if ($managers->isEmpty() || ($includeSelf && $managers->count() === 1)) {
        return response()->json([
            'status' => true,
            'data' => [
                'total' => 0,
                'managers' => [],
            ],
            'message' => 'No managers found (you may not be reporting to anyone).'
        ]);
    }

    return response()->json([
        'status' => true,
        'data' => [
            'total' => $includeSelf ? max(0, $managers->count() - 1) : $managers->count(),
            'managers' => $managers->map(function ($m) {
                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'email' => $m->email,
                    'role' => $m->role,
                    'company_id' => $m->company_id,
                    'company' => $m->company?->name,
                    'first_name' => $m->first_name,
                    'last_name' => $m->last_name,
                    'designation' => $m->designation,
                    'mobile' => $m->mobile,
                    'profile_image' => $m->profile_image ? asset('storage/' . $m->profile_image) : null,
                    'department' => $m->department ? [
                        'id' => $m->department->id,
                        'name' => $m->department->name,
                    ] : null,
                    'reporting_to' => $m->reporting_to,
                ];
            })->values(),
        ],
    ]);
}

} 