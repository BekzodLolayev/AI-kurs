<?php

namespace App\Http\Controllers;

use App\Learning\CoursePath;
use App\Models\Certificate;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as PlainResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Kursning hamma darsini tugatib, hamma testidan o'tgan tinglovchining sertifikati. */
class CertificateController extends Controller
{
    public function show(Request $request, Course $course): Response|RedirectResponse
    {
        $path = $this->path($course);

        if (! $path->enrollment->completed_at) {
            return $this->notYet($course);
        }
        $certificate = $path->enrollment->certificate;

        return Inertia::render('Learning/Certificate', [
            'course' => ['slug' => $course->slug, 'title' => $course->translated('title')],
            'name' => $certificate?->name ?? $request->user('web')->fullName(),
            'certificate' => $certificate ? [
                'number' => $certificate->number,
                'date' => $certificate->issued_at->format('d.m.Y'),
                'url' => route('certificates.pdf', $course),
            ] : null,
        ]);
    }

    public function store(Course $course): RedirectResponse
    {
        $path = $this->path($course);

        if (! $path->enrollment->completed_at) {
            return $this->notYet($course);
        }
        Certificate::issue($path);

        return redirect()->route('certificates.show', $course);
    }

    public function pdf(Course $course): PlainResponse
    {
        $certificate = $this->path($course)->enrollment->certificate;
        abort_unless($certificate !== null, 404);

        return response($certificate->pdf(), headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$certificate->number}.pdf\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function path(Course $course): CoursePath
    {
        $path = CoursePath::forVisitor($course);
        abort_unless($path->isLearning(), 404);

        return $path;
    }

    private function notYet(Course $course): RedirectResponse
    {
        return redirect()->route('courses.show', $course)->with('status', __('site.certificate_locked'));
    }
}
