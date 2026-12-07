@props(['status'])
@php $s = $status instanceof \App\Enums\LeafletStatus ? $status : \App\Enums\LeafletStatus::from($status); @endphp
<span {{ $attributes->merge(['class' => 'badge badge-soft-'.$s->color()]) }}><i class="bi {{ $s->icon() }} me-1"></i>{{ $s->label() }}</span>
