<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use LogicException;
use InvalidArgumentException;

class SchoolPortalSettings
{
    public const MODE_OPEN = 'open';
    public const MODE_REVIEW = 'review';
    public const MODE_CLOSED = 'closed';
    public const CLOSED_MESSAGE = 'The school portal is temporarily closed during this marking period. It will be open after the examination results are released.';

    public static function mode(): string
    {
        $mode = DB::table('school_portal_settings')->where('id', 1)->value('mode');

        if (!in_array($mode, [self::MODE_OPEN, self::MODE_REVIEW, self::MODE_CLOSED], true)) {
            throw new LogicException('School portal settings are missing or invalid.');
        }

        return $mode;
    }

    public static function isReviewOnly(): bool
    {
        return self::mode() === self::MODE_REVIEW;
    }

    public static function setMode(string $mode, ?int $updatedBy): void
    {
        if (!in_array($mode, [self::MODE_OPEN, self::MODE_REVIEW, self::MODE_CLOSED], true)) {
            throw new InvalidArgumentException('Invalid school portal mode.');
        }

        $settings = DB::table('school_portal_settings')->where('id', 1);
        $values = [
            'mode' => $mode,
            'updated_by' => $updatedBy,
            'updated_at' => now(),
        ];

        if ($settings->exists()) {
            $settings->update($values);
            return;
        }

        DB::table('school_portal_settings')->insert($values + [
            'id' => 1,
            'created_at' => now(),
        ]);
    }
}
