{{-- RE5 repairs (and RE6 projects): browser upload to Firebase Storage (real_estate/{agencyId|ownerUid}/{$sub, default repairs}/) for
     - .rrp-photos blocks (data-max): several photos, sent as photos[];
     - .rrp-one blocks: one file (an invoice: photo or PDF) into the hidden input .rrp-one-url. Needs $folder. --}}
<script>
(function () {
    var T = {!! json_encode(['uploading' => trans('lang.rel_uploading'), 'failed' => trans('lang.rel_upload_failed'), 'type' => trans('lang.rrp_file_type'),
        'size' => trans('lang.rel_file_size'), 'wait' => trans('lang.rel_upload_wait'), 'full' => trans('lang.rrp_err_photos_max'), 'ok' => trans('lang.rrp_file_ok')]) !!};
    var FOLDER = {!! json_encode((string)($folder ?? 'x')) !!}, SUB = {!! json_encode((string)($sub ?? 'repairs')) !!}, IMG = {'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp'}, ANY = {'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp', 'application/pdf': 'pdf'};
    async function upload(f, types) {
        var path = 'real_estate/' + FOLDER + '/' + SUB + '/' + Date.now() + '_' + Math.random().toString(36).slice(2, 10) + '.' + types[f.type];
        var snap = await firebase.storage().ref(path).put(f, { contentType: f.type });
        return snap.ref.getDownloadURL();
    }
    function guard(form, state, busy) {
        if (form) { form.addEventListener('submit', function (e) { if (busy() > 0) { e.preventDefault(); state.className = 'small text-danger'; state.textContent = T.wait; } }); }
    }
    document.querySelectorAll('.rrp-photos').forEach(function (box) {
        var max = parseInt(box.getAttribute('data-max'), 10) || 4, list = box.querySelector('.rrp-list'), input = box.querySelector('.rrp-file'), state = box.querySelector('.rrp-state'), busy = 0;
        list.addEventListener('click', function (e) { var b = e.target.closest('.rrp-rm'); if (b) { b.parentNode.remove(); } });
        input.addEventListener('change', async function () {
            var files = Array.prototype.slice.call(input.files || []); input.value = ''; state.className = 'small'; state.textContent = '';
            for (var i = 0; i < files.length; i++) {
                var f = files[i];
                if (list.children.length >= max) { state.className = 'small text-danger'; state.textContent = T.full.replace(':n', max); break; }
                if (!IMG[f.type]) { state.className = 'small text-danger'; state.textContent = T.type; continue; }
                if (f.size > 10 * 1024 * 1024) { state.className = 'small text-danger'; state.textContent = T.size; continue; }
                busy++; state.className = 'small text-muted'; state.textContent = T.uploading;
                try {
                    var url = await upload(f, IMG), d = document.createElement('div');
                    d.style.position = 'relative';
                    d.innerHTML = '<img alt="" style="width:64px;height:48px;object-fit:cover;border-radius:6px"><input type="hidden" name="photos[]"><button type="button" class="btn btn-sm btn-danger rrp-rm" style="position:absolute;top:0;right:0;padding:0 5px;line-height:1.3">&times;</button>';
                    d.querySelector('img').src = url; d.querySelector('input').value = url; list.appendChild(d); state.textContent = '';
                } catch (err) { state.className = 'small text-danger'; state.textContent = T.failed; }
                busy--;
            }
        });
        guard(box.closest('form'), state, function () { return busy; });
    });
    document.querySelectorAll('.rrp-one').forEach(function (box) {
        var input = box.querySelector('.rrp-one-file'), hidden = box.querySelector('.rrp-one-url'), link = box.querySelector('.rrp-one-link'), state = box.querySelector('.rrp-state'), busy = 0;
        input.addEventListener('change', async function () {
            var f = (input.files || [])[0]; state.className = 'small'; state.textContent = '';
            if (!f) { return; }
            if (!ANY[f.type]) { input.value = ''; state.className = 'small text-danger'; state.textContent = T.type; return; }
            if (f.size > 10 * 1024 * 1024) { input.value = ''; state.className = 'small text-danger'; state.textContent = T.size; return; }
            busy++; state.className = 'small text-muted'; state.textContent = T.uploading;
            try {
                var url = await upload(f, ANY); hidden.value = url;
                if (link) { link.href = url; link.parentNode.style.display = ''; }
                state.className = 'small text-success'; state.textContent = T.ok;
            } catch (err) { state.className = 'small text-danger'; state.textContent = T.failed; }
            busy--; input.value = '';
        });
        guard(box.closest('form'), state, function () { return busy; });
    });
})();
</script>
