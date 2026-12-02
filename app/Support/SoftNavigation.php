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
 *    - Headers: X-Banks-Profile-Nav / X-Loans-Content-Nav (module-specific)
 *    - Returns a normal full Blade page; JS swaps #cardBody / .lp-main / #bodyloader
 *    - Must NOT be treated as list-filter AJAX
 *
 * 3) Future partial HTML (not wired yet)
 *    - Same soft-nav headers (or SoftNavigation::wants*Fragment)
 *    - Controllers return only banks.partials.content.* / loans.partials.content.*
 *    - JS will detect [data-soft-nav-fragment] and inject without parsing layout
 *
 * See docs/soft-navigation.md
 */
final class SoftNavigation
{
    public const HEADER_BANKS_PROFILE = 'X-Banks-Profile-Nav';

    public const HEADER_LOANS_CONTENT = 'X-Loans-Content-Nav';

    public static function wantsBanksProfileNav(Request $request): bool
    {
        return $request->headers->has(self::HEADER_BANKS_PROFILE);
    }

    public static function wantsLoansContentNav(Request $request): bool
    {
        return $request->headers->has(self::HEADER_LOANS_CONTENT);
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
            && ! self::wantsLoansContentNav($request);
    }

    /**
     * Hook for future partial responses. Today soft-nav still expects full pages;
     * when enabling fragments, return view('….partials.content.*') when this is true.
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
}
