<?php

namespace App\Providers;

use App\Models\Complaint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (Auth::check()) {
                $user = Auth::user();
                $counts = request()->attributes->get('complaint_navigation_counts');

                if ($counts === null) {
                    $query = Complaint::query();
                    if ($user->role === 'requester') {
                        $query->where('created_by', $user->id);
                    } elseif ($user->role !== 'super_admin') {
                        $query->where('assigned_to', $user->id);
                    }

                    $result = $query
                        ->selectRaw('COUNT(*) as complaints_count')
                        ->selectRaw(
                            'COALESCE(SUM(CASE WHEN status IN (?, ?, ?) AND priority IN (?, ?) THEN 1 ELSE 0 END), 0) as overdue_count',
                            ['En attente', 'En cours de traitement', 'Escaladée', 'Haute', 'Critique']
                        )
                        ->first();

                    $counts = [
                        'complaintsCount' => (int) $result->complaints_count,
                        'overdueCount' => (int) $result->overdue_count,
                    ];
                    request()->attributes->set('complaint_navigation_counts', $counts);
                }

                $view->with($counts);
            }
        });
    }
}
