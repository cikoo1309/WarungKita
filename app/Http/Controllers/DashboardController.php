<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $stats = null;

        if ($user->isAdmin()) {
            $stats = [
                'total_users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'active_admins' => User::query()
                    ->where('role', UserRole::Admin)
                    ->where('is_active', true)
                    ->count(),
                'total_products' => Product::query()->count(),
                'active_products' => Product::query()
                    ->where('is_active', true)
                    ->where('is_available', true)
                    ->count(),
                'total_categories' => Category::query()->count(),
                'total_suppliers' => Supplier::query()->count(),
            ];
        }

        return view('dashboard', compact('user', 'stats'));
    }
}
