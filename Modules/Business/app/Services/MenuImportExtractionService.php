<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\RestaurantMenuImportBatch;
use Modules\Business\Models\RestaurantMenuImportCandidate;
use Modules\Business\Models\RestaurantMenuImportSource;
use Smalot\PdfParser\Parser as PdfParser;

class MenuImportExtractionService
{
    public const MAX_FILE_BYTES = 15 * 1024 * 1024; // 15 MB

    public const CSV_TEMPLATES = [
        'categories' => [
            'headers' => ['external_ref', 'name', 'parent_ref', 'description', 'display_order', 'is_visible'],
            'sample' => ['CAT-001', 'Tacos & Wraps', '', 'Freshly prepared tacos and wraps', '1', '1'],
        ],
        'products' => [
            'headers' => ['external_ref', 'category_ref', 'name', 'sku', 'barcode', 'short_description', 'product_type', 'base_price_gbp', 'is_active'],
            'sample' => ['PROD-001', 'CAT-001', 'SNG Pulled Beef Tacos', 'SNG-TAC-001', '', 'Slow-cooked pulled beef tacos', 'simple', '8.99', '1'],
        ],
        'variants' => [
            'headers' => ['external_ref', 'product_ref', 'name', 'sku', 'size_label', 'piece_count', 'price_gbp', 'is_default'],
            'sample' => ['VAR-001', 'PROD-002', '5 Pieces', 'WNG-005', '5 Pieces', '5', '5.99', '1'],
        ],
        'modifier_groups' => [
            'headers' => ['external_ref', 'name', 'selection_type', 'is_required', 'min_select', 'max_select', 'allow_repeat'],
            'sample' => ['MG-001', 'Heat Level', 'single', '1', '1', '1', '0'],
        ],
        'modifier_options' => [
            'headers' => ['external_ref', 'group_ref', 'name', 'price_gbp', 'is_default', 'display_order'],
            'sample' => ['MO-001', 'MG-001', 'Medium', '0.00', '1', '1'],
        ],
        'combos' => [
            'headers' => ['external_ref', 'name', 'sku', 'serving_type', 'min_serves', 'max_serves', 'price_gbp'],
            'sample' => ['CMB-001', 'Family Platter', 'PLT-FAM-01', 'fixed_sharing', '2', '3', '24.99'],
        ],
        'prices' => [
            'headers' => ['target_ref', 'branch_code', 'channel', 'price_gbp', 'effective_from', 'effective_to', 'reason'],
            'sample' => ['PROD-001', 'SOTON-01', 'delivery', '9.49', '2026-12-15 00:00:00', '', 'Delivery channel price'],
        ],
        'availability' => [
            'headers' => ['target_ref', 'branch_code', 'channel', 'is_available', 'schedule_days', 'start_time', 'end_time'],
            'sample' => ['PROD-001', 'SOTON-01', 'pos', '1', 'mon,tue,wed,thu,fri,sat,sun', '11:00', '23:00'],
        ],
    ];

    public function storeUploadedSource(
        RestaurantMenuImportBatch $batch,
        UploadedFile $file,
        string $sourceType,
        ?User $actor = null
    ): RestaurantMenuImportSource {
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'Uploaded file must be between 1 byte and 15 MB.',
            ]);
        }

        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType());
        $ext = strtolower($file->getClientOriginalExtension());

        if ($sourceType === 'pdf') {
            if ($ext !== 'pdf' && ! str_contains($mime, 'pdf')) {
                throw ValidationException::withMessages(['file' => 'Invalid PDF file format.']);
            }
        } else {
            if (! in_array($ext, ['csv', 'txt'], true) && ! str_contains($mime, 'csv') && ! str_contains($mime, 'text')) {
                throw ValidationException::withMessages(['file' => 'Invalid CSV file format.']);
            }
        }

        $contents = file_get_contents($file->getRealPath());
        if ($contents === false || $contents === '') {
            throw ValidationException::withMessages(['file' => 'Unable to read uploaded file contents.']);
        }

        $digest = hash('sha256', $contents);
        $safeFilename = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $ext;
        $storagePath = "menu-imports/{$batch->business_id}/{$batch->batch_uid}/" . Str::ulid() . "_{$safeFilename}";

        Storage::disk('local')->put($storagePath, $contents);

        return RestaurantMenuImportSource::query()->create([
            'batch_id' => $batch->id,
            'business_id' => $batch->business_id,
            'source_type' => $sourceType,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $mime,
            'file_size_bytes' => $size,
            'sha256_digest' => $digest,
            'storage_disk' => 'local',
            'storage_path' => $storagePath,
            'uploaded_by' => $actor?->id,
        ]);
    }

    public function extractBatch(RestaurantMenuImportBatch $batch): void
    {
        $batch->update(['status' => RestaurantMenuImportBatch::STATUS_EXTRACTING]);

        try {
            $batch->candidates()->delete();
            $order = 1;

            foreach ($batch->sources as $source) {
                $fullPath = Storage::disk($source->storage_disk)->path($source->storage_path);
                if (! is_file($fullPath)) {
                    throw new \RuntimeException("Source file missing: {$source->original_filename}");
                }

                if ($source->source_type === 'pdf') {
                    $order = $this->extractPdfSource($batch, $source, $fullPath, $order);
                } else {
                    $order = $this->extractCsvSource($batch, $source, $fullPath, $order);
                }
            }

            $batch->update(['status' => RestaurantMenuImportBatch::STATUS_DRAFT]);
        } catch (\Throwable $e) {
            $batch->update(['status' => RestaurantMenuImportBatch::STATUS_EXTRACTION_FAILED]);
            throw $e;
        }
    }

    private function extractPdfSource(
        RestaurantMenuImportBatch $batch,
        RestaurantMenuImportSource $source,
        string $fullPath,
        int $order
    ): int {
        $parser = new PdfParser();
        $pdf = $parser->parseFile($fullPath);
        $pages = $pdf->getPages();

        $allText = [];
        $currentCategoryUid = null;

        foreach ($pages as $pageIndex => $page) {
            $pageNumber = $pageIndex + 1;
            $text = $page->getText();
            $allText[] = "--- PAGE {$pageNumber} ---\n" . $text;

            $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim(preg_replace('/\s+/', ' ', $line) ?? '');
                if ($trimmed === '' || mb_strlen($trimmed) < 2) {
                    continue;
                }

                // Detect price pattern e.g. £8.99 or 8.99
                if (preg_match('/^(.+?)\s*[—\-–:]?\s*£\s*(\d+(?:\.\d{1,2})?)\s*$/u', $trimmed, $m)) {
                    $name = trim($m[1], " \t\n\r\0\x0B.-–—:");
                    $pricePence = (int) round(((float) $m[2]) * 100);
                    if ($name !== '') {
                        $this->createCandidate($batch, $source, [
                            'entity_type' => 'product',
                            'parent_candidate_uid' => $currentCategoryUid,
                            'source_page' => $pageNumber,
                            'source_text' => $trimmed,
                            'extracted_data' => [
                                'name' => $name,
                                'price_pence' => $pricePence,
                                'price_gbp' => number_format($pricePence / 100, 2, '.', ''),
                                'currency' => 'GBP',
                                'product_type' => 'simple',
                            ],
                            'confidence_score' => 0.85,
                            'display_order' => $order++,
                        ]);
                    }
                    continue;
                }

                // Detect known heading or all-caps section header
                if (preg_match('/^[A-Z0-9 &\/\-\'’]{3,45}$/', $trimmed) && ! preg_match('/\d{3,}/', $trimmed)) {
                    $cat = $this->createCandidate($batch, $source, [
                        'entity_type' => 'category',
                        'source_page' => $pageNumber,
                        'source_text' => $trimmed,
                        'extracted_data' => [
                            'name' => Str::title(strtolower($trimmed)),
                        ],
                        'confidence_score' => 0.78,
                        'display_order' => $order++,
                    ]);
                    $currentCategoryUid = $cat->candidate_uid;
                    continue;
                }

                // Detect item without explicit price (e.g. Lamb Donner Tacos, Chicken Doner Tacos, Mixed Donner Tacos, Messy Tacos)
                if (preg_match('/\b(tacos|burger|wrap|wings|platter|box|meal|shake|fries|drink)\b/i', $trimmed) && mb_strlen($trimmed) <= 80) {
                    $this->createCandidate($batch, $source, [
                        'entity_type' => 'product',
                        'parent_candidate_uid' => $currentCategoryUid,
                        'source_page' => $pageNumber,
                        'source_text' => $trimmed,
                        'extracted_data' => [
                            'name' => $trimmed,
                            'price_pence' => null,
                            'price_gbp' => null,
                            'currency' => 'GBP',
                            'product_type' => 'simple',
                        ],
                        'confidence_score' => 0.65,
                        'display_order' => $order++,
                    ]);
                }
            }
        }

        $source->update([
            'page_count' => count($pages),
            'raw_extracted_text' => implode("\n\n", $allText),
            'extraction_metadata' => [
                'extractor' => 'smalot/pdfparser',
                'page_count' => count($pages),
            ],
        ]);

        return $order;
    }

    private function extractCsvSource(
        RestaurantMenuImportBatch $batch,
        RestaurantMenuImportSource $source,
        string $fullPath,
        int $order
    ): int {
        $handle = fopen($fullPath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException("Unable to open CSV file: {$source->original_filename}");
        }

        $headers = fgetcsv($handle);
        if (! is_array($headers) || count($headers) === 0) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'CSV file has missing or invalid headers.']);
        }

        // Strip UTF-8 BOM if present
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(static fn ($h) => trim((string) $h), $headers);

        $entityType = match ($source->source_type) {
            'csv_categories' => 'category',
            'csv_variants' => 'variant',
            'csv_modifier_groups' => 'modifier_group',
            'csv_modifier_options' => 'modifier_option',
            'csv_combos' => 'combo',
            'csv_prices' => 'price',
            'csv_availability' => 'availability',
            default => 'product',
        };

        $rowNum = 1;
        $rawLines = [implode(',', $headers)];

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if ($row === [null] || count($row) === 0) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $key) {
                $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }
            $rawLines[] = implode(',', $row);

            $pricePence = null;
            $priceField = $assoc['base_price_gbp'] ?? $assoc['price_gbp'] ?? null;
            if ($priceField !== null && $priceField !== '' && is_numeric($priceField)) {
                $pricePence = (int) round(((float) $priceField) * 100);
            }

            $assoc['price_pence'] = $pricePence;

            $this->createCandidate($batch, $source, [
                'entity_type' => $entityType,
                'external_ref' => $assoc['external_ref'] ?? null,
                'source_row' => $rowNum,
                'source_text' => implode(' | ', $row),
                'extracted_data' => $assoc,
                'confidence_score' => 1.0,
                'display_order' => $order++,
            ]);
        }

        fclose($handle);

        $source->update([
            'row_count' => $rowNum - 1,
            'raw_extracted_text' => implode("\n", array_slice($rawLines, 0, 500)),
            'extraction_metadata' => [
                'extractor' => 'native_csv',
                'headers' => $headers,
                'row_count' => $rowNum - 1,
            ],
        ]);

        return $order;
    }

    private function createCandidate(RestaurantMenuImportBatch $batch, RestaurantMenuImportSource $source, array $attrs): RestaurantMenuImportCandidate
    {
        return RestaurantMenuImportCandidate::query()->create(array_merge([
            'batch_id' => $batch->id,
            'source_id' => $source->id,
            'business_id' => $batch->business_id,
            'candidate_uid' => (string) Str::ulid(),
            'effective_data' => $attrs['extracted_data'],
            'mapping_action' => 'create_new',
            'change_type' => 'new',
            'validation_status' => 'pending',
            'is_price_verified' => false,
            'food_safety_status' => 'unverified',
        ], $attrs));
    }

    public function buildCsvTemplate(string $templateKey): string
    {
        $template = self::CSV_TEMPLATES[$templateKey] ?? self::CSV_TEMPLATES['products'];
        $escape = static function (string $val): string {
            // CSV formula-injection protection
            if (preg_match('/^[=+\-@\t\r]/', $val)) {
                $val = "'" . $val;
            }
            return '"' . str_replace('"', '""', $val) . '"';
        };

        $lines = [
            implode(',', array_map($escape, $template['headers'])),
            implode(',', array_map($escape, $template['sample'])),
        ];

        return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
    }
}
