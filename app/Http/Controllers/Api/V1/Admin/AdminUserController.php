<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()->orderBy('id')->get()->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role?->value,
            'role_label' => $u->role?->label(),
            'is_active' => (bool) $u->is_active,
            'created_at' => $u->created_at,
        ]);

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['boolean'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => UserRole::from($validated['role']),
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Admin berhasil ditambahkan.',
            'data' => $user,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::query()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'email', "unique:users,email,{$user->id}"],
            'role' => ['sometimes', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['boolean'],
        ]);

        $losesSuperAdmin = (array_key_exists('is_active', $validated) && ! $validated['is_active'])
            || (isset($validated['role']) && $validated['role'] !== UserRole::SUPER_ADMIN->value);

        if ($losesSuperAdmin && $user->isLastActiveSuperAdmin()) {
            throw ValidationException::withMessages([
                'role' => ['Super Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya.'],
            ]);
        }

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        if (
            (array_key_exists('is_active', $validated) && ! $validated['is_active'])
            || array_key_exists('role', $validated)
            || ! empty($validated['password'])
        ) {
            $user->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Data admin berhasil diperbarui.',
            'data' => $user->fresh(),
        ]);
    }
}
