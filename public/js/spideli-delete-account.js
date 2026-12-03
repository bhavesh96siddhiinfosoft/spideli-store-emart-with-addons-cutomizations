/**
 * F30: an owner (store, provider) deletes one of their accounts - employee, delivery man, worker - through the website
 * (POST {websiteUrl}/api/delete-user with the owner's Firebase ID token): it checks who asks and what is unfinished, then
 * deletes the sign-in and the profile. The same file in the store and provider panels.
 * spideliDeleteAccount(uid, collection, imageField, texts) -> resolves when deleted; rejects when not (already told).
 */
async function spideliDeleteAccount(uid, collection, imageField, texts) {
    function stop(message) {
        jQuery('#data-table_processing').hide();
        alert(message);
        throw new Error('F30: not deleted');
    }
    var token = '', site = '', image = '', answer;
    try {
        var user = firebase.auth().currentUser || await new Promise(function (resolve) {
            var off = firebase.auth().onAuthStateChanged(function (u) { off(); resolve(u); });
            setTimeout(function () { resolve(null); }, 8000);
        });
        token = user ? await user.getIdToken() : '';
        var version = await database.collection('settings').doc('Version').get();
        site = String((version.data() || {}).websiteUrl || '').replace(/\/+$/, '');
        var doc = await database.collection(collection).doc(uid).get();
        image = doc.exists ? (doc.data()[imageField] || '') : '';
    } catch (e) {
        console.error('F30', e);
    }
    if (!token) { stop(texts.signIn); }
    if (!site) { stop(texts.tryAgain); }
    var control = window.AbortController ? new AbortController() : null;
    var timer = setTimeout(function () { if (control) { control.abort(); } }, 60000);
    try {
        var r = await fetch(site + '/api/delete-user', {
            method: 'POST', signal: control ? control.signal : undefined,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'Authorization': 'Bearer ' + token },
            body: JSON.stringify({ uuid: uid, lang: texts.lang })
        });
        answer = { ok: r.ok, body: await r.json() };
    } catch (e) {
        answer = null;
    }
    clearTimeout(timer);
    if (!answer) { stop(texts.unknown); }
    if (!answer.ok || answer.body.status !== 'okay') {
        var why = (answer.body.blockers || []).map(function (b) { return '- ' + b.text; }).join('\n');
        stop((answer.body.message || texts.tryAgain) + (why ? '\n\n' + why : ''));
    }
    if (image) {   // the account is gone; a picture left behind stops nothing
        try { await (image.indexOf('https://') >= 0 ? firebase.storage().refFromURL(image) : firebase.storage().ref(image)).delete(); } catch (e) { console.log('picture', e); }
    }
    return true;
}

/** Several accounts, one after the other: a refusal (already told) does not stop the next ones; the list reloads when one was deleted. */
async function spideliDeleteAccounts(uids, collection, imageField, texts, after) {
    var deleted = 0;
    for (var i = 0; i < uids.length; i++) {
        jQuery('#data-table_processing').show();
        try {
            await spideliDeleteAccount(uids[i], collection, imageField, texts);
            deleted++;
            if (after) { await after(uids[i]); }
        } catch (e) {
            console.error(e);
        }
    }
    jQuery('#data-table_processing').hide();
    if (deleted) { window.location.reload(); }
    return deleted;
}
