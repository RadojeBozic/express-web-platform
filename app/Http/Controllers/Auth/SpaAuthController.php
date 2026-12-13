<?php



namespace App\Http\Controllers\Auth;



use App\Http\Controllers\Controller;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\Hash;

use Illuminate\Auth\Events\Registered;

use App\Models\User;
use App\Http\Requests\PublicRegistrationRequest;



class SpaAuthController extends Controller

{

    public function register(PublicRegistrationRequest $request)

    {

        $v = $request->validated();

        $user = new User([

            'name'     => $v['name'],

            'email'    => $v['email'],

            'password' => Hash::make($v['password']),

        ]);



        $user->role = User::DEFAULT_ROLE;
        $user->save();

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();



        return response()->noContent(); // 204

    }



    public function login(Request $request)

    {

        $credentials = $request->validate([

            'email'    => ['required','string','email'],

            'password' => ['required','string'],

        ]);



        if (! Auth::attempt($credentials, true)) {

            return response()->json(['message' => 'Invalid credentials'], 401);

        }



        $request->session()->regenerate();

        return response()->noContent(); // 204

    }



    public function logout(Request $request)

    {

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->noContent(); // 204

    }

}

