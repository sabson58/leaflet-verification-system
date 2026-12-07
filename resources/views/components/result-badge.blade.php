@props(['result'])
@php $r = $result instanceof \App\Enums\VerificationResult ? $result : \App\Enums\VerificationResult::from($result); @endphp
<span {{ $attributes->merge(['class' => 'badge badge-soft-'.$r->color()]) }}><i class="bi {{ $r->icon() }} me-1"></i>{{ $r->shortLabel() }}</span>
