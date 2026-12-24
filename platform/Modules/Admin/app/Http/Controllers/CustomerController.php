<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = Customer::query()->select(['id', 'name', 'email', 'created_at', 'last_login_at']);
        $search = $data['search'] ?? '';
        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $query->whereRaw("name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'", [$pattern, $pattern]);
        }

        $customers = $query->latest('id')->paginate(20);

        return response()->json([
            'data' => $customers->items(),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'total' => $customers->total(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }
}
