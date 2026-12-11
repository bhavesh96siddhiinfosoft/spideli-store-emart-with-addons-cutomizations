{{-- F11 phase 2: PDF documents uploaded from the browser to Firebase Storage under $folder; each row sends its title
     (docNames[]) and the file's storage path (docPaths[]); the admin's engine accepts only paths under that folder. --}}
<table class="table table-bordered table-sm mb-2 pi-pdf-table">
    <thead><tr><th>{{ trans('lang.pi_doc_title') }}</th><th>{{ trans('lang.pi_pdf_file') }}</th></tr></thead>
    <tbody><tr><td><input type="text" name="docNames[]" class="form-control" maxlength="120" placeholder="{{ trans('lang.pi_doc_title_placeholder') }}" aria-label="{{ trans('lang.pi_doc_title') }}"></td>
        <td><input type="file" accept="application/pdf,.pdf" class="form-control pi-pdf" aria-label="{{ trans('lang.pi_pdf_file') }}"><input type="hidden" name="docPaths[]" value="">
            <div class="small text-muted pi-pdf-state"></div></td></tr></tbody>
</table>
<button type="button" class="btn btn-sm btn-outline-primary pi-add-pdf"><i class="fa fa-plus"></i> {{ trans('lang.pi_another_document') }}</button>
<div class="form-text text-muted small">{{ trans('lang.pi_pdf_help') }}</div>
@push('pi_scripts')
<script>
    (function () {
        var folder = {!! json_encode($folder, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};
        $(document).on('click', '.pi-add-pdf', function () {
            var $t = $(this).prevAll('.pi-pdf-table').first().find('tbody');
            var $row = $t.find('tr:first').clone();
            $row.find('input').val(''); $row.find('.pi-pdf-state').text('');
            $t.append($row);
        });
        $(document).on('change', '.pi-pdf', async function () {
            var f = this.files && this.files[0], $td = $(this).closest('td'), $st = $td.find('.pi-pdf-state');
            $td.find('input[name="docPaths[]"]').val('');
            if (!f) { return; }
            if (!/pdf$/i.test(f.type || f.name) || f.size > 20 * 1024 * 1024) { $st.text({!! json_encode(trans('lang.pi_pdf_only')) !!}); return; }
            $st.text({!! json_encode(trans('lang.re_uploading')) !!});
            try {
                var ref = firebase.storage().ref(folder + Date.now() + '-' + f.name.replace(/[^A-Za-z0-9._-]/g, '_'));
                await ref.put(f, { contentType: 'application/pdf' });
                $td.find('input[name="docPaths[]"]').val(ref.fullPath);
                $st.text({!! json_encode(trans('lang.pi_uploaded')) !!});
            } catch (e) { $st.text({!! json_encode(trans('lang.re_upload_failed')) !!}); }
        });
    })();
</script>
@endpush
