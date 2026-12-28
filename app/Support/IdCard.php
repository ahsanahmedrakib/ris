<?php

namespace App\Support;

use App\Models\Admission;
use App\Models\Student;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\View\View;

/**
 * Renders a printable student ID card for either an admitted Student or a
 * (possibly not yet admitted) Admission application. Both carry the same card
 * fields, so the card itself stays model-agnostic.
 */
class IdCard
{
    public static function render(Student|Admission $holder): View
    {
        $isStudent = $holder instanceof Student;

        $photo = $isStudent ? $holder->user?->avatar : $holder->student_photo;
        $name = $isStudent ? ($holder->user?->name ?? '') : ($holder->student_name_bn ?: ($holder->student_name_en ?: ''));
        $profileUrl = $isStudent ? route('student.profile', $holder) : route('admission.pdf', $holder->pdf_token);

        return view('id-card.card', [
            'photoUrl' => $photo ? Media::images()->url($photo) : null,
            'photoFallback' => mb_substr($isStudent ? ($holder->user?->name ?? 'ছ') : ($holder->student_name_bn ?: 'ছ'), 0, 1),
            'name' => $name,
            'className' => $isStudent ? ($holder->classRoom?->name ?? '') : ($holder->class_label === '-' ? '' : $holder->class_label),
            'section' => $holder->section,
            'rollNo' => $holder->roll_no,
            'dob' => $isStudent ? $holder->date_of_birth : $holder->dob,
            'bloodGroup' => $holder->blood_group,
            'qrCode' => self::qrCodeDataUri($profileUrl),
            'fileSlug' => $holder->getKey(),
        ]);
    }

    private static function qrCodeDataUri(string $data): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::H,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'scale' => 4,
            'outputBase64' => true,
            'bgColor' => [255, 255, 255],
            'drawLightModules' => true,
        ]);

        return (new QRCode($options))->render($data);
    }
}
