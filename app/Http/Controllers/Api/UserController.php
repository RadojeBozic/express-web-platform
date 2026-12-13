<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index()
    {
        Gate::authorize('manage-users');
        return User::orderBy('created_at', 'desc')->get();
    }
    public function changeRole(Request $request, $id)
    {
        Gate::authorize('manage-users');
        $user = User::findOrFail($id);

        $fields = $request->validate([
            'role' => 'required|in:user,admin'
        ]);

        // Ne diraj superadmina!
        if ($user->role === 'superadmin') {
            return response()->json(['message' => 'Ne možete menjati superadmina.'], 403);
        }

        $user->role = $fields['role'];
        $user->save();

        return response()->json(['message' => 'Uloga promenjena.']);
    }

    public function destroy($id)
    {
        Gate::authorize('manage-users');
        $user = User::findOrFail($id);

        if ($user->role === 'superadmin') {
            return response()->json(['message' => 'Ne možete obrisati superadmina.'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'Korisnik obrisan.']);
    }

}
