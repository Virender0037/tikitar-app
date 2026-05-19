<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Todolist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TodolistController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {   
        $userid = Auth::id();
        $todolist = Todolist::where('user_id', $userid)
                    ->select('id', 'title', 'details', 'due_date', 'is_completed')
                    ->orderBy('created_at', 'desc')
                    ->get();
        return response()->json([
            'status' => true,
            'todolist' => $todolist
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
       $validated = $request->validate([
            'title' => 'required|string|max:255',
            'details' => 'nullable|string',
            'due_date' => 'nullable|date',
            'is_completed' => 'boolean',
        ]);

       $todo = Todolist::create([
            'user_id'      => Auth::id(),
            'title'        => $validated['title'],
            'details'      => $validated['details'] ?? null,
            'due_date'     => $validated['due_date'] ?? null,
            'is_completed' => $validated['is_completed'] ?? false,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Todolist added successfully',
            'company' => $todo
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {   
        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'details'      => 'nullable|string',
            'due_date'     => 'nullable|date',
            'is_completed' => 'boolean',
        ]);
        $todolist = Todolist::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();
        $todolist->update([
            'title'        => $validated['title'],
            'details'      => $validated['details'] ?? null,
            'due_date'     => $validated['due_date'] ?? null,
            'is_completed' => $validated['is_completed'] ?? false,
        ]);

        return response()->json([
            'status'   => true,
            'message'  => 'Todolist updated successfully',
            'todolist' => $todolist,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $todolist = Todolist::where('id', $id)
                    ->where('user_id', Auth::id())
                    ->firstOrFail();
        $todolist->delete();
        return response()->json([
            'status'  => true,
            'message' => 'Todolist deleted successfully'
        ]);
    }
}
