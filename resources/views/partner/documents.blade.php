@extends('layouts.app')
{{-- F11 Partner Panel: the company's two documents (registration certificate, operating licence). Each file goes to Firebase
     Storage, then the admin approves or refuses it (Finance > Insurance > Partners). Sending a new one takes an approval back. --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.re_documents')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header"><h4 class="mb-1">{{ trans('lang.re_documents') }}</h4><p class="mb-0 text-muted">{{ trans('lang.pt_documents_help') }}</p></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="pt_docs">
                        <thead><tr><th>{{ trans('lang.re_document') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.re_file') }}</th><th style="width:320px">{{ trans('lang.re_send_file') }}</th></tr></thead>
                        <tbody>
                        @foreach ($docs['rows'] as $d)
                            <tr>
                                <td>{{ $d['name'] }} <span class="text-danger">*</span></td>
                                <td><span class="badge {{ RA::badge($d['status']) }}">{{ trans('lang.re_doc_' . $d['status']) }}</span>
                                    @if ($d['status'] === 'refused' && $d['reason'] !== '')<div class="text-danger small">{{ $d['reason'] }}</div>@endif
                                    @if ($d['uploadedAt'])<div class="text-muted small">{{ RA::display($d['uploadedAt']) }}</div>@endif</td>
                                <td>@if ($d['url'] !== '')<a href="{{ $d['url'] }}" target="_blank" rel="noopener">{{ trans('lang.view') }}</a>@endif</td>
                                <td>
                                    <form method="POST" action="{{ route('partner.documents.save', $d['key']) }}" class="pt-doc-form">
                                        @csrf<input type="hidden" name="url" value="">
                                        <input type="file" class="form-control form-control-sm mb-1" accept="image/*,application/pdf" data-key="{{ $d['key'] }}">
                                        <div class="small text-muted pt-upload-state"></div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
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
    /* A chosen file is uploaded to Firebase Storage (private folder of the partner), then its link is sent. */
    $(document).on('change', '.pt-doc-form input[type=file]', async function () {
        var f = this.files && this.files[0];
        var $form = $(this).closest('form');
        var $st = $form.find('.pt-upload-state');
        if (!f) { return; }
        if (!/^(image\/|application\/pdf$)/.test(f.type) || f.size > 10 * 1024 * 1024) { $st.text({!! json_encode(trans('lang.re_upload_doc_only')) !!}); return; }
        $st.text({!! json_encode(trans('lang.re_uploading')) !!});
        try {
            var ref = firebase.storage().ref('partner_private/{{ $ptPartner['id'] }}/' + $(this).data('key') + '_' + Date.now() + '_' + f.name.replace(/[^A-Za-z0-9._-]/g, '_'));
            var snap = await ref.put(f, { contentType: f.type });
            $form.find('input[name=url]').val(await snap.ref.getDownloadURL());
            $form.trigger('submit');
        } catch (e) { $st.text({!! json_encode(trans('lang.re_upload_failed')) !!}); }
    });
</script>
@endsection
