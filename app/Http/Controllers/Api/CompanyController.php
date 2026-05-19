<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;


class CompanyController extends Controller
{   

    public function index(){
    $company = Company::select('name', 'id', 'status', 'city', 'state', 'zip')->get();
    return response()->json([
		'status' => true,
        'companies' => $company
    ]);
    }
    public function store(Request $request){
         $validated = $request->validate([
            'name' => 'required|string|max:255|unique:companies,name',
            'description' => 'nullable|string',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'zip' => 'required',
            'status' => 'required|in:active,inactive',
        ]);

        $company = Company::create($validated);

        return response()->json([
            'message' => 'Company added successfully',
            'company' => $company
        ], 201);
    }

    public function users($companyId)
    {
        $company = Company::with('users')->find($companyId);

        if (!$company) {
            return response()->json([
                'status' => false,
                'message' => 'Company not found',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Users fetched successfully',
            'data' => $company->users
        ]);
    }
}
