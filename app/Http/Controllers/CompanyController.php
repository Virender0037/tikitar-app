<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
class CompanyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $companies = Company::latest()->paginate(10);
        return view('company.index', compact('companies'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('company.form');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    $validated = $request->validate([
        // Company fields
        'name' => 'required|string|max:255|unique:companies,name',
        'description' => 'nullable|string',
        'city' => 'required|string|max:255',
        'state' => 'required|string|max:255',
        'zip' => 'required|string|max:20',
        'status' => 'required|in:active,inactive',

        // User fields
        'first_name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users,email',
        'mobile' => 'required|string|max:20',
        'password' => 'required|string|min:6',

        // Optional User details
        'employee_id' => 'nullable|string|max:255',
        'designation' => 'nullable|string|max:255',
        'department_id' => 'nullable|integer',
        'reporting_to' => 'nullable|integer',

        'address_line1' => 'nullable|string|max:255',
        'address_line2' => 'nullable|string|max:255',

        'country' => 'nullable|string|max:255',

        // Optional arrays
        'assign_forms' => 'nullable|array',
        'email_reports' => 'nullable|array',

        // Optional targets
        'meeting_target' => 'nullable|numeric|min:0',
        'calling_target' => 'nullable|numeric|min:0',
        'target_completion' => 'nullable|numeric|min:0',

        // Optional file
        'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
    ]);

    // ✅ Create Company
    $company = Company::create([
        'name' => $validated['name'],
        'description' => $validated['description'] ?? null,
        'city' => $validated['city'],
        'state' => $validated['state'],
        'zip' => $validated['zip'],
        'status' => $validated['status'],
    ]);

    // ✅ Create User
    $plainPassword = $validated['password'];

    $user = User::create([
        'first_name' => $validated['first_name'],
        'last_name' => $validated['last_name'],
        'name' => $validated['first_name'] . ' ' . $validated['last_name'],
        'email' => $validated['email'],
        'password' => Hash::make($plainPassword),
        'password_plain' => base64_encode($plainPassword),

        'employee_id' => $validated['employee_id'] ?? null,
        'designation' => $validated['designation'] ?? 'Not Assigned',
        'mobile' => $validated['mobile'],

        'department_id' => $validated['department_id'] ?? null,
        'reporting_to' => $validated['reporting_to'] ?? null,

        'address_line1' => $validated['address_line1'] ?? null,
        'address_line2' => $validated['address_line2'] ?? null,

        // If you want user address same as company:
        'city' => $validated['city'] ?? null,
        'state' => $validated['state'] ?? null,
        'zip' => $validated['zip'] ?? null,
        'country' => $validated['country'] ?? 'India',

        // Defaults / optional fields
        'assign_forms' => $validated['assign_forms'] ?? null,
        'email_reports' => $validated['email_reports'] ?? null,

        'meeting_target' => $validated['meeting_target'] ?? 0,
        'calling_target' => $validated['calling_target'] ?? 0,
        'target_completion' => $validated['target_completion'] ?? 0,

        'web_meeting_form' => 'yes',
        'web_access' => 'yes',
        'location_interval' => '60min',

        // Admin defaults
        'is_admin' => 1,
        'role' => 'admin',
        'company_id' => $company->id,

        // ✅ FIX for your SQL error
        'bonus_metric' => 0,
    ]);

    return redirect()->route('admin.companies.index')
        ->with('success', 'Company created successfully.');
}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return view('company.show', compact('company'));

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Company $company)
    {
        $employees = User::all();

        // Get the company admin user
        $user = $company->users()->where('role', 'admin')->first();

        return view('company.form', compact('company', 'user', 'employees'));
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Company $company)
{
    $user = $company->users()->where('role', 'admin')->first();

    $validated = $request->validate([
        // Company fields
        'name' => 'required|string|max:255|unique:companies,name,' . $company->id,
        'description' => 'nullable|string',
        'status' => 'required|in:active,inactive',
        'city' => 'required|string|max:255',
        'state' => 'required|string|max:255',
        'zip' => 'required|string|max:20',

        // User fields
        'employee_id' => 'nullable|string|unique:users,employee_id,' . ($user?->id ?? 'NULL'),
        'first_name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users,email,' . ($user?->id ?? 'NULL'),
        'designation' => 'nullable|string|max:255',
        'mobile' => 'required|string|max:20',

        'department_id' => 'nullable|exists:departments,id',
        'reporting_to' => 'nullable|exists:users,id',
        //'role' => 'required|in:admin,sales_manager,sales,account',

        // Optional flags
        'web_meeting_form' => 'nullable|in:yes,no',
        'web_access' => 'nullable|in:yes,no',
        'location_interval' => 'nullable|in:15min,30min,60min,120min',

        // Address
        'address_line1' => 'nullable|string|max:255',
        'address_line2' => 'nullable|string|max:255',
        'country' => 'nullable|string|max:255',

        // Targets
        'assign_forms' => 'nullable|array',
        'meeting_target' => 'nullable|integer|min:0',
        'calling_target' => 'nullable|integer|min:0',
        'target_completion' => 'nullable|integer|min:0|max:100',

        'email_reports' => 'nullable|array',

        // Optional file
        'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',

        // Password optional on update
        'password' => 'nullable|string|min:6',
    ]);

    // ✅ Update company
    $company->update([
        'name' => $validated['name'],
        'description' => $validated['description'] ?? null,
        'city' => $validated['city'],
        'state' => $validated['state'],
        'zip' => $validated['zip'],
        'status' => $validated['status'],
    ]);

    // ✅ Update admin user
    if ($user) {
        $userData = [
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            'email' => $validated['email'],
            'employee_id' => $validated['employee_id'] ?? null,
            'designation' => $validated['designation'] ?? 'Not Assigned',
            'mobile' => $validated['mobile'],
            'department_id' => $validated['department_id'] ?? null,
            'reporting_to' => $validated['reporting_to'] ?? null,

            'address_line1' => $validated['address_line1'] ?? null,
            'address_line2' => $validated['address_line2'] ?? null,
            'country' => $validated['country'] ?? 'India',

            // If user address = company address:
            'city' => $validated['city'],
            'state' => $validated['state'],
            'zip' => $validated['zip'],

            'assign_forms' => $validated['assign_forms'] ?? null,
            'meeting_target' => $validated['meeting_target'] ?? 0,
            'calling_target' => $validated['calling_target'] ?? 0,
            'target_completion' => $validated['target_completion'] ?? 0,

            'web_meeting_form' => $validated['web_meeting_form'] ?? 'yes',
            'web_access' => $validated['web_access'] ?? 'yes',
            'location_interval' => $validated['location_interval'] ?? '60min',

            'email_reports' => $validated['email_reports'] ?? null,
            //'role' => $validated['role'],
        ];

        // ✅ Only update password if user entered new password
        if (!empty($validated['password'])) {
            $userData['password'] = Hash::make($validated['password']);
            $userData['password_plain'] = base64_encode($validated['password']);
        }

        $user->update($userData);
    }

    return redirect()->route('admin.companies.index')
        ->with('success', 'Company and admin user updated successfully.');
}



    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Company $company)
    {
        $company->delete();

        return redirect()->route('admin.companies.index')
            ->with('success', 'Company deleted successfully.');
    }
}
