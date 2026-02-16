<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PullPoint extends Model
{
    protected $table = 'pull_point';
    protected $primaryKey = 'id_pull_point';
    public $timestamps = false;

    protected $fillable = [
        'pp_job',
        'pp_latitude',
        'pp_longitude',
        'instructions',
        'primary_contact_id',
        'secondary_contact_id',
        'date_created',
        'date_modified',
        'is_deleted',
    ];

    protected $casts = [
        'primary_contact_id' => 'integer',
        'secondary_contact_id' => 'integer',
        'is_deleted' => 'integer',
        'date_created' => 'integer',
        'date_modified' => 'integer',
    ];
}
