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
        RealEstateAgency::commit([['path' => 're_requests/' . $r['id'], 'mode' => 'update', 'fields' => [
            'status' => $status, 'answer' => $answer, 'answeredAt' => true, 'updatedAt' => true,
        ]]]);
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
