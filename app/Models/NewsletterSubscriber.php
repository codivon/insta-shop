<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** v0.51.0 — landing-footer newsletter subscriber (email + source). */
class NewsletterSubscriber extends Model
{
    protected $fillable = ['email', 'source'];
}
