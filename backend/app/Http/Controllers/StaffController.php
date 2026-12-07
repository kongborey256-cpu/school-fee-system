<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query()
            ->whereIn('role', Role::staffValues())
            ->orderBy('name');

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $query->get()
                ->map(fn (User $user) => $this->payload($user))
                ->values(),
        );
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->role = Role::from($data['role']);
            $user->save();

            AuditLogger::record('staff.created', $user, [], $this->snapshot($user), 'Staff account created.');

            return $user;
        });

        return response()->json($this->payload($user->refresh()), 201);
    }

    public function update(UpdateStaffRequest $request, User $user): JsonResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validated();

        $newRole = isset($data['role']) ? Role::from($data['role']) : $user->role;
        $newActive = $data['is_active'] ?? $user->is_active;

        if (
            $user->role === Role::Admin
            && ($newRole !== Role::Admin || ! $newActive)
            && $this->activeAdminCount() <= 1
        ) {
            throw ValidationException::withMessages([
                'role' => 'At least one active administrator must remain.',
            ]);
        }

        $oldValues = $this->snapshot($user);

        $user = DB::transaction(function () use ($user, $data, $newRole, $newActive, $oldValues) {
            $user->name = $data['name'] ?? $user->name;
            $user->role = $newRole;
            $user->is_active = $newActive;

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            AuditLogger::record(
                'staff.updated',
                $user,
                $oldValues,
                $this->snapshot($user),
                $data['reason'] ?? null,
            );

            return $user;
        });

        return response()->json($this->payload($user->refresh()));
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->where('role', Role::Admin->value)
            ->where('is_active', true)
            ->count();
    }

    private function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'is_active' => $user->is_active,
        ];
    }

    private function payload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'is_active' => $user->is_active,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
