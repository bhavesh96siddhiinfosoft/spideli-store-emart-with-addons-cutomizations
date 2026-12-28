<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\VendorUsers;

class WithdrawMethodController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        $id = Auth::id();
        $exist = VendorUsers::where('user_id', $id)->first();
        $id = $exist->uuid;
        return view("withdraw_method.index")->with('id', $id);

    }
    public function create()
    {
        $user = Auth::user();
        $id = Auth::id();
        $exist = VendorUsers::where('user_id', $id)->first();
        $id = $exist->uuid;
        return view("withdraw_method.create")->with('id', $id);

    }

    /**
     * The same pages for a Real Estate agency's owner (user, 9 Dec: agencies use the stores' withdraw methods), reached
     * through the agency's own routes (re.agency:owner, outside the stores' subscription check).
     */
    /** The same pages for a transport company's owner (Spideli Travel, 22 Dec), through its own routes (travel:owner). */
    public function travelIndex()
    {
        return $this->index()->with(['wmIndex' => 'tr.withdraw-method', 'wmCreate' => 'tr.withdraw-method.create']);
    }

    public function travelCreate()
    {
        return $this->create()->with(['wmIndex' => 'tr.withdraw-method', 'wmCreate' => 'tr.withdraw-method.create']);
    }

    /** The same pages for a rental company's owner (Car Rental, point 79), through its own routes (rental:owner). */
    public function rentalIndex()
    {
        return $this->index()->with(['wmIndex' => 'rm.withdraw-method', 'wmCreate' => 'rm.withdraw-method.create']);
    }

    public function rentalCreate()
    {
        return $this->create()->with(['wmIndex' => 'rm.withdraw-method', 'wmCreate' => 'rm.withdraw-method.create']);
    }

    public function agencyIndex()
    {
        return $this->index()->with(['wmIndex' => 're.withdraw-method', 'wmCreate' => 're.withdraw-method.create']);
    }

    public function agencyCreate()
    {
        return $this->create()->with(['wmIndex' => 're.withdraw-method', 'wmCreate' => 're.withdraw-method.create']);
    }


}