<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'template_id',
        'template_name',
        'template_language',
        'header_image_path',
        'variable_mapping',
        'audience_type',
        'audience_filters',
        'status',
        'scheduled_at',
        'started_at',
        'completed_at',
        'total_recipients',
        'sent_count',
        'delivered_count',
        'read_count',
        'failed_count',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'variable_mapping' => 'array',
        'audience_filters' => 'array',
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function template()
    {
        return $this->belongsTo(WhatsappTemplate::class, 'template_id');
    }

    public function recipients()
    {
        return $this->hasMany(WhatsappCampaignRecipient::class, 'campaign_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function refreshCounters(): void
    {
        $counts = $this->recipients()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $sent = ($counts['sent'] ?? 0) + ($counts['delivered'] ?? 0) + ($counts['read'] ?? 0);
        $delivered = ($counts['delivered'] ?? 0) + ($counts['read'] ?? 0);
        $read = ($counts['read'] ?? 0);
        $failed = ($counts['failed'] ?? 0);
        $total = $this->recipients()->count();

        $this->update([
            'total_recipients' => $total,
            'sent_count' => $sent,
            'delivered_count' => $delivered,
            'read_count' => $read,
            'failed_count' => $failed,
        ]);
    }
}
