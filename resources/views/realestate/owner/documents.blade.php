@extends('layouts.app')
{{-- Real Estate property owner: the owner documents of Document Management (type "owner"), sent as the driver app sends
     them (documents_verify/{uid}); the admin approves or rejects them in Owners. Sending a new one takes an approval back. --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('realestate.owner._top', ['pageTitle' => trans('lang.re_documents')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header"><h4 class="mb-1">{{ trans('lang.re_documents') }}</h4><p class="mb-0 text-muted">{{ trans('lang.reo_documents_help') }}</p></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="reo_docs">
                        <thead><tr><th>{{ trans('lang.re_document') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.re_file') }}</th><th style="width:340px">{{ trans('lang.reo_send_images') }}</th></tr></thead>
                        <tbody>
                        @forelse ($docs['rows'] as $d)
                            <tr>
                                <td>{{ $d['title'] }} <span class="text-danger">*</span></td>
                                <td><span class="badge {{ RA::badge($d['status'] === 'rejected' ? 'refused' : ($d['status'] === 'uploaded' ? 'pending' : $d['status'])) }}">{{ trans('lang.reo_doc_' . $d['status']) }}</span></td>
                                <td>
                                    @if ($d['frontImage'] !== '')<a href="{{ $d['frontImage'] }}" target="_blank" rel="noopener">{{ trans('lang.reo_front') }}</a>@endif
                                    @if ($d['backImage'] !== '')<a href="{{ $d['backImage'] }}" target="_blank" rel="noopener" class="ml-2">{{ trans('lang.reo_back') }}</a>@endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('reo.documents.save', $d['id']) }}" class="reo-doc-form">
                                        @csrf<input type="hidden" name="frontImage" value=""><input type="hidden" name="backImage" value="">
                                        @if ($d['frontSide'])
                                            <label class="small mb-0">{{ trans('lang.reo_front') }}</label>
                                            <input type="file" class="form-control form-control-sm mb-1" accept="image/*" data-side="frontImage">
                                        @endif
                                        @if ($d['backSide'])
                                            <label class="small mb-0">{{ trans('lang.reo_back') }}</label>
                                            <input type="file" class="form-control form-control-sm mb-1" accept="image/*" data-side="backImage">
                                        @endif
                                        <button type="button" class="btn btn-sm btn-primary reo-doc-send" data-doc="{{ $d['id'] }}">{{ trans('lang.reo_send') }}</button>
                                        <div class="small text-muted re-upload-state"></div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ trans('lang.re_no_docs_asked') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    /* The chosen images go to Firebase Storage (the owner's folder, as the driver app), then their links are sent. */
    $(document).on('click', '.reo-doc-send', async function () {
        var $form = $(this).closest('form');
        var $st = $form.find('.re-upload-state');
        var $btn = $(this);
        var files = $form.find('input[type=file]').toArray().filter(function (i) { return i.files && i.files[0]; });
        if (!files.length) { $st.text({!! json_encode(trans('lang.reo_choose_image')) !!}); return; }
        for (var k = 0; k < files.length; k++) {
            var f = files[k].files[0];
            if (!/^image\//.test(f.type) || f.size > 10 * 1024 * 1024) { $st.text({!! json_encode(trans('lang.reo_upload_image_only')) !!}); return; }
        }
        $btn.prop('disabled', true);
        $st.text({!! json_encode(trans('lang.re_uploading')) !!});
        try {
            for (var j = 0; j < files.length; j++) {
                var file = files[j].files[0], side = $(files[j]).data('side');
                var ref = firebase.storage().ref('owner_documents/{{ $reOwner['id'] }}/' + $btn.data('doc') + '_' + side + '_' + Date.now() + '_' + file.name.replace(/[^A-Za-z0-9._-]/g, '_'));
                var snap = await ref.put(file, { contentType: file.type });
                $form.find('input[name=' + side + ']').val(await snap.ref.getDownloadURL());
            }
            $form.trigger('submit');
        } catch (e) { $btn.prop('disabled', false); $st.text({!! json_encode(trans('lang.re_upload_failed')) !!}); }
    });
</script>
@endsection
