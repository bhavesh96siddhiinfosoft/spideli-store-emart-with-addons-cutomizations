<?php

namespace App\Services;

/**
 * Spideli Real Estate in the Store panel, part 2 (user, 9 Dec): the properties of an agency or of a property owner, and
 * the clients' requests they answer. Same data as the admin and the website (app spec RE §2.5 / §2.6):
 *
 *   re_properties/{id}                     the listing; the panel writes "draft" or "pending" (sent for review), and
 *                                          "published" only when the region does not review properties AND the lister
 *                                          is approved AND the proof is there (the admin's publish rule). The admin's
 *                                          fields (review, refusedReason, publishedAt, featured) are never written here,
 *                                          except featured = false when a published property goes back to review.
 *   re_properties/{id}/private/ownership   the proof of ownership {url, type, uploadedAt} (never public)
 *   re_requests/{id}                       the agency / owner moves it on (ANSWER_FLOW) with answer {text, visitAt, …}
 *
 * "Who" is ['kind' => 'agency', 'agency' => re_agencies doc, 'user' => users doc] or ['kind' => 'owner', 'owner' => users
 * doc, 'sectionId' => their Real Estate section]. REST through RealEstateAgency (service account).
 */
class RealEstateListing
{
    const LOCKED = ['rented', 'sold', 'archived'];
    const FEATURE_NUMBERS = ['area', 'landArea', 'bedrooms', 'bathrooms', 'floors'];
    const FEATURE_FLAGS = ['furnished', 'parking', 'water', 'electricity'];
    const STORAGE = '#^https://firebasestorage\.googleapis\.com/#';

    /* ------------------------------------------------------------ who */

    public static function whoAgency(array $agency, array $user)
    {
        return ['kind' => 'agency', 'agency' => $agency, 'user' => $user];
    }

    public static function whoOwner(array $owner, $sectionId)
    {
        return ['kind' => 'owner', 'owner' => $owner, 'sectionId' => (string)$sectionId];
    }

    /** [sectionId, regionId] the new properties of this lister go to. */
    public static function place(array $who)
    {
        return $who['kind'] === 'agency'
            ? [(string)($who['agency']['sectionId'] ?? ''), (string)($who['agency']['regionId'] ?? '')]
            : [(string)$who['sectionId'], (string)($who['owner']['regionId'] ?? '')];
    }

    /** Approved as the admin's publish rule checks it: the agency's verification, or the owner's documents. */
    public static function approved(array $who)
    {
        return $who['kind'] === 'agency'
            ? ($who['agency']['verification']['status'] ?? 'pending') === 'approved'
            : RealEstateAgency::ownerApproved($who['owner']);
    }

    /* ------------------------------------------------------------ properties */

    /** The lister's properties, the latest first. An owner also sees the ones an agency manages for them (read-only). */
    public static function properties(array $who)
    {
        return $who['kind'] === 'agency' ? RealEstateAgency::properties($who['agency']['id']) : RealEstateAgency::ownerProperties($who['owner']['id']);
    }

    /** One property of the lister (null when it is not theirs). */
    public static function property(array $who, $id)
    {
        if (!is_string($id) || !preg_match(RealEstateAgency::ID, $id)) {
            return null;
        }
        $p = RealEstateAgency::get('re_properties/' . $id);
        if (!$p) {
            return null;
        }
        $mine = $who['kind'] === 'agency' ? ($p['agencyId'] ?? '') === $who['agency']['id'] : ($p['ownerId'] ?? '') === $who['owner']['id'];
        return $mine ? $p + ['id' => $id] : null;
    }

    /** Whether the lister may change it: not rented / sold / archived; an owner does not edit what an agency manages. */
    public static function editable(array $who, array $p)
    {
        if (in_array($p['status'] ?? '', self::LOCKED, true)) {
            return false;
        }
        return $who['kind'] === 'agency' || ($p['managedBy'] ?? 'owner') === 'owner';
    }

    public static function ownership($id)
    {
        return RealEstateAgency::get('re_properties/' . $id . '/private/ownership');
    }

    /**
     * The form read and checked: [fields (the listing's own fields), proof ['type', 'url'] or null, errors [message]].
     * Amounts in the currency's unit (whole for XAF, XOF, GNF, RWF). $send = sent for review: then the photos and the proof
     * of ownership are required too.
     */
    public static function form(array $in, array $settings, $currency, array $types, $send, array $oldProof = null)
    {
        $e = [];
        $s = function ($k, $max) use ($in) { return mb_substr(trim((string)($in[$k] ?? '')), 0, $max); };
        $title = $s('title', 120);
        if ($title === '') {
            $e[] = trans('lang.re_err_title');
        }
        $typeId = (string)($in['typeId'] ?? '');
        if (!isset($types[$typeId])) {
            $e[] = trans('lang.re_err_type');
        }
        $purpose = (string)($in['purpose'] ?? '');
        if (!in_array($purpose, RealEstateAgency::PURPOSES, true)) {
            $e[] = trans('lang.re_err_purpose');
            $purpose = 'rent';
        }
        $money = function ($k) use ($in, $currency) {
            $v = $in[$k] ?? '';
            return $v === '' || $v === null ? null : RealEstateAgency::money($v, $currency);
        };
        $rent = null;
        $sale = null;
        if (in_array($purpose, ['rent', 'both'], true)) {
            $amount = $money('rentAmount');
            if (!$amount) {
                $e[] = trans('lang.re_err_rent');
            }
            $dm = $in['depositMonths'] ?? '';
            $rent = ['amount' => $amount ?: 0, 'depositMonths' => is_numeric($dm) && $dm >= 0 && $dm <= 24 ? (int)$dm : 0, 'charges' => $money('charges') ?: 0];
        }
        if (in_array($purpose, ['sale', 'both'], true)) {
            $onRequest = !empty($in['onRequest']);
            $price = $money('salePrice');
            if (!$onRequest && !$price) {
                $e[] = trans('lang.re_err_price');
            }
            $sale = ['price' => $onRequest ? null : ($price ?: 0), 'onRequest' => $onRequest];
        }
        // F100 (V1): the visit fee the client pays to confirm a planned visit; empty or 0 = a free visit
        $visitFee = 0;
        if (($in['visitFee'] ?? '') !== '' && ($in['visitFee'] ?? null) !== null) {
            $vf = RealEstateAgency::money($in['visitFee'], $currency);
            if ($vf === null || $vf > 100000000) {
                $e[] = trans('lang.re_err_visit_fee');
            } else {
                $visitFee = $vf;
            }
        }
        $features = [];
        foreach (self::FEATURE_NUMBERS as $k) {
            $v = $in[$k] ?? '';
            if ($v !== '' && $v !== null) {
                if (!is_numeric($v) || $v < 0 || $v > 10000000) {
                    $e[] = trans('lang.re_err_number', ['field' => trans('lang.re_f_' . $k)]);
                    continue;
                }
                $features[$k] = in_array($k, ['area', 'landArea'], true) ? RealEstateAgency::num(round((float)$v, 2)) : (int)$v;
            }
        }
        foreach (self::FEATURE_FLAGS as $k) {
            $features[$k] = !empty($in[$k]);
        }
        $features['other'] = array_values(array_slice(array_filter(array_map(function ($x) { return mb_substr(trim($x), 0, 60); },
            explode(',', (string)($in['otherFeatures'] ?? ''))), 'strlen'), 0, 20));
        $photos = [];
        foreach ((array)($in['photos'] ?? []) as $u) {
            if (is_string($u) && $u !== '') {
                if (!preg_match(self::STORAGE, $u) || strlen($u) > 1000) {
                    $e[] = trans('lang.re_doc_bad_link');
                    break;
                }
                if (!in_array($u, $photos, true)) {
                    $photos[] = $u;
                }
            }
        }
        if (count($photos) > $settings['maxPhotos']) {
            $e[] = trans('lang.re_err_photos_max', ['n' => $settings['maxPhotos']]);
        }
        if ($send && !$photos) {
            $e[] = trans('lang.re_err_photos');
        }
        $video = $s('videoUrl', 500);
        if ($video !== '' && !preg_match('#^https://#i', $video)) {
            $e[] = trans('lang.re_err_video');
        }
        $available = null;
        if (($in['availableFrom'] ?? '') !== '') {
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$in['availableFrom'], new \DateTimeZone(config('app.timezone')));
            if (!$d) {
                $e[] = trans('lang.re_err_date');
            } else {
                $available = $d->setTimezone(new \DateTimeZone('UTC'));
            }
        }
        $address = $s('address', 300);
        if ($address === '') {
            $e[] = trans('lang.re_err_address');
        }
        $proof = null;
        $proofUrl = (string)($in['proofUrl'] ?? '');
        $proofType = (string)($in['proofType'] ?? '');
        if ($proofUrl !== '') {
            if (!preg_match(self::STORAGE, $proofUrl) || strlen($proofUrl) > 1000) {
                $e[] = trans('lang.re_doc_bad_link');
            } elseif (!in_array($proofType, $settings['ownershipProofs'], true)) {
                $e[] = trans('lang.re_err_proof_type');
            } else {
                $proof = ['type' => $proofType, 'url' => $proofUrl];
            }
        }
        if ($send && !$proof && empty($oldProof['url'])) {
            $e[] = trans('lang.re_err_proof');
        }
        $fields = [
            'title' => $title, 'typeId' => $typeId, 'purpose' => $purpose, 'description' => $s('description', 5000),
            'rent' => $rent, 'sale' => $sale,
            'address' => ['address' => $address, 'locality' => $s('district', 120), 'landmark' => $s('landmark', 160)],
            'city' => $s('city', 80), 'district' => $s('district', 120), 'location' => RealEstateAgency::location($in),
            'features' => $features, 'photos' => $photos, 'videoUrl' => $video, 'availableFrom' => $available, 'currency' => (string)$currency,
            'visitFee' => $visitFee,
        ];
        return [$fields, $proof, array_values(array_unique($e))];
    }

    /**
     * Saves a property (new when $old is null): the listing (create, or update of its own fields only) and, when a new
     * proof was sent, the private proof, in one commit. Returns [id, status].
     */
    public static function save(array $who, ?array $old, array $fields, ?array $proof, $send, array $settings, ?array $oldProof)
    {
        $hasProof = $proof !== null || !empty($oldProof['url']);
        $status = RealEstateAgency::nextStatus((string)($old['status'] ?? ''), (bool)$send, $settings['reviewProperties'], self::approved($who) && $hasProof);
        if ($status === null) {
            throw new \RuntimeException('locked');
        }
        $id = $old['id'] ?? ('rep_' . (int)round(microtime(true) * 1000) . '_' . strtolower(substr(preg_replace('/[^a-z0-9]/i', '', RealEstateAgency::newId()), 0, 10)));
        $fields['status'] = $status;
        $fields['updatedAt'] = true;
        if (($old['status'] ?? '') === 'published' && $status !== 'published') {
            $fields['featured'] = false;   // as the admin does when a property leaves "published"
        }
        if ($status === 'published' && empty($old['publishedAt'])) {
            $fields['publishedAt'] = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        }
        if ($old === null) {
            [$sectionId, $regionId] = self::place($who);
            $fields += ['id' => $id, 'sectionId' => $sectionId, 'regionId' => $regionId, 'featured' => false, 'createdAt' => true,
                'managedBy' => $who['kind'] === 'agency' ? 'agency' : 'owner',
                'agencyId' => $who['kind'] === 'agency' ? $who['agency']['id'] : '',
                'agentId' => $who['kind'] === 'agency' ? (string)$who['user']['id'] : '',
                'ownerId' => $who['kind'] === 'owner' ? $who['owner']['id'] : '',
                'createdBy' => ($who['kind'] === 'agency' ? 'agency:' . $who['user']['id'] : 'owner:' . $who['owner']['id'])];
        }
        $writes = [['path' => 're_properties/' . $id, 'mode' => $old === null ? 'create' : 'update', 'fields' => $fields]];
        if ($proof !== null) {
            $writes[] = ['path' => 're_properties/' . $id . '/private/ownership', 'mode' => 'merge', 'fields' => $proof + [
                'uploadedAt' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
                'uploadedBy' => $who['kind'] === 'agency' ? 'agency:' . $who['user']['id'] : 'owner:' . $who['owner']['id']]];
        }
        RealEstateAgency::commit($writes);
        return [$id, $status];
    }

    /* ------------------------------------------------------------ requests */

    /** The requests this lister answers: an agency's, or an owner's on the properties no agency manages. Latest first. */
    public static function requests(array $who)
    {
        if ($who['kind'] === 'agency') {
            return RealEstateAgency::requests($who['agency']['id']);
        }
        return array_filter(RealEstateAgency::ownerRequests($who['owner']['id']), function ($r) { return (string)($r['agencyId'] ?? '') === ''; });
    }

    public static function request(array $who, $id)
    {
        if (!is_string($id) || !preg_match(RealEstateAgency::ID, $id)) {
            return null;
        }
        $r = RealEstateAgency::get('re_requests/' . $id);
        if (!$r) {
            return null;
        }
        $mine = $who['kind'] === 'agency' ? ($r['agencyId'] ?? '') === $who['agency']['id']
            : ($r['ownerId'] ?? '') === $who['owner']['id'] && (string)($r['agencyId'] ?? '') === '';
        return $mine ? $r + ['id' => $id] : null;
    }

    /**
     * The statuses the lister may move a request to now ([] = nothing to do). A paid estimate can only be answered (done
     * with a range) or refused; an estimate not paid (yet) cannot be touched (the website server handles its payment).
     */
    public static function nextStatuses(array $r)
    {
        $next = RealEstateAgency::ANSWER_FLOW[$r['status'] ?? 'new'] ?? [];
        if (($r['kind'] ?? '') === 'estimate') {
            return ($r['paymentStatus'] ?? 'unpaid') === 'paid' ? array_values(array_intersect($next, ['in_progress', 'done', 'refused'])) : [];
        }
        return $next;
    }

    /** Checks and writes an answer. Returns an error message, or '' when saved. */
    public static function answer(array $who, array $r, array $in)
    {
        $status = (string)($in['status'] ?? '');
        if (!in_array($status, self::nextStatuses($r), true)) {
            return trans('lang.re_err_answer_status');
        }
        $text = mb_substr(trim((string)($in['text'] ?? '')), 0, 2000);
        if ($status === 'refused' && $text === '') {
            return trans('lang.re_reason_required');
        }
        $answer = ['text' => $text];
        if ($status === 'visit_planned') {
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', (string)($in['visitAt'] ?? ''), new \DateTimeZone(config('app.timezone')));
            if (!$d) {
                return trans('lang.re_err_visit_at');
            }
            $answer['visitAt'] = $d->setTimezone(new \DateTimeZone('UTC'));
        } elseif (($r['answer']['visitAt'] ?? null) instanceof \DateTimeInterface) {
            $answer['visitAt'] = $r['answer']['visitAt'];   // a planned visit stays shown
        }
        if (($r['kind'] ?? '') === 'estimate' && $status === 'done') {
            $cur = (string)($r['currency'] ?? '');
            $min = RealEstateAgency::money($in['estimateMin'] ?? '', $cur);
            $max = RealEstateAgency::money($in['estimateMax'] ?? '', $cur);
            if (!$min || !$max || $max < $min) {
                return trans('lang.re_err_estimate');
            }
            $answer['estimateMin'] = $min;
            $answer['estimateMax'] = $max;
        }
        $by = $who['kind'] === 'agency' ? 'agency:' . $who['user']['id'] : 'owner:' . $who['owner']['id'];
        $answer['by'] = $by;
        if (($r['kind'] ?? '') === 'estimate' && in_array($status, ['done', 'refused'], true)) {
            return self::answerEstimate($r['id'], $status, $answer);
        }
        $extra = [];
        if (($r['kind'] ?? '') === 'visit' && $status === 'visit_planned') {
            $fee = self::visitFeeFor($who, $r, $answer['visitAt']);
            if (is_string($fee)) {
                return $fee;   // an error
            }
            $extra = $fee;
        }
        if (($r['kind'] ?? '') === 'visit' && $status === 'refused' && (string)($r['visitPayment']['status'] ?? '') === 'paid') {
            return self::refuseRefund($r['id'], $answer);   // V6: a paid visit cancelled by the agency / owner: the client refunded in full
        }
        RealEstateAgency::commit([['path' => 're_requests/' . $r['id'], 'mode' => 'update', 'fields' => [
            'status' => $status, 'answer' => $answer, 'answeredAt' => true, 'updatedAt' => true,
        ] + $extra]]);
        return '';
    }

    /* ------------------------------------------------------------ F100: visit fees (docs/RE-VISIT-FEES-PLAN.md) */

    const VISIT_HOURS_BEFORE = 48;       // V5: unpaid this long before the visit = cancelled (admin job)
    const VISIT_SHORT_NOTICE_HOURS = 2;  // P3: planned less than 48 h ahead: until 2 h before

    /** V5 / P3: the client pays (or sends a proof) by then. */
    public static function visitPayBy(\DateTimeInterface $visitAt, \DateTimeInterface $now)
    {
        $v = \DateTimeImmutable::createFromInterface($visitAt);
        return $v->getTimestamp() - $now->getTimestamp() >= self::VISIT_HOURS_BEFORE * 3600
            ? $v->modify('-' . self::VISIT_HOURS_BEFORE . ' hours') : $v->modify('-' . self::VISIT_SHORT_NOTICE_HOURS . ' hours');
    }

    /**
     * The fields a planned visit gets when its property has a visit fee: visitFee (amount, currency, the region's commission,
     * who is paid) and visitPayment (unpaid, payBy), visitPlannedAt. [] for a free visit; an error message when the visit is
     * too soon to be paid in time.
     */
    public static function visitFeeFor(array $who, array $r, \DateTimeInterface $visitAt)
    {
        $p = preg_match(RealEstateAgency::ID, (string)($r['propertyId'] ?? '')) ? RealEstateAgency::get('re_properties/' . $r['propertyId']) : null;
        $amount = is_numeric($p['visitFee'] ?? null) ? (float)$p['visitFee'] : 0.0;
        if (!$p || $amount <= 0) {
            return [];
        }
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $payBy = self::visitPayBy($visitAt, $now);
        if ($payBy <= $now) {
            return trans('lang.re_err_visit_too_soon', ['h' => self::VISIT_SHORT_NOTICE_HOURS]);
        }
        $cur = (string)($p['currency'] ?? '');
        $d = in_array(strtoupper($cur), RealEstateAgency::ZERO_DECIMAL, true) ? 0 : 2;
        $pct = RealEstateAgency::settings((string)($p['regionId'] ?? ($r['regionId'] ?? '')))['visitFeeCommissionPercent'];
        if ($who['kind'] === 'agency') {
            $payeeType = 'agency';
            $payee = (string)($who['agency']['authorId'] ?? '');
        } else {
            $payeeType = 'owner';
            $payee = (string)$who['owner']['id'];
        }
        if (!preg_match(RealEstateAgency::ID, $payee)) {
            return trans('lang.re_err_visit_fee_payee');
        }
        return [
            'visitFee' => ['amount' => RealEstateAgency::num(round($amount, $d)), 'currency' => $cur, 'commissionPercent' => RealEstateAgency::num($pct),
                'commission' => RealEstateAgency::num(round($amount * $pct / 100, $d)), 'payeeType' => $payeeType, 'payeeUid' => $payee],
            'visitPayment' => ['status' => 'unpaid', 'payBy' => $payBy],
            'visitPlannedAt' => $now,
        ];
    }

    /**
     * V6 / P2: the agency or owner cancels (refuses) a visit the client paid through Spideli, in ONE transaction: the client
     * gets the whole fee back, the payee's share is taken back (its balance may go below 0), Spideli's commission returned;
     * the wallet lines have fixed ids (the admin's no-show refund uses the same ones: never refunded twice).
     */
    public static function refuseRefund($id, array $answer)
    {
        $res = RealEstateAgency::transact(function ($read) use ($id, $answer) {
            $q = $read(['re_requests/' . $id])['re_requests/' . $id];
            if (!$q || ($q['kind'] ?? '') !== 'visit' || ($q['status'] ?? '') !== 'visit_planned' || (string)($q['visitPayment']['status'] ?? '') !== 'paid') {
                return ['writes' => [], 'result' => 'changed'];
            }
            $fee = (array)($q['visitFee'] ?? []);
            $cur = strtoupper((string)($fee['currency'] ?? ''));
            $d = in_array($cur, RealEstateAgency::ZERO_DECIMAL, true) ? 0 : 2;
            $amount = round((float)($fee['amount'] ?? 0), $d);
            $share = round($amount - (float)($fee['commission'] ?? 0), $d);
            $client = (string)($q['clientId'] ?? '');
            $payee = (string)($fee['payeeUid'] ?? '');
            $u = $read(['users/' . $client, 'users/' . $payee]);
            if (!$u['users/' . $client] || !$u['users/' . $payee] || $amount <= 0) {
                throw new \RuntimeException('Real Estate visit ' . $id . ': the client or the payee is missing');
            }
            $num = function ($v) { return is_numeric($v) ? (float)$v : 0.0; };
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $line = ['payment_method' => 'Wallet', 'payment_status' => 'success', 'order_id' => $id, 'date' => true, 'serviceType' => RealEstateAgency::FLAG];
            return ['result' => '', 'writes' => [
                ['path' => 'users/' . $client, 'mode' => 'update', 'fields' => ['wallet_amount' => RealEstateAgency::num(round($num($u['users/' . $client]['wallet_amount'] ?? 0) + $amount, $d))]],
                ['path' => 'users/' . $payee, 'mode' => 'update', 'fields' => ['wallet_amount' => RealEstateAgency::num(round($num($u['users/' . $payee]['wallet_amount'] ?? 0) - $share, $d))]],
                ['path' => 'wallet/re_visit_refund_' . $id . '_c', 'mode' => 'create', 'fields' => $line + ['id' => 're_visit_refund_' . $id . '_c', 'user_id' => $client,
                    'amount' => RealEstateAgency::num($amount), 'isTopUp' => true, 'transactionUser' => 'user', 'note' => 'Real Estate visit fee refunded']],
                ['path' => 'wallet/re_visit_refund_' . $id . '_p', 'mode' => 'create', 'fields' => $line + ['id' => 're_visit_refund_' . $id . '_p', 'user_id' => $payee,
                    'amount' => RealEstateAgency::num($share), 'isTopUp' => false, 'transactionUser' => 'driver', 'note' => 'Real Estate visit fee taken back (refund)']],
                ['path' => 're_requests/' . $id, 'mode' => 'update', 'fields' => ['status' => 'refused', 'answer' => $answer, 'answeredAt' => true, 'updatedAt' => true,
                    'visitPayment.status' => 'refunded', 'visitPayment.refundedAt' => $now, 'visitPayment.refundReason' => 'payee_cancelled']],
            ]];
        });
        return $res === 'changed' ? trans('lang.re_err_answer_status') : '';
    }

    /**
     * V5 / P1: the agency or owner accepts or refuses the client's proof of an outside payment. Accepted = "paid_outside" (the
     * visit confirmed; Spideli's commission owed by the payee, marked received by the admin); refused (with a reason) = back to
     * "unpaid" (the client may pay or send another proof before the deadline). Returns '' or an error message.
     */
    public static function decideProof(array $who, array $r, $accept, $reason)
    {
        if (($r['kind'] ?? '') !== 'visit' || ($r['status'] ?? '') !== 'visit_planned' || (string)($r['visitPayment']['status'] ?? '') !== 'proof_sent') {
            return trans('lang.re_err_answer_status');
        }
        $reason = mb_substr(trim((string)$reason), 0, 300);
        if (!$accept && $reason === '') {
            return trans('lang.re_reason_required');
        }
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $by = $who['kind'] === 'agency' ? 'agency:' . $who['user']['id'] : 'owner:' . $who['owner']['id'];
        $commission = (float)($r['visitFee']['commission'] ?? 0);
        $fields = $accept
            ? ['visitPayment.status' => 'paid_outside', 'visitPayment.paidAt' => $now, 'visitPayment.method' => 'outside',
               'visitPayment.proof.decidedAt' => $now, 'visitPayment.proof.decidedBy' => $by]
              + ($commission > 0 ? ['visitPayment.commissionOwed' => RealEstateAgency::num($commission), 'visitPayment.commissionStatus' => 'owed'] : [])
            : ['visitPayment.status' => 'unpaid', 'visitPayment.proof.decidedAt' => $now, 'visitPayment.proof.decidedBy' => $by, 'visitPayment.proof.refusedReason' => $reason];
        RealEstateAgency::commit([['path' => 're_requests/' . $r['id'], 'mode' => 'update', 'fields' => $fields + ['updatedAt' => true]]]);
        return '';
    }

    /**
     * The paid estimate answered (user, 9 Dec; REAL-ESTATE-SPEC D7), in ONE transaction that reads the request again:
     *  - done: the agency's share (agencyEarning) to its owner's Spideli wallet (re_agencies.authorId: users.wallet_amount +
     *    the line wallet/{requestId}_a), paymentStatus "settled", settledAt;
     *  - refused: the price back to the client's Spideli wallet (+ the line wallet/{requestId}_r), paymentStatus "refunded",
     *    refundedAt, refundReason "refused".
     * The wallet lines have fixed ids (created only if new): the money cannot move twice. Returns '' or an error message.
     */
    public static function answerEstimate($id, $status, array $answer)
    {
        $res = RealEstateAgency::transact(function ($read) use ($id, $status, $answer) {
            $q = $read(['re_requests/' . $id])['re_requests/' . $id];
            if (!$q || ($q['kind'] ?? '') !== 'estimate' || ($q['paymentStatus'] ?? '') !== 'paid' || !in_array($status, self::nextStatuses($q), true)) {
                return ['writes' => [], 'result' => 'changed'];   // answered, refunded or expired in the meantime
            }
            $cur = strtoupper((string)($q['currency'] ?? ''));
            $d = in_array($cur, RealEstateAgency::ZERO_DECIMAL, true) ? 0 : 2;
            $num = function ($v) { return is_numeric($v) ? (float)$v : 0.0; };
            if ($status === 'done') {
                $agency = preg_match(RealEstateAgency::ID, (string)($q['agencyId'] ?? '')) ? $read(['re_agencies/' . $q['agencyId']])['re_agencies/' . $q['agencyId']] : null;
                $holder = (string)($agency['authorId'] ?? '');
                $u = preg_match(RealEstateAgency::ID, $holder) ? $read(['users/' . $holder])['users/' . $holder] : null;
                if (!$u || ($u['role'] ?? '') !== 'agency') {
                    throw new \RuntimeException('Real Estate estimate ' . $id . ': the agency has no owner account to pay');
                }
                $amount = round($num($q['agencyEarning'] ?? 0), $d);
                $who = $holder;
                $line = ['id' => $id . '_a', 'user_id' => $holder, 'amount' => RealEstateAgency::num($amount), 'isTopUp' => true,
                    'note' => 'Real Estate estimate payment', 'payment_method' => 'Real Estate estimate', 'payment_status' => 'success',
                    'transactionUser' => 'agency', 'serviceType' => RealEstateAgency::FLAG, 'order_id' => $id, 'date' => true];
                $money = ['paymentStatus' => 'settled', 'settledAt' => true];
            } else {
                $client = (string)($q['clientId'] ?? '');
                $u = preg_match(RealEstateAgency::ID, $client) ? $read(['users/' . $client])['users/' . $client] : null;
                if (!$u) {
                    throw new \RuntimeException('Real Estate estimate ' . $id . ': no client to refund');
                }
                $amount = round($num($q['price'] ?? 0), $d);
                $who = $client;
                $line = ['id' => $id . '_r', 'user_id' => $client, 'amount' => RealEstateAgency::num($amount), 'isTopUp' => true,
                    'note' => 'Real Estate estimate refund (refused by the agency)', 'payment_method' => 'Wallet', 'payment_status' => 'success',
                    'transactionUser' => 'user', 'order_id' => $id, 'date' => true];
                $money = ['paymentStatus' => 'refunded', 'refundedAt' => true, 'refundReason' => 'refused'];
            }
            return ['result' => '', 'writes' => [
                ['path' => 'users/' . $who, 'mode' => 'update', 'fields' => ['wallet_amount' => RealEstateAgency::num(round($num($u['wallet_amount'] ?? 0) + $amount, $d))]],
                ['path' => 'wallet/' . $line['id'], 'mode' => 'create', 'fields' => $line],
                ['path' => 're_requests/' . $id, 'mode' => 'update', 'fields' => ['status' => $status, 'answer' => $answer, 'answeredAt' => true, 'updatedAt' => true] + $money],
            ]];
        });
        return $res === 'changed' ? trans('lang.re_err_answer_status') : '';
    }

    /**
     * The client's phone for the agency / owner answering a request (user, 9 Dec: "Yes, add the phone"): "+91 9876543210",
     * '' when none. Shown on the request page only, and not once the client has cancelled.
     */
    public static function clientPhone($uid)
    {
        $u = is_string($uid) && preg_match(RealEstateAgency::ID, $uid) ? RealEstateAgency::get('users/' . $uid) : null;
        $phone = preg_replace('/[^0-9+]/', '', (string)($u['phoneNumber'] ?? ''));
        if ($phone === '' || $phone === '+') {
            return '';
        }
        if ($phone[0] === '+') {
            return $phone;
        }
        $cc = preg_replace('/[^0-9]/', '', (string)($u['countryCode'] ?? ''));
        return ($cc !== '' ? '+' . $cc . ' ' : '') . $phone;
    }

    /** "First L." of a client (the phone only on the request page, see clientPhone). */
    public static function clientName($uid)
    {
        $u = is_string($uid) && preg_match(RealEstateAgency::ID, $uid) ? RealEstateAgency::get('users/' . $uid) : null;
        $first = trim((string)($u['firstName'] ?? ''));
        $last = trim((string)($u['lastName'] ?? ''));
        return trim($first . ($last !== '' ? ' ' . mb_substr($last, 0, 1) . '.' : ''));
    }
}
