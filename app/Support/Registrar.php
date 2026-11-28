<?php

namespace App\Support;

/**
 * The regional Mining Registrar offices, and a prewritten enquiry email to one
 * of them about a tenement's ground.
 */
class Registrar
{
    /**
     * Office => email, from the department's office list (checked 24 Nov 2026):
     * https://www.wa.gov.au/organisation/department-of-mines-petroleum-and-exploration/department-of-mines-petroleum-and-exploration-office-locations
     * Marble Bar and Meekatharra are closed; their registrars sit in Perth and Geraldton.
     * The Perth registrar (Collie River and South West fields) is from the department's
     * registrar table, p. 18, checked 28 Nov 2026.
     */
    public const OFFICES = [
        'Kalgoorlie' => 'mineraltitles.kalgoorlie@dmpe.wa.gov.au',
        'Karratha' => 'mineraltitles.karratha@dmpe.wa.gov.au',
        'Leonora' => 'mineraltitles.leonora@dmpe.wa.gov.au',
        'Marble Bar (in Perth)' => 'mineraltitles.marblebar@dmpe.wa.gov.au',
        'Meekatharra (in Geraldton)' => 'mineraltitles.meekatharra@dmpe.wa.gov.au',
        'Mount Magnet' => 'mineraltitles.mtmagnet@dmpe.wa.gov.au',
        'Perth' => 'mineraltitles.enquiries@dmpe.wa.gov.au',
        'Southern Cross' => 'mineraltitles.southerncross@dmpe.wa.gov.au',
    ];

    /** Mineral field number => the office that handles it, where the department's table names one. */
    public const FIELD_OFFICES = [
        '12' => 'Perth', // Collie River
        '70' => 'Perth', // South West
    ];

    /** The office for a tenement's field, or null when Pegwatch does not know it. */
    public static function officeFor(string $fmtTenid): ?string
    {
        return self::FIELD_OFFICES[Format::fieldNumber($fmtTenid) ?? ''] ?? null;
    }

    public static function subject(string $fmtTenid): string
    {
        return "Enquiry about the ground at $fmtTenid";
    }

    /** The enquiry's text. Names no holder: the question is about the ground. */
    public static function body(string $fmtTenid, string $type, string $status, ?string $location, string $pageUrl): string
    {
        $where = $location ? " ($location)" : '';

        return implode("\n", [
            'Hello,',
            '',
            "I am looking at the ground covered by $fmtTenid, ".lcfirst($type).", $status on the register$where.",
            '',
            'Before I mark out or apply, could you please confirm:',
            "- the current status of $fmtTenid and of any tenement over or next to this ground",
            '- whether any application has been lodged over this ground that is not yet shown in TENGRAPH',
            '- any land restrictions or consents that apply (for example a reserve, townsite, Commonwealth land, private land, Section 19 or Section 57)',
            '',
            "The tenement on Pegwatch: $pageUrl",
            '',
            'Thank you,',
            '',
        ]);
    }

    /** @return array<string, string> office => mailto URL, the office for this ground's field first when known */
    public static function mailtos(string $fmtTenid, string $type, string $status, ?string $location, string $pageUrl): array
    {
        $query = 'subject='.rawurlencode(self::subject($fmtTenid))
            .'&body='.rawurlencode(self::body($fmtTenid, $type, $status, $location, $pageUrl));
        $offices = self::OFFICES;
        if ($office = self::officeFor($fmtTenid)) {
            $offices = [$office => $offices[$office]] + $offices;
        }

        return array_map(fn (string $email) => "mailto:$email?$query", $offices);
    }
}
