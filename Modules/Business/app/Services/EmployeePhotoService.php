<?php

namespace Modules\Business\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Business\Models\Employee;

class EmployeePhotoService
{
    public function store(Employee $employee, UploadedFile $file): string
    {
        $this->delete($employee);

        $extension = $file->guessExtension() ?: 'jpg';
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = "employees/{$employee->business_id}/{$employee->id}/{$filename}";

        Storage::disk('local')->putFileAs(
            "employees/{$employee->business_id}/{$employee->id}",
            $file,
            $filename
        );

        $employee->forceFill(['profile_photo_path' => $path])->save();

        return $path;
    }

    public function delete(Employee $employee): void
    {
        if ($employee->profile_photo_path && Storage::disk('local')->exists($employee->profile_photo_path)) {
            Storage::disk('local')->delete($employee->profile_photo_path);
        }

        if ($employee->profile_photo_path !== null) {
            $employee->forceFill(['profile_photo_path' => null])->save();
        }
    }
}
