<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = ($user->role === 'super_admin');
        $statusValues = ['En attente', 'En cours de traitement', 'Escaladée', 'Résolue', 'Fermée / Rejetée'];

        $period = in_array($request->get('period'), ['daily', 'weekly', 'monthly'], true)
            ? $request->get('period')
            : 'weekly';

        if ($period === 'daily') {
            $dateFrom  = now()->subDays(6)->startOfDay();
            $groupExpr = 'DATE_FORMAT(created_at, "%Y-%m-%d")';
        } elseif ($period === 'monthly') {
            $dateFrom  = now()->subMonths(11)->startOfMonth();
            $groupExpr = 'DATE_FORMAT(created_at, "%Y-%m")';
        } else {
            $dateFrom  = now()->subDays(83)->startOfDay();
            $groupExpr = 'DATE_FORMAT(created_at, "%x-%v")';
        }

        $baseQuery = Complaint::query();
        if ($user->role === 'requester') {
            $baseQuery->where('created_by', $user->id);
        } elseif (!$isAdmin) {
            $baseQuery->where('assigned_to', $user->id);
        }

        $total = (clone $baseQuery)->where('created_at', '>=', $dateFrom)->count();

        $rawStatuses = (clone $baseQuery)
            ->where('created_at', '>=', $dateFrom)
            ->select('status', DB::raw('COUNT(*) as amount'))
            ->groupBy('status')
            ->pluck('amount', 'status')
            ->toArray();

        $statusCounts = array_fill_keys($statusValues, 0);
        foreach ($rawStatuses as $status => $amount) {
            $statusCounts[$status] = (int)$amount;
        }

        $urgentCount = (clone $baseQuery)
            ->whereIn('priority', ['Haute', 'Critique'])
            ->where('status', 'En attente')
            ->count();

        $resolved = $statusCounts['Résolue'];
        $resolutionRate = $total > 0 ? round($resolved * 100 / $total) : 0;

        $avgHoursRaw = (clone $baseQuery)
            ->whereNotNull('resolved_at')
            ->where('created_at', '>=', $dateFrom)
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
            ->value('avg_hours');

        $averageHours = $avgHoursRaw === null ? null : round((float)$avgHoursRaw, 1);

        $trendRows = (clone $baseQuery)
            ->where('created_at', '>=', $dateFrom)
            ->selectRaw("{$groupExpr} as period_key, COUNT(*) as amount")
            ->groupBy('period_key')
            ->orderBy('period_key', 'asc')
            ->get()
            ->toArray();

        $agentPerformance = [];
        if ($isAdmin) {
            $agentPerformance = User::where('role', 'agent')
                ->where('is_active', 1)
                ->leftJoin('jr_complaints', 'jr_users.id', '=', 'jr_complaints.assigned_to')
                ->select(
                    'jr_users.name',
                    DB::raw("COALESCE(SUM(jr_complaints.status = 'Résolue'), 0) as resolved_count")
                )
                ->groupBy('jr_users.id', 'jr_users.name')
                ->orderByDesc('resolved_count')
                ->orderBy('jr_users.name', 'asc')
                ->limit(8)
                ->get()
                ->toArray();
        }

        $dashboardData = [
            'total'          => $total,
            'statuses'       => $statusCounts,
            'resolutionRate' => $resolutionRate,
            'urgent'         => $urgentCount,
            'averageHours'   => $averageHours,
            'trend'          => $trendRows,
            'performance'    => $agentPerformance,
            'period'         => $period,
        ];

        $recentComplaints = (clone $baseQuery)
            ->with(['client', 'assignee'])
            ->latest()
            ->limit(8)
            ->get();

        $isRequester = $user->role === 'requester';
        return view('dashboard', compact('dashboardData', 'recentComplaints', 'isAdmin', 'isRequester'));
    }
}
