<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantMenuImportCorrection extends Model
{
    protected $table = 'restaurant_menu_import_corrections';

    protected $fillable = [
        'batch_id',
        'candidate_id',
        'business_id',
        'field_name',
        'old_value',
        'new_value',
        'evidence_note',
        'corrected_by',
    ];
}
