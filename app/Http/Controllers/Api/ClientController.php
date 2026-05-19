<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Location;
use App\Models\ClientLocation;
use App\Models\ClientContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Http\Resources\ClientResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ClientController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'account', 'sales', 'sales_manager'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $clients = Client::with('locations')->paginate(10);
        if ($clients->isNotEmpty()) {
            return response()->json([
                'status' => true,
                'message' => 'Client data retrieved successfully.',
                'data' => $clients
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'No client data found.',
                'data' => []
            ], 404);
        }
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'account', 'sales', 'sales_manager'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'locations' => 'required|array',
            'locations.*.branch_name' => 'required|string|max:255',
            'locations.*.address_line1' => 'required|string|max:255',
           // 'locations.*.address_line2' => 'nullable|string|max:255',
            'locations.*.city' => 'required|string|max:255',
            'locations.*.state' => 'required|string|max:255',
            'locations.*.zip' => 'required|string|max:255',
            'locations.*.contact_person' => 'required|string|max:255',
            'locations.*.contact_email' => 'required|email',
            'locations.*.contact_phone' => 'required|string|max:20',
            'locations.*.job_title' => 'required|string',
            'locations.*.whatsapp' => 'required|string|max:20'
        
        ]);
        $client = Client::create([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'user_id' => $user->id,
            'company_id' => $user->company_id ?? null,
        ]);
        foreach ($validated['locations'] as $locationData) {
            $location = $client->locations()->create([
            'branch_name' => $locationData['branch_name'],
            'address_line1' => $locationData['address_line1'],
            'address_line2' => $locationData['address_line2'] ?? null,
            'city' => $locationData['city'],
            'state' => $locationData['state'],
            'zip' => $locationData['zip'],
            'country' => $locationData['country'] ?? 'India',
            'contact_person' => $locationData['contact_person'],
            'contact_email' => $locationData['contact_email'],
            'contact_phone' => $locationData['contact_phone'],
            'job_title' => $locationData['job_title'],
            'whatsapp' => $locationData['whatsapp'],
            'user_id' => $user->id,
            'company_id' => $user->company_id ?? null,
        ]);

        ClientContact::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id ?? null,
            'location_id' => $location->id,
            'contact_person' => $locationData['contact_person'],
            'contact_email' => $locationData['contact_email'],
            'contact_phone' => $locationData['contact_phone'],
            'job_title' => $locationData['job_title'],
            'whatsapp' => $locationData['whatsapp']
        ]);
        }
        return response()->json([
            'status' => true,
            'message' => 'Client created successfully',
            'data' => new ClientResource($client->load('locations'))
        ], 201);
    }
	
	public function savecompany(Request $request)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'account', 'sales', 'sales_manager'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'branch_name' => 'required|string|max:255',
            'address_line1' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'zip' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'contact_email' => 'required|email',
            'contact_phone' => 'required|string|max:20',
            'job_title' => 'required|string',
            'whatsapp' => 'required|string|max:20'
        
        ]);
        $client = Client::create([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'user_id' => $user->id,
            'company_id' => $user->company_id ?? null,
        ]);
        
        $location = $client->locations()->create([
        'branch_name' => $validated['branch_name'],
        'address_line1' => $validated['address_line1'],
        'address_line2' => $validated['address_line2'] ?? null,
        'city' => $validated['city'],
        'state' => $validated['state'],
        'zip' => $validated['zip'],
        'country' => $validated['country'] ?? 'India',
        'contact_person' => $validated['contact_person'],
        'contact_email' => $validated['contact_email'],
        'contact_phone' => $validated['contact_phone'],
        'job_title' => $validated['job_title'],
        'whatsapp' => $validated['whatsapp'],
        'user_id' => $user->id,
        'company_id' => $user->company_id ?? null,
        ]);

        // Create the contact
        ClientContact::create([
            'user_id' => $user->id,
            'client_id' => $client->id, // ✅ This is missing
            'company_id' => $user->company_id ?? null,
            'location_id' => $location->id,
            'contact_person' => $validated['contact_person'],
            'contact_email' => $validated['contact_email'],
            'contact_phone' => $validated['contact_phone'],
            'job_title' => $validated['job_title'],
            'whatsapp' => $validated['whatsapp']
        ]);
        return response()->json([
            'status' => true,
            'message' => 'Client created successfully',
            'data' => new ClientResource($client->load('locations'))
        ], 201);
    }
	
	

    public function show(Client $client)
    {
        $this->authorize('view', $client);

        return response()->json($client->load('locations'));
    }

    public function update(Request $request, Client $client)
    {
        $this->authorize('update', $client);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'locations' => 'sometimes|array',
            'locations.*.name' => 'required|string|max:255',
            'locations.*.address' => 'required|string',
            'locations.*.contact_person' => 'required|string|max:255',
            'locations.*.contact_email' => 'required|email',
            'locations.*.contact_phone' => 'required|string|max:20',
            'locations.*.latitude' => 'required|numeric',
            'locations.*.longitude' => 'required|numeric'
        ]);

        $client->update([
            'name' => $validated['name'],
            'category_id' => $validated['category_id']
        ]);

        if (isset($validated['locations'])) {
            $client->locations()->delete();
            foreach ($validated['locations'] as $locationData) {
                $client->locations()->create([
                    'name' => $locationData['name'],
                    'address' => $locationData['address'],
                    'contact_person' => $locationData['contact_person'],
                    'contact_email' => $locationData['contact_email'],
                    'contact_phone' => $locationData['contact_phone'],
                    'latitude' => $locationData['latitude'],
                    'longitude' => $locationData['longitude']
                ]);
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Client updated successfully',
            'data' => $client->load('locations')
        ]);
    }

    public function destroy(Client $client)
    {
        $this->authorize('delete', $client);

        $client->locations()->delete();
        $client->delete();

        return response()->json(['message' => 'Client deleted successfully']);
    }

    public function userClients()
    {
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'account', 'sales', 'sales_manager'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $clients = Client::with('locations')->paginate(10);
        return ClientResource::collection($clients);
    }

    public function storeclients(Request $request)
    {   
        $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'category_id' => 'required|exists:categories,id',
        'city' => 'required|string|max:255',
        'state' => 'required|string|max:255',
        'zip' => 'required|string|max:255',
        'address_line1' => 'required|string|max:255',
        'branch_name' => 'required|string|max:255'
        ], [
        'name.required' => 'Please enter the client name.',
        'category_id.required' => 'Please select a category.',
        'category_id.exists' => 'The selected category is invalid.',
        'city.required' => 'Please enter the city.',
        'state.required' => 'Please enter the state.',
        'zip.required' => 'Please enter the ZIP code.',
        'address_line1.required' => 'Please enter the address.',
        'branch_name.required' => 'Please enter the branch name.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $validated = $validator->validated();        
        $user = auth('sanctum')->user();
        $client = Client::create([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'user_id' => $user->id,
            'company_id' => $user->company_id,
        ]);
        if ($client) {
        ClientLocation::create([
            'client_id' => $client->id,
            'contact_person' => null,
            'contact_email' => null,
            'contact_phone' => null,
            'branch_name' => $validated['branch_name'],
            'address_line1' => $validated['address_line1'],
            'address_line2' => null,
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'city' => $validated['city'],
            'state' => $validated['state'],
            'zip' => $validated['zip'],
            'country' => 'India',
        ]);
        return response()->json([
            'status' => true,
            'message' => 'Client created successfullys',
            'client_id' => $client->id,
            'data' => $client
        ], 201);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create client'
            ], 500);
        }
    }

	public function editclients(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'category_id' => 'required|exists:categories,id',
        'city' => 'required|string|max:255',
        'state' => 'required|string|max:255',
        'zip' => 'required|string|max:255',
        'address_line1' => 'required|string|max:255',
        'branch_name' => 'required|string|max:255'
    ], [
        'name.required' => 'Please enter the client name.',
        'category_id.required' => 'Please select a category.',
        'category_id.exists' => 'The selected category is invalid.',
        'city.required' => 'Please enter the city.',
        'state.required' => 'Please enter the state.',
        'zip.required' => 'Please enter the ZIP code.',
        'address_line1.required' => 'Please enter the address.',
        'branch_name.required' => 'Please enter the branch name.',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    $validated = $validator->validated();
    $user = auth('sanctum')->user();

    // ✅ Find Client
    $client = Client::where('id', $id)
        ->where('company_id', $user->company_id)
        ->first();

    if (!$client) {
        return response()->json([
            'status' => false,
            'message' => 'Client not found'
        ], 404);
    }

    // ✅ Update client
    $client->update([
        'name' => $validated['name'],
        'category_id' => $validated['category_id'],
    ]);

    // ✅ Update ClientLocation (Assuming only 1 location per client)
    $location = ClientLocation::where('client_id', $client->id)->first();

    if ($location) {
        $location->update([
            'branch_name' => $validated['branch_name'],
            'address_line1' => $validated['address_line1'],
            'city' => $validated['city'],
            'state' => $validated['state'],
            'zip' => $validated['zip'],
        ]);
    }

    return response()->json([
        'status' => true,
        'message' => 'Client updated successfully',
        'data' => $client
    ], 200);
}
	
public function getClientById($id)
{
    try {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        $client = Client::where('id', $id)
            ->where('company_id', $user->company_id)
            ->first();

        if (!$client) {
            return response()->json([
                'status' => false,
                'message' => 'Client not found'
            ], 404);
        }

        $location = ClientLocation::where('client_id', $client->id)->first();

        return response()->json([
            'status' => true,
            'message' => 'Client details fetched successfully',
            'data' => [
                'name' => $client->name,
                'category_id' => $client->category_id,
                'city' => $location?->city,
                'state' => $location?->state,
                'zip' => $location?->zip,
                'address_line1' => $location?->address_line1,
                'branch_name' => $location?->branch_name,
            ]
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Server Error',
            'error' => $e->getMessage(),   // remove in production
            'line' => $e->getLine()
        ], 500);
    }
}

    public function getcompanies($id){
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'account', 'sales', 'sales_manager'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $clients = Client::where('user_id', $id)->get();
        if ($clients->isNotEmpty()) {
            return response()->json([
                'status' => true,
                'message' => 'Company retrieved successfully.',
                'data' => $clients
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Company not found.',
                'data' => []
            ], 404);
        }
    }

    public function getcontactperson($clientid, $userid){
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'account', 'sales', 'sales_manager'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $contactperson = ClientContact::where('user_id', $userid)
        ->where('client_id', $clientid)
        ->get();
        if ($contactperson->isNotEmpty()) {
        return response()->json([
            'status' => true,
            'message' => 'Contact person information retrieved successfully.',
            'data' => $contactperson
        ], 200);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Contact person information not found',
                'data' => []
            ], 404);
        }
        }

    public function contactpersonsave(Request $request)
    {   
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'account', 'sales', 'sales_manager'])) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized',
                'data' => null
            ], 403);
        }
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'contact_person' => 'required|string|max:255',
            'contact_email' => 'required|email',
            'contact_phone' => 'required|string|max:20',
            'job_title' => 'required|string|max:255',
            'whatsapp' => 'required|string|max:20',
        ]);
        DB::beginTransaction();
        try {
            $contact = ClientContact::create([
                'user_id' => $user->id,
                'client_id' => $validated['client_id'],
                'company_id' => $user->company_id,
                'contact_person' => $validated['contact_person'],
                'contact_email'  => $validated['contact_email'],
                'contact_phone'  => $validated['contact_phone'],
                'job_title'      => $validated['job_title'],
                'whatsapp'       => $validated['whatsapp'],
            ]);
            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Contact person saved successfully',
                'data' => $contact
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Failed to save contact person',
                'data' => null
            ], 500);
        }
    }

    public function getcontactpersononuserid($userid){
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'account', 'sales', 'sales_manager'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $contactperson = ClientContact::where('user_id', $userid)
        ->get();
        if ($contactperson->isNotEmpty()) {
        return response()->json([
            'status' => true,
            'message' => 'Contact person information retrieved successfully.',
            'data' => $contactperson
        ], 200);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Contact person information not found',
                'data' => []
            ], 404);
        }
        }
    } 

    