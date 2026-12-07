{{-- F46 (client, 7 Dec 2026): the store's company logo (vendors.logo). Script: public/js/spideli-store-logo.js --}}
<fieldset class="spideli-store-logo" data-none="{{ trans('lang.store_logo_none') }}"
          data-type-error="{{ trans('lang.store_logo_type_error') }}" data-size-error="{{ trans('lang.store_logo_size_error') }}">
    <legend>{{ trans('lang.store_logo') }}</legend>
    <div class="form-group row width-100">
        <div class="col-12">
            <div class="store-logo-preview" style="width:120px;height:120px;border:1px solid #ddd;border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden;background:#fff;text-align:center;padding:4px;"></div>
            <div class="mt-2">
                <input type="file" class="store-logo-input" accept="image/jpeg,image/png,image/webp">
                <button type="button" class="btn btn-sm btn-outline-danger store-logo-remove" style="display:none">{{ trans('lang.store_logo_remove') }}</button>
            </div>
            <div class="form-text text-muted">{{ trans('lang.store_logo_help') }}</div>
            <div class="store-logo-error text-danger"></div>
        </div>
    </div>
</fieldset>
<script src="{{ asset('js/spideli-store-logo.js') }}?v=1"></script>
