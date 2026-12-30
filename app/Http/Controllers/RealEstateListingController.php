<?php

namespace App\Http\Controllers;

use App\Services\RealEstateAgency;
use App\Services\RealEstateListing;
use Illuminate\Http\Request;

/**
 * Spideli Real Estate in the Store panel, part 2 (user, 9 Dec): properties (add, edit, photos, proof of ownership, send
 * for review) and the clients' requests (answer), for an agency (its owner and its agents, routes re.*) and for a
 * property owner (routes reo.*). The lister comes from the middleware (re.agency / re.owner).
 */
class RealEstateListingController extends Controller
{
    /** [who, route prefix, header view, storage folder key]. */
    protected function who(Request $request)
    {
        if ($request->attributes->has('reAgency')) {
            $a = $request->attributes->get('reAgency');
            return [RealEstateListing::whoAgency($a, $request->attributes->get('reUser')), 're.', 'realestate._top', $a['id']];
        }
        $o = $request->attributes->get('reOwner');
        return [RealEstateListing::whoOwner($o, RealEstateOwnerController::sectionOf($o)), 'reo.', 'realestate.owner._top', $o['id']];
    }

    protected function common(array $who)
    {
        [, $regionId] = RealEstateListing::place($who);
        return [RealEstateAgency::settings($regionId), RealEstateAgency::currencyOf($regionId), RealEstateAgency::types()];
    }

    /* ------------------------------------------------------------ properties */

    public function properties(Request $request)
    {
        [$who, $rp, $top] = $this->who($request);
        $rows = $types = [];
        $error = null;
        try {
            $rows = RealEstateListing::properties($who);
            $types = RealEstateAgency::types();
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $filter = (string)$request->query('status', '');
        if ($filter !== '') {
            $rows = array_filter($rows, function ($p) use ($filter) { return ($p['status'] ?? 'draft') === $filter; });
        }
        return view('realestate.properties.index', compact('rows', 'types', 'rp', 'top', 'error', 'filter', 'who'));
    }

    public function create(Request $request)
    {
        return $this->form($request, null);
    }

    public function edit(Request $request, $id)
    {
        [$who, $rp] = $this->who($request);
        try {
            $p = RealEstateListing::property($who, $id);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route($rp . 'properties')->with('re_error', trans('lang.re_read_error'));
        }
        if (!$p) {
            return redirect()->route($rp . 'properties')->with('re_error', trans('lang.re_not_found'));
        }
        return $this->form($request, $p);
    }

    protected function form(Request $request, array $p = null)
    {
        [$who, $rp, $top, $folder] = $this->who($request);
        $settings = RealEstateAgency::settings('');
        $currency = '';
        $types = [];
        $proof = null;
        $country = '';
        $error = null;
        try {
            [$settings, $currency, $types] = $this->common($who);
            $proof = $p ? RealEstateListing::ownership($p['id']) : null;
            [, $regionId] = RealEstateListing::place($who);
            $reg = preg_match(RealEstateAgency::ID, $regionId) ? RealEstateAgency::get('regions/' . $regionId) : null;
            $country = preg_match('/^[A-Za-z]{2}$/', (string)($reg['countryCode'] ?? '')) ? strtoupper($reg['countryCode']) : '';
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $editable = $p ? RealEstateListing::editable($who, $p) : true;
        $approved = RealEstateListing::approved($who);
        return view('realestate.properties.form', compact('p', 'settings', 'currency', 'types', 'proof', 'country', 'error', 'editable', 'approved', 'rp', 'top', 'folder', 'who'));
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function update(Request $request, $id)
    {
        [$who, $rp] = $this->who($request);
        try {
            $p = RealEstateListing::property($who, $id);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        if (!$p) {
            return redirect()->route($rp . 'properties')->with('re_error', trans('lang.re_not_found'));
        }
        if (!RealEstateListing::editable($who, $p)) {
            return redirect()->route($rp . 'properties.edit', $id)->with('re_error', trans('lang.re_err_locked'));
        }
        return $this->save($request, $p);
    }

    protected function save(Request $request, array $p = null)
    {
        [$who, $rp] = $this->who($request);
        $send = $request->input('action') === 'send';
        try {
            [$settings, $currency, $types] = $this->common($who);
            $oldProof = $p ? RealEstateListing::ownership($p['id']) : null;
            [$fields, $proof, $errors] = RealEstateListing::form($request->all(), $settings, $currency, $types, $send, $oldProof);
            if ($errors) {
                return back()->withInput()->with('re_errors', $errors);
            }
            [$id, $status] = RealEstateListing::save($who, $p, $fields, $proof, $send, $settings, $oldProof);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route($rp . 'properties.edit', $id)->with('re_ok', trans('lang.re_saved_' . $status));
    }

    /* ------------------------------------------------------------ requests */

    public function requests(Request $request)
    {
        [$who, $rp, $top] = $this->who($request);
        $rows = $props = $names = [];
        $error = null;
        try {
            $rows = RealEstateListing::requests($who);
            foreach ($rows as $r) {
                $pid = (string)($r['propertyId'] ?? '');
                if ($pid !== '' && !isset($props[$pid]) && preg_match(RealEstateAgency::ID, $pid)) {
                    $props[$pid] = RealEstateAgency::get('re_properties/' . $pid) ?: [];
                }
                $cid = (string)($r['clientId'] ?? '');
                if ($cid !== '' && !isset($names[$cid])) {
                    $names[$cid] = RealEstateListing::clientName($cid);
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $filter = (string)$request->query('status', '');
        if ($filter !== '') {
            $rows = array_filter($rows, function ($r) use ($filter) { return ($r['status'] ?? 'new') === $filter; });
        }
        return view('realestate.requests.index', compact('rows', 'props', 'names', 'rp', 'top', 'error', 'filter'));
    }

    public function request(Request $request, $id)
    {
        [$who, $rp, $top] = $this->who($request);
        try {
            $r = RealEstateListing::request($who, $id);
            if (!$r) {
                return redirect()->route($rp . 'requests')->with('re_error', trans('lang.re_not_found'));
            }
            $p = preg_match(RealEstateAgency::ID, (string)($r['propertyId'] ?? '')) ? RealEstateAgency::get('re_properties/' . $r['propertyId']) : null;
            $client = RealEstateListing::clientName((string)($r['clientId'] ?? ''));
            // the client's phone to arrange the visit (user, 9 Dec); not once the client has cancelled
            $phone = ($r['status'] ?? 'new') === 'cancelled' ? '' : RealEstateListing::clientPhone((string)($r['clientId'] ?? ''));
            $types = RealEstateAgency::types();
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route($rp . 'requests')->with('re_error', trans('lang.re_read_error'));
        }
        $next = RealEstateListing::nextStatuses($r);
        return view('realestate.requests.show', compact('r', 'p', 'client', 'phone', 'types', 'next', 'rp', 'top'));
    }

    /** F100 (V5 / P1): accept or refuse the client's proof of a visit fee paid outside Spideli. */
    public function proof(Request $request, $id)
    {
        [$who, $rp] = $this->who($request);
        try {
            $r = RealEstateListing::request($who, $id);
            if (!$r) {
                return redirect()->route($rp . 'requests')->with('re_error', trans('lang.re_not_found'));
            }
            $err = RealEstateListing::decideProof($who, $r, $request->input('decision') === 'accept', (string)$request->input('reason', ''));
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        if ($err !== '') {
            return back()->withInput()->with('re_error', $err);
        }
        return redirect()->route($rp . 'requests.show', $id)->with('re_ok', trans($request->input('decision') === 'accept' ? 'lang.re_visit_proof_accepted' : 'lang.re_visit_proof_refused_done'));
    }

    public function answer(Request $request, $id)
    {
        [$who, $rp] = $this->who($request);
        try {
            $r = RealEstateListing::request($who, $id);
            if (!$r) {
                return redirect()->route($rp . 'requests')->with('re_error', trans('lang.re_not_found'));
            }
            $err = RealEstateListing::answer($who, $r, $request->all());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('re_error', trans('lang.re_save_failed'));
        }
        if ($err !== '') {
            return back()->withInput()->with('re_error', $err);
        }
        return redirect()->route($rp . 'requests.show', $id)->with('re_ok', trans('lang.re_answer_saved'));
    }
}
