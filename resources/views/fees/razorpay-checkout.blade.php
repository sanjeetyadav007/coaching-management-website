@extends('layouts.app')
@section('title', 'Pay Online')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Parent Fee Portal', 'url' => route('fees.parent-portal')], ['label' => 'Pay Online']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Pay online — {{ $student->fullName() }}</h1><p class="sos-page-subtitle">Amount {{ \App\Support\Money::format((int)$order->amount_paise) }} · Razorpay order {{ $order->razorpay_order_id }}</p></div></div>
<x-sos-card title="Complete your payment">
<p>Click below to open the secure Razorpay checkout. SCHOOL OS never sees or stores your card details.</p>
<button id="rzp-pay" class="sos-btn sos-btn-primary">Pay {{ \App\Support\Money::format((int)$order->amount_paise) }} securely</button>
<p class="text-muted mt-3">If the payment fails, no money is recorded here — the order is marked failed and you can retry.</p>
</x-sos-card>
@endsection
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('rzp-pay').addEventListener('click', function () {
    var options = {
        key: @json($keyId),
        amount: {{ (int)$order->amount_paise }},
        currency: 'INR',
        name: 'SCHOOL OS',
        description: 'Fee payment — {{ $student->fullName() }}',
        order_id: @json($order->razorpay_order_id),
        handler: function (response) {
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = @json(route('razorpay.callback'));
            var fields = {
                razorpay_payment_id: response.razorpay_payment_id,
                razorpay_order_id: response.razorpay_order_id,
                razorpay_signature: response.razorpay_signature,
                _token: @json(csrf_token())
            };
            Object.keys(fields).forEach(function (k) {
                var input = document.createElement('input');
                input.type = 'hidden'; input.name = k; input.value = fields[k];
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
        },
        prefill: { name: @json($student->fullName()), email: @json($student->email ?? '') },
        theme: { color: '#1a3a5c' }
    };
    new Razorpay(options).open();
});
</script>
@endpush
