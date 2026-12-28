<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\VendorUsers;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $user = Auth::user();
        $id = Auth::id();
        $exist = VendorUsers::where('user_id',$id)->first();
        $id=$exist->uuid;
        // a Real Estate agency (owner or agent) has its own pages (client, 8 Dec)
        try {
            $doc = \App\Services\RealEstateAgency::get('users/' . $id);
        } catch (\Throwable $e) {
            report($e);
            $doc = null;
        }
        if (in_array($doc['role'] ?? '', \App\Services\RealEstateAgency::ROLES, true)) {
            return redirect()->route('re.dashboard');
        }
        if (in_array($doc['role'] ?? '', \App\Services\Partner::ROLES, true)) {
            return redirect()->route('partner.dashboard');   // F11 Partner Panel (client, 11 Dec)
        }
        if (in_array($doc['role'] ?? '', \App\Services\Travel::ROLES, true)) {
            return redirect()->route('tr.dashboard');   // Spideli Travel: a transport company or its operator (client, 22 Dec)
        }
        if (in_array($doc['role'] ?? '', \App\Services\Rental::ROLES, true)) {
            return redirect()->route('rm.dashboard');   // Car Rental: a rental company or its staff (client's point 79)
        }
        if (\App\Services\RealEstateAgency::isPropertyOwner($doc)) {
            return redirect()->route('reo.dashboard');   // a Real Estate property owner (user, 9 Dec)
        }
        return view('home')->with('id',$id);
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function welcome()
    {
        return view('welcome');
    }

    public function dashboard()
    {
        return view('dashboard');
    }

    public function users()
    {
        return view('users');
    }

    public function storeServiceFile(Request $request){
		if(!empty($request->serviceJson) && !Storage::disk('local')->has('firebase/credentials.json')){
			Storage::disk('local')->put('firebase/credentials.json',file_get_contents(base64_decode($request->serviceJson)));
		}
	}

}
