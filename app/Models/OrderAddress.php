<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property int    $id
 * @property int    $author_id
 * @property string $uuid
 * @property Carbon $updated_at
 */
class OrderAddress extends NsModel
{
    use HasFactory;

    protected $table = 'genepos_' . 'orders_addresses';
}
