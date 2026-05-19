<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Department;
use App\Models\Client;
use App\Models\Meeting;
use Spatie\Activitylog\Models\Activity;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {       activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'url' => request()->fullUrl(),
            ])
            ->log('Visited dashboard');
        $totalEmployees = User::count();
        $totalDepartments = Department::where('company_id', auth()->user()->company_id)->count();
        $totalClients = Client::where('user_id', auth()->user()->id)->count();
        $mytotalmeetings = Meeting::with('clientcontact')->where('user_id', auth()->user()->id)
                            ->whereMonth('meeting_date', Carbon::now()->month)
                            ->whereYear('meeting_date', Carbon::now()->year)
                            ->count();
        $teamMemberIds = auth()->user()->teamMembers()->pluck('id');
        $totalteammeetings = Meeting::with('clientcontact')->whereIn('user_id', $teamMemberIds)
                            ->whereMonth('meeting_date', Carbon::now()->month)
                            ->whereYear('meeting_date', Carbon::now()->year)
                            ->count();
        return view('dashboard', [
            'totalEmployees' => $totalEmployees,
            'totalDepartments' => $totalDepartments,
            'totalClients' => $totalClients,
            'mytotalmeetings' => $mytotalmeetings,
            'totalteammeetings' => $totalteammeetings,
        ]);
    }
}
