@extends('layouts.app')
@section('title', 'Add Client')

@section('content')
<div class="max-w-xl bg-white rounded-xl border border-slate-200 shadow-sm p-8">
    <div id="existing-client-banner" class="hidden mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 text-sm">
        <p class="font-medium">This client is already registered.</p>
        <p class="mt-1 text-amber-800/90">Their saved information was loaded below. You can update details and save, or <a id="existing-client-link" href="#" class="text-fuchsia-700 font-medium underline">view their profile</a>.</p>
    </div>
    <form method="POST" action="{{ route('clients.store') }}" class="space-y-4" id="client-form">
        @csrf
        @include('clients._form')
        <button type="submit" class="w-full py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium">Save Client</button>
    </form>
</div>
<script>
(function () {
    const phoneInput = document.querySelector('input[name="phone"]');
    const banner = document.getElementById('existing-client-banner');
    const profileLink = document.getElementById('existing-client-link');
    if (!phoneInput || !banner) return;

    let timer = null;

    function setField(name, value) {
        const el = document.querySelector('[name="' + name + '"]');
        if (!el) return;
        if (el.tagName === 'SELECT') {
            el.value = value || '';
        } else {
            el.value = value ?? '';
        }
    }

    async function checkPhone() {
        const phone = phoneInput.value.trim();
        if (phone.length < 6) {
            banner.classList.add('hidden');
            return;
        }
        try {
            const res = await fetch('{{ route('clients.lookup') }}?phone=' + encodeURIComponent(phone), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (!data.found) {
                banner.classList.add('hidden');
                return;
            }
            const c = data.client;
            setField('name', c.name);
            setField('email', c.email);
            setField('gender', c.gender);
            setField('address', c.address);
            setField('notes', c.notes);
            profileLink.href = c.profile_url;
            banner.classList.remove('hidden');
        } catch (e) {
            banner.classList.add('hidden');
        }
    }

    phoneInput.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(checkPhone, 400);
    });
    phoneInput.addEventListener('blur', checkPhone);
})();
</script>
@endsection
