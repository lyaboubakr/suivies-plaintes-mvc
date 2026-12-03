<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $table = 'jr_complaints';
    protected $fillable = [
        'ticket_number', 'client_id', 'created_by', 'assigned_to',
        'title', 'description', 'category', 'priority', 'status',
        'closed_reason', 'first_response_at', 'resolved_at'
    ];

    public function client()   { return $this->belongsTo(Client::class, 'client_id'); }
    public function creator()  { return $this->belongsTo(User::class, 'created_by'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function notes()    { return $this->hasMany(ComplaintNote::class, 'complaint_id')->latest(); }
    public function logs()     { return $this->hasMany(AuditLog::class, 'complaint_id')->latest(); }
}
