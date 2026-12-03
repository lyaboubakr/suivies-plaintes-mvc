<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $table = 'jr_clients';
    protected $fillable = ['name', 'phone', 'organization', 'email'];

    public function complaints()
    {
        return $this->hasMany(Complaint::class, 'client_id');
    }
}
