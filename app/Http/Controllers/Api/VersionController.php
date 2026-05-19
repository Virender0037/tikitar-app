<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AppVersion;

class VersionController extends Controller
{
    /**
     * GET /api/app/version
     */
    public function show()
    {
        $version = AppVersion::latest()->first();

        if (!$version) {
            return response()->json([
                'message' => 'Version information not found.'
            ], 404);
        }

        return response()->json([
            'min_version' => $version->min_version,
            'latest_version' => $version->latest_version,
            'force' => (bool) $version->force,
            'android_store' => $version->android_store,
            'ios_store' => $version->ios_store,
        ]);
    }

    /**
     * PUT /api/app/version
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'min_version' => 'required|string',
            'latest_version' => 'required|string',
            'force' => 'required|boolean',
            'android_store' => 'required|url',
            'ios_store' => 'required|url',
        ]);

        $version = AppVersion::latest()->first();

        if ($version) {
            $version->update($data);
        } else {
            $version = AppVersion::create($data);
        }

        return response()->json([
            'message' => 'Version information updated successfully.',
            'data' => $version
        ]);
    }
}
