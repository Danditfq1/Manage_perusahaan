<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return match ($request->user()->role?->key) {
            Role::ADMIN => redirect()->route('admin.dashboard'),
            Role::FINANCE => redirect()->route('finance.index'),
            Role::HR => redirect()->route('hr.dashboard'),
            Role::OPERATIONS => redirect()->route('operations.dashboard'),
            default => abort(403),
        };
    }
}
