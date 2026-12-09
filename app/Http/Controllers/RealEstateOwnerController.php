<?php

namespace App\Http\Controllers;

use App\Services\EmailVerificationGate;
use App\Services\RealEstateAgency;
use Illuminate\Http\Request;

/**
 * Spideli Real Estate property owners in the Store panel (user, 9 Dec: "Store panel, same as the agency"). An owner is
 * an owner of the existing Owners module with the Real Estate service; they sign up and sign in here, and the admin
 * approves them in Owners > Approval Pending Owners. Pages: dashboard, profile, documents. The pages behind "re.owner"
 * get the owner from the middleware.
 */
class RealEstateOwnerController extends Controller
{
    /* ------------------------------------------------------------ sign-up (public) */

    public function registerForm()
    {
        $sections = $regions = $regionCountries = [];
        $error = null;
        try {
            [$sections, $regions, $regionCountries] = RealEstateAgency::signUpLists();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('auth.register_owner', compact('sections', 'regions', 'regionCountries', 'error'));
    }

    /**
     * The browser has just made the Firebase sign-in (e-mail and password) and sends its ID token with the form: the
     * owner's account is created here. JSON; on an error the browser removes the sign-in.
     */
    public function register(Request $request)
    {
        $v = validator($request->all(), [
            'idToken' => 'required|string|max:4000',
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'sectionId' => ['required', 'string', 'regex:' . RealEstateAgency::ID],
            'regionId' => ['required', 'string', 'regex:' . RealEstateAgency::ID],
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'zipCode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 \-]{1,20}$/'],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'loginEmail' => 'required|email|max:160',
            'acceptTerms' => 'accepted',
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $in = $v->validated();
        $claims = app(EmailVerificationGate::class)->claims($in['idToken']);
        $uid = (string)($claims['sub'] ?? '');
        if ($uid === '' || !preg_match(RealEstateAgency::ID, $uid) || strtolower((string)($claims['email'] ?? '')) !== strtolower(trim($in['loginEmail']))) {
            return response()->json(['ok' => false, 'message' => trans('lang.re_signup_token')], 403);
        }
        try {
            [$sections, $regions] = RealEstateAgency::signUpLists();
            $sec = $sections[$in['sectionId']] ?? null;
            if (!$sec || !isset($regions[$in['regionId']]) || ($sec['regionIds'] && !in_array($in['regionId'], $sec['regionIds'], true))) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_section_region')], 422);
            }
            if (RealEstateAgency::get('users/' . $uid)) {
                return response()->json(['ok' => false, 'message' => trans('lang.re_signup_exists'), 'keep' => true], 409);
            }
            RealEstateAgency::registerOwner($uid, (string)$claims['email'], $in, $sec['name'], RealEstateAgency::ownerAutoVerify());
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'message' => trans('lang.re_save_failed')], 500);
        }
        session()->flash('re_login_ok', trans('lang.reo_signup_done'));
        return response()->json(['ok' => true, 'redirect' => route('login')]);
    }

    /* ------------------------------------------------------------ the owner's pages */

    public function dashboard(Request $request)
    {
        $owner = $request->attributes->get('reOwner');
        $error = null;
        $props = $reqs = [];
        $docs = ['rows' => [], 'complete' => false];
        try {
            $props = RealEstateAgency::ownerProperties($owner['id']);
            $reqs = RealEstateAgency::ownerRequests($owner['id']);
            $docs = RealEstateAgency::ownerDocuments($owner['id'], RealEstateAgency::ownerDocumentsAsked());
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $byStatus = [];
        foreach ($props as $p) {
            $s = (string)($p['status'] ?? 'draft');
            $byStatus[$s] = ($byStatus[$s] ?? 0) + 1;
        }
        $byAgency = count(array_filter($props, function ($p) { return ($p['managedBy'] ?? '') === 'agency'; }));
        // the requests the owner answers: on the properties no agency manages for them
        $newRequests = count(array_filter($reqs, function ($r) { return ($r['status'] ?? 'new') === 'new' && (string)($r['agencyId'] ?? '') === ''; }));
        return view('realestate.owner.dashboard', compact('byStatus', 'byAgency', 'newRequests', 'docs', 'error')
            + ['propertyCount' => count($props), 'requestCount' => count($reqs)]);
    }

    public function profile(Request $request)
    {
        $owner = $request->attributes->get('reOwner');
        $sectionName = implode(', ', array_filter(array_map('strval', (array)($owner['sectionNames'] ?? []))));
        $regionChoices = $regionCountries = $regionPhones = [];
        try {
            // the owner changes their region here (user, 9 Dec); only the regions of their Real Estate section
            [$regionChoices, $regionCountries, $regionPhones] = RealEstateAgency::regionChoices(self::sectionOf($owner), (string)($owner['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        return view('realestate.owner.profile', compact('sectionName', 'regionChoices', 'regionCountries', 'regionPhones') + ['localPhone' => RealEstateAgency::localPhone($owner)]);
    }

    /** The owner's Real Estate section (the first of sectionIds that is one; '' when none is). */
    protected static function sectionOf(array $owner)
    {
        foreach ((array)($owner['sectionIds'] ?? []) as $sid) {
            if (is_string($sid) && preg_match(RealEstateAgency::ID, $sid)) {
                $s = RealEstateAgency::get('sections/' . $sid);
                if (($s['serviceTypeFlag'] ?? '') === RealEstateAgency::FLAG) {
                    return $sid;
                }
            }
        }
        return '';
    }

    public function saveProfile(Request $request)
    {
        $owner = $request->attributes->get('reOwner');
        $data = $request->validate([
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'profilePictureURL' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'zipCode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 \-]{1,20}$/'],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'regionId' => ['required', 'string', 'regex:' . RealEstateAgency::ID],
        ]);
        try {
            [$regionChoices] = RealEstateAgency::regionChoices(self::sectionOf($owner), (string)($owner['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        if (!isset($regionChoices[$data['regionId']])) {
            return back()->withInput()->with('re_error', trans('lang.re_signup_section_region'));
        }
        $cc = '+' . ltrim($data['countryCode'], '+');
        $old = is_array($owner['ownerAddress'] ?? null) ? $owner['ownerAddress'] : [];
        $address = RealEstateAgency::ownerAddress($data);
        if ($address['location'] === null && $address['address'] === trim((string)($old['address'] ?? ''))) {
            $address['location'] = $old['location'] ?? null;   // the same address, typed again without choosing it
        }
        try {
            RealEstateAgency::commit([['path' => 'users/' . $owner['id'], 'mode' => 'update', 'fields' => [
                'firstName' => trim($data['firstName']), 'lastName' => trim((string)($data['lastName'] ?? '')),
                'countryCode' => $cc, 'phoneNumber' => $cc . preg_replace('/\s+/', '', $data['phoneNumber']),
                'profilePictureURL' => (string)($data['profilePictureURL'] ?? ''), 'ownerAddress' => $address, 'regionId' => $data['regionId'],
            ]]]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('reo.profile')->with('re_ok', trans('lang.reo_profile_saved'));
    }

    public function documents(Request $request)
    {
        $owner = $request->attributes->get('reOwner');
        $error = null;
        $docs = ['rows' => [], 'complete' => false];
        try {
            $docs = RealEstateAgency::ownerDocuments($owner['id'], RealEstateAgency::ownerDocumentsAsked());
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('realestate.owner.documents', compact('docs', 'error'));
    }

    /** One document sent: its images are in Firebase Storage, their https links come here (front and / or back). */
    public function saveDocument(Request $request, $docId)
    {
        $owner = $request->attributes->get('reOwner');
        $front = (string)$request->input('frontImage', '');
        $back = (string)$request->input('backImage', '');
        foreach ([$front, $back] as $url) {
            if ($url !== '' && (!preg_match('#^https://firebasestorage\.googleapis\.com/#', $url) || strlen($url) > 1000)) {
                return redirect()->route('reo.documents')->with('re_error', trans('lang.re_doc_bad_link'));
            }
        }
        try {
            $asked = RealEstateAgency::ownerDocumentsAsked();
            $doc = $asked[$docId] ?? null;
            if (!$doc) {
                return redirect()->route('reo.documents')->with('re_error', trans('lang.re_doc_unknown'));
            }
            if (($front === '' || !$doc['frontSide']) && ($back === '' || !$doc['backSide'])) {
                return redirect()->route('reo.documents')->with('re_error', trans('lang.re_doc_bad_link'));
            }
            RealEstateAgency::sendOwnerDocument($owner['id'], (string)$docId, $doc['frontSide'] ? $front : '', $doc['backSide'] ? $back : '');
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('reo.documents')->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('reo.documents')->with('re_ok', trans('lang.re_doc_sent'));
    }
}
