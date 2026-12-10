<?php

namespace App\Http\Controllers;

use App\Services\RealEstateStatement as S;
use Illuminate\Http\Request;

/**
 * Real Estate RE9 in the Store panel (client's answers 10 Dec, D16 / D17; user D30-D32): the property owner's monthly
 * statements (property-owner/statements) and the agency's monthly report for its owner (real-estate/reports), any past month,
 * with a Print / PDF button. App\Services\RealEstateStatement.
 */
class RealEstateStatementController extends Controller
{
    public function owner(Request $request)
    {
        $o = $request->attributes->get('reOwner');
        $data = null;
        $error = null;
        try {
            $data = S::owner((string)$o['id'], (string)$request->query('month', ''));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $months = S::months(24);
        $name = trim(($o['firstName'] ?? '') . ' ' . ($o['lastName'] ?? ''));
        return view('realestate.statements.owner', compact('data', 'months', 'error', 'name'));
    }

    public function agency(Request $request)
    {
        $a = $request->attributes->get('reAgency');
        $data = null;
        $error = null;
        try {
            $data = S::agency((string)$a['id'], (string)$request->query('month', ''));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $months = S::months(24);
        $name = (string)($a['name'] ?? '');
        return view('realestate.statements.agency', compact('data', 'months', 'error', 'name'));
    }
}
