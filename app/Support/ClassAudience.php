<?php

namespace App\Support;

use App\Models\SchoolClass;
use App\Models\Section;

/**
 * "Who is this for?" picker shared by notices and app announcements: everyone, one class
 * (all its sections) or one section. Values: "" | "class:ID" | "section:ID".
 */
final class ClassAudience
{
    public const RULE = 'regex:/^(class|section):\d+$/';

    /** @return array<string, string> value => label; empty when the school doesn't use classes */
    public static function options(): array
    {
        if (! module_enabled('students')) {
            return [];
        }
        $options = [];
        foreach (SchoolClass::ordered()->with('sections')->get() as $class) {
            $options['class:'.$class->id] = $class->label().' (all sections)';
            foreach ($class->sections as $section) {
                $options['section:'.$section->id] = $class->label().' – '.$section->name;
            }
        }

        return $options;
    }

    /**
     * @return array{0: ?SchoolClass, 1: ?Section} unknown ids → 404 (they are school-scoped, so
     *                                             another school's class can never be chosen)
     */
    public static function resolve(?string $value): array
    {
        if (! $value || ! module_enabled('students') || ! preg_match('/^(class|section):(\d+)$/', $value, $m)) {
            return [null, null];
        }
        if ($m[1] === 'section') {
            $section = Section::with('schoolClass')->findOrFail((int) $m[2]);

            return [$section->schoolClass, $section];
        }

        return [SchoolClass::findOrFail((int) $m[2]), null];
    }

    public static function valueFor(?int $classId, ?int $sectionId): string
    {
        return $sectionId ? 'section:'.$sectionId : ($classId ? 'class:'.$classId : '');
    }
}
