<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\ImageStorage;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(private ImageStorage $images) {}

    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::query()->withSum('expenses', 'amount')->orderBy('name')->get());
    }

    public function store(UserRequest $request): UserResource
    {
        return UserResource::make($this->save(new User, $request));
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        if ($user->is($request->user()) && $request->validated('role') !== Role::Admin->value) {
            throw ValidationException::withMessages(['role' => 'You cannot remove your own administrator role.']);
        }

        return UserResource::make($this->save($user, $request));
    }

    public function destroy(User $user): Response
    {
        $this->authorize('delete', $user);

        if ($user->expenses()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['user' => 'This user has recorded expenses and cannot be deleted.']);
        }

        $user->tokens()->delete();
        $user->delete();
        $this->images->delete($user->avatar_path);

        return response()->noContent();
    }

    private function save(User $user, UserRequest $request): User
    {
        $user->fill($request->safe()->only(['name', 'email']));
        $user->role = Role::from($request->validated('role'));
        $user->avatar_path = $this->images->replace($user->avatar_path, $request->file('avatar'), 'Users');

        if ($request->filled('password')) {
            $user->password = $request->validated('password');
            if ($user->exists && ! $user->is($request->user())) {
                $user->tokens()->delete();
            }
        }

        $user->save();

        return $user;
    }
}
