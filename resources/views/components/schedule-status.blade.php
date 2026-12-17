@props(['status'])
<span @class(['badge', 'success' => $status === 'published', 'warning' => $status === 'draft', 'full' => $status === 'closed'])>
    <x-icon :name="$status === 'published' ? 'check' : ($status === 'draft' ? 'clock' : 'lock')" size="14"/>
    {{ __(\App\Models\EventSchedule::STATUSES[$status]) }}
</span>
