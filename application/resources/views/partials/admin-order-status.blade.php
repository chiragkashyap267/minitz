<span class="status {{ $order->status==='preview'?'preview':'live' }}">{{ $order->status==='refunded'&&!empty($order->cancelled_at)?'Cancelled':ucfirst(str_replace('_',' ',$order->status)) }}</span>
@include('partials.admin-refund-summary')
@if($pendingCancellation??false)<span class="admin-cancel-row">Cancellation requested</span>@endif
