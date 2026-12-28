<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Soft-navigation request modes.
 *
 * Three different AJAX-ish patterns exist in this app — do not mix them:
 *
 * 1) List-filter AJAX
 *    - Typical: X-Requested-With: XMLHttpRequest (Laravel $request->ajax() === true)
 *    - Returns JSON fragments for table/filter refresh (e.g. banks.payments tableData)
 *
 * 2) Soft-nav (full HTML, client keeps a region)
 *    - Headers: X-Banks-Profile-Nav / X-Loans-Content-Nav / X-Attendance-Roster-Nav / X-Fuel-Content-Nav
 *    - Returns a normal full Blade page; JS swaps #cardBody / .lp-main / #bodyloader
 *    - Must NOT be treated as list-filter AJAX
 *
 * 3) Partial HTML
 *    - Soft-nav header + X-Soft-Nav-Fragment: 1
 *    - Controllers return only *.partials.content.* (has [data-soft-nav-fragment])
 *    - JS injects without parsing layout
 *
 * See docs/soft-navigation.md
 */
final class SoftNavigation
{
    public const HEADER_BANKS_PROFILE = 'X-Banks-Profile-Nav';

    public const HEADER_LOANS_CONTENT = 'X-Loans-Content-Nav';

    public const HEADER_ATTENDANCE_ROSTER = 'X-Attendance-Roster-Nav';

    public const HEADER_FUEL_CONTENT = 'X-Fuel-Content-Nav';

    public static function wantsBanksProfileNav(Request $request): bool
    {
        return $request->headers->has(self::HEADER_BANKS_PROFILE);
    }

    public static function wantsLoansContentNav(Request $request): bool
    {
        return $request->headers->has(self::HEADER_LOANS_CONTENT);
    }

    public static function wantsAttendanceRosterNav(Request $request): bool
    {
        return $request->headers->has(self::HEADER_ATTENDANCE_ROSTER);
    }

    public static function wantsFuelContentNav(Request $request): bool
    {
        return $request->headers->has(self::HEADER_FUEL_CONTENT);
    }

    /**
     * True when the client wants a table/filter JSON payload, not soft-nav HTML.
     */
    public static function isListFilterAjax(Request $request): bool
    {
        if (! $request->ajax()) {
            return false;
        }

        return ! self::wantsBanksProfileNav($request)
            && ! self::wantsLoansContentNav($request)
            && ! self::wantsAttendanceRosterNav($request)
            && ! self::wantsFuelContentNav($request);
    }

    /**
     * Partial HTML responses: soft-nav header + X-Soft-Nav-Fragment: 1.
     */
    public static function wantsBanksProfileFragment(Request $request): bool
    {
        return self::wantsBanksProfileNav($request)
            && $request->headers->get('X-Soft-Nav-Fragment') === '1';
    }

    public static function wantsLoansContentFragment(Request $request): bool
    {
        return self::wantsLoansContentNav($request)
            && $request->headers->get('X-Soft-Nav-Fragment') === '1';
    }

    public static function wantsAttendanceRosterFragment(Request $request): bool
    {
        return self::wantsAttendanceRosterNav($request)
            && $request->headers->get('X-Soft-Nav-Fragment') === '1';
    }

    public static function wantsFuelContentFragment(Request $request): bool
    {
        return self::wantsFuelContentNav($request)
            && $request->headers->get('X-Soft-Nav-Fragment') === '1';
    }
}
