<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientAddress extends Model
{
    protected $fillable = ['client_id', 'label', 'address', 'created_by'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function displayLabel(): string
    {
        return $this->label ? "{$this->label} — {$this->address}" : $this->address;
    }
}
