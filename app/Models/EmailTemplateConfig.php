<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplateConfig extends Model
{
    protected $table = 'email_tem_config';

    protected $fillable = ['key', 'value'];
}
