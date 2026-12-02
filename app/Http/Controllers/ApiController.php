<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Models\VendorUsers;
use App\Models\User;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function deleteUserFromDb(Request $request) {

        $validator = Validator::make($request->all(), [
            'uuid' => 'required|exists:vendor_users,uuid',  
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status' => 'okay',
                'message' => $validator->errors()->first(), 
            ], 400);
        }
    
        /* F30: without a sign-in, only what is left of an account already deleted is removed (the panels delete the profile
         * first). It used to remove anybody's login from their id alone. */
        if (!$this->accountIsGone((string)$request->input('uuid'))) {
            return response()->json(['status' => 'error', 'message' => 'This account still exists: sign in to delete it.'], 403);
        }

        DB::beginTransaction();
    
        try {
            $vendorUser = VendorUsers::where('uuid', $request->uuid)->first();
            if ($vendorUser) {
                $user_id = $vendorUser->user_id;  
                $user = User::find($user_id);
                if ($user) {
                    $user->delete();  
                } else {
                    return response()->json([
                        'status' => 'okay',
                        'message' => 'User not found with the provided user_id.',
                    ], 404);
                }
                $vendorUser->delete();
            } else {
                return response()->json([
                    'status' => 'okay',
                    'message' => 'No associated vendor user found with the provided UUID.',
                ], 404);
            }

            DB::commit();
    
            return response()->json([
                'status' => 'okay',
                'message' => 'User and associated records deleted successfully.',
            ], 200);
    
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete user. ' . $e->getMessage(),
            ], 500);
        }
    }

    /** F30: true only when Firestore says there is no such user and no such worker (404). Any doubt = false. */
    private function accountIsGone($uid)
    {
        if (!preg_match('/^[A-Za-z0-9_\-:.]{6,128}$/', $uid)) {
            return false;
        }
        $base = 'https://firestore.googleapis.com/v1/projects/' . env('FIREBASE_PROJECT_ID') . '/databases/' . env('FIREBASE_PROJECT_DB', '(default)') . '/documents/';
        try {
            foreach (['users/', 'providers_workers/'] as $collection) {
                $r = \Illuminate\Support\Facades\Http::timeout(10)->get($base . $collection . rawurlencode($uid));
                if ($r->status() !== 404 || $r->json('error.status') !== 'NOT_FOUND') {
                    return false;
                }
            }
            return true;
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }
}
