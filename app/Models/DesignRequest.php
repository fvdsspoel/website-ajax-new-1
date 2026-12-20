<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** (20 December 2026) A design made with the design tool, sent to the visitor's e-mail (see DesignController). */
class DesignRequest extends Model
{
    protected $fillable = ['token', 'room', 'style', 'colour', 'name', 'email', 'mobile', 'locale', 'crm_inquiry_id', 'emailed_at', 'verified_at'];

    protected $casts = ['emailed_at' => 'datetime', 'verified_at' => 'datetime'];

    public function url(): string
    {
        return route('design.result', $this->token);
    }
}
