    @include('partials.message_popup')
    <script src="/assets/js/osca-identity-check.js?v={{ @filemtime(public_path('assets/js/osca-identity-check.js')) ?: 1 }}"></script>
    <script src="/assets/js/osca-document-check.js?v={{ @filemtime(public_path('assets/js/osca-document-check.js')) ?: 1 }}"></script>
    @if($errors->any() && old('service_slug'))
        <script>document.getElementById({{ \Illuminate\Support\Js::from('serviceApply-' . old('service_slug')) }})?.showModal();</script>
    @endif
    @if(request('apply'))
        <script>document.getElementById({{ \Illuminate\Support\Js::from('serviceApply-' . request('apply')) }})?.showModal();</script>
    @endif
