<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Location;
use Illuminate\Http\Request;

class ClientLocationController extends Controller
{
    public function index(Client $client)
    {
        $locations = $client->locations()->get();
        return view('clients.locations.index', compact('client', 'locations'));
    }

    public function create(Client $client)
    {
        return view('clients.locations.form', compact('client'));
    }

    public function store(Request $request, Client $client)
    {
        $validated = $request->validate([
            'branch_name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => 'required|string|max:20',
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'country' => 'required|string|max:255',
        ]);

        $client->locations()->create($validated);

        return redirect()->route('clients.locations.index', $client)
            ->with('success', 'Location added successfully.');
    }

    public function edit(Client $client, $location)
    {
        $location = $client->locations()->findOrFail($location);
        return view('clients.locations.form', compact('client', 'location'));
    }

    public function update(Request $request, Client $client, $location)
    {
        $location = $client->locations()->findOrFail($location);
        
        $validated = $request->validate([
            'branch_name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => 'required|string|max:20',
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'country' => 'required|string|max:255',
        ]);

        $location->update($validated);

        return redirect()->route('clients.locations.index', $client)
            ->with('success', 'Location updated successfully.');
    }

    public function destroy(Client $client, $location)
    {
        $location = $client->locations()->findOrFail($location);
        $location->delete();

        return redirect()->route('clients.locations.index', $client)
            ->with('success', 'Location deleted successfully.');
    }
} 