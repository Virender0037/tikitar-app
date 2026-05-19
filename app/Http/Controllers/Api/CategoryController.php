<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of the categories.
     */
	
	public function index()
	{
		$user = auth()->user();

		$categories = Category::where('status', 'active')
			->when(
				!($user->role === 'admin' && $user->designation === 'System Administrator'),
				function ($query) use ($user) {
					$query->where('company_id', $user->company_id);
				}
			)
			->get();

		return response()->json([
			'status' => true,
			'data'   => $categories
		]);
	}



    /**
     * Display the specified category.
     */
    public function show(Category $category)
    {
        return response()->json([
            'status' => true,
            'data' => $category
        ]);
    }
} 