<?php

namespace App\Models;

use App\Learning\CoursePath;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Certificate extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /** Bir marta beriladi, takror so'ralsa o'shasi qaytadi. */
    public static function issue(CoursePath $path): self
    {
        self::query()->insertOrIgnore([
            'enrollment_id' => $path->enrollment->id,
            'number' => 'AK-'.now()->year.'-'.Str::upper(Str::random(8)),
            'name' => $path->enrollment->user->fullName(),
            'score' => $path->averageScore(),
            'issued_at' => now(),
        ]);

        return self::query()->where('enrollment_id', $path->enrollment->id)->firstOrFail();
    }

    /** Joriy tildagi A4 varaq. */
    public function pdf(): string
    {
        $course = $this->enrollment->course;
        $assets = resource_path('certificate');
        $dompdf = new Dompdf(new Options([
            'chroot' => [$assets],
            'fontDir' => storage_path('framework/cache'),
            'fontCache' => storage_path('framework/cache'),
            'tempDir' => sys_get_temp_dir(),
            'isFontSubsettingEnabled' => true,
        ]));
        $dompdf->loadHtml(view('certificate', [
            'assets' => $assets,
            'certificate' => $this,
            'course' => $course->translated('title'),
            'teacher' => $course->teacher->fullName(),
        ])->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->addInfo('Title', "{$course->translated('title')}: {$this->name}");
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
