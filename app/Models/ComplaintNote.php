<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintNote extends Model
{
    protected $table = 'jr_complaint_notes';
    const UPDATED_AT = null;
    protected $fillable = ['complaint_id', 'user_id', 'note'];

    public function user() { return $this->belongsTo(User::class, 'user_id'); }
}
