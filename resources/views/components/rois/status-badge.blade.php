@props(['status' => 'healthy', 'label' => null])
@php
    $map = [
        'healthy' => ['class' => 'rois-status-healthy', 'text' => $label ?? 'Healthy', 'dot' => '●'],
        'warning' => ['class' => 'rois-status-warning', 'text' => $label ?? 'Warning', 'dot' => '▲'],
        'error'   => ['class' => 'rois-status-error',   'text' => $label ?? 'Error',   'dot' => '■'],
        'pending' => ['class' => 'rois-status-pending', 'text' => $label ?? 'Pending', 'dot' => '◐'],
        'offline' => ['class' => 'rois-status-offline', 'text' => $label ?? 'Offline', 'dot' => '○'],
    ];
    $cfg = $map[$status] ?? $map['offline'];
@endphp
<span {{ $attributes->merge(['class' => 'rois-status-badge ' . $cfg['class']]) }}>
    <span aria-hidden="true">{{ $cfg['dot'] }}</span>
    <span>{{ $cfg['text'] }}</span>
</span>
