<?php

namespace App\Modules\Submission\Infrastructure;

use Illuminate\Database\Eloquent\Model;

final class PaperVersion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['metadata_flags' => 'array'];

    protected $hidden = ['private_path', 'file_sha256', 'request_key', 'request_fingerprint'];
}
