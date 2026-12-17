<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'staffCount' => User::whereHas('role', fn ($query) => $query->where('key', '!=', Role::ADMIN))->count(),
            'roleCounts' => Role::withCount('users')->orderBy('id')->get(),
        ]);
    }
}
