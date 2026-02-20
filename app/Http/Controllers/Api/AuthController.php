<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    protected function setUp(): void
{
    parent::setUp();
    config(['sanctum.stateful' => []]);
    config(['session.driver' => 'array']);
}
    private function ensureRole(string $name): void
    {
        Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string'],
            'email' => ['required','email','unique:users,email'],
            'password' => ['required','string','min:6','confirmed'],
        ]);

        // role employee kene ada (kalau tak, register akan 500)
        $this->ensureRole('employee');

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        // assign default role
        if (method_exists($user, 'assignRole')) {
            $user->assignRole('employee');
        }

        $token = $user->createToken('api')->plainTextToken;

      return response()->json([
    'message' => 'User registered successfully',
    'token' => $token,
    'user' => $user
], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required','email'],
            'password' => ['required','string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        // ✅ token only (NO session login)
        $token = $user->createToken('api')->plainTextToken;
        $role = $user->getRoleNames()->first();
return response()->json([
    'token' => $token,
    'role'  => $role,
    'email'  => $user->email,
    'id' => $user->id,
], 200);
    }

    public function me(Request $request)
    {
        return response()->json([
            'data' => $request->user(),
        ], 200);
    }

   public function logout(Request $request)
{
    $user = $request->user();

    // paling confirm: revoke semua token user
    if ($user) {
        $user->tokens()->delete();
    }

    return response()->json(['message' => 'Logged out'], 200);
}
}