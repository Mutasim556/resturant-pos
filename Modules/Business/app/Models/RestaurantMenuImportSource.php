<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantMenuImportSource extends Model
{
    protected $table = 'restaurant_menu_import_sources';

    protected $fillable = [
        'batch_id',
        'business_id',
        'source_type',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'sha256_digest',
        'storage_disk',
        'storage_path',
        'page_count',
        'row_count',
        'raw_extracted_text',
        'extraction_metadata',
        'uploaded_by',
    ];

    protected $casts = [
        'extraction_metadata' => 'array',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(RestaurantMenuImportBatch::class, 'batch_id');
    }
}
