@if($refund)
@php $refundLabels=['processed'=>'Refunded','queued'=>'Refund pending','retry'=>'Refund pending','pending'=>'Refund processing','attention'=>'Refund needs attention','failed'=>'Refund failed','demo'=>'Preview refund']; @endphp
<span class="admin-refund-badge refund-{{ $refund->status }}">{{ $refundLabels[$refund->status]??ucfirst($refund->status) }} &middot; {{ mz_money($refund->amount) }}</span>
@if($showReference??false)
@if($refund->provider_id)<p class="small-copy">Refund reference: {{ $refund->provider_id }}</p>
@endif
@endif
@endif
