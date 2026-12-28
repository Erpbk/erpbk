# Soft navigation

Three AJAX-ish patterns exist in this app. **Do not mix them.**

| Mode | Client signal | Server response | Typical use |
|------|---------------|-----------------|-------------|
| **List-filter AJAX** | `X-Requested-With: XMLHttpRequest` (`$request->ajax()`), **without** a soft-nav header | JSON (`tableData`, `pagination`, …) | Quick search / filter / pager refresh inside a list |
| **Soft-nav (full HTML)** | Module header only: `X-Banks-Profile-Nav` / `X-Loans-Content-Nav` / `X-Attendance-Roster-Nav` / `X-Fuel-Content-Nav` — **never** send `X-Requested-With` | Full Blade HTML; JS swaps a region | Tab / shell navigation without full chrome reload |
| **Partial HTML** | Soft-nav header **+** `X-Soft-Nav-Fragment: 1` | Only `*.partials.content.*` HTML (has `[data-soft-nav-fragment]`) | Smaller payloads (roster date/pager; banks fragment hook) |

Helper: `App\Support\SoftNavigation`

- `isListFilterAjax($request)` — true for JSON table filters; false when a soft-nav header is present
- `wantsBanksProfileNav` / `wantsLoansContentNav` / `wantsAttendanceRosterNav` / `wantsFuelContentNav`
- `wantsBanksProfileFragment` / `wantsLoansContentFragment` / `wantsAttendanceRosterFragment` / `wantsFuelContentFragment`

## Checklist when copying soft-nav to a new module

1. **One module header** — e.g. `X-Foo-Profile-Nav` constant on `SoftNavigation` + matching JS `fetch` header.
2. **Content lives in a partial** — even if the full page still wraps it:
   - `resources/views/{module}/partials/content/*.blade.php`
   - Root wrapper: `<div data-soft-nav-fragment="{module}-{tab}">…</div>`
   - Thin page: `@extends(…)` + `@include('{module}.partials.content…')`
3. **Tab / page init JS** — put in the content partial (or a shared remount/`*Reinit` callable by soft-nav), not only in layout `@section('page-script')`. Soft-nav re-runs scripts inside the swapped region and may call `banksProfileNav.reinitAfterSwap` / `loansContentNav.reinitAfterSwap` / `rosterDemo.mount`.
4. **Gate JSON separately** — any `$request->ajax()` that returns `tableData` must use `SoftNavigation::isListFilterAjax($request)`.
5. **Fragment hook** — if `wants*Fragment`, `return view('{module}.partials.content…')`.

## Modules already on soft-nav

### Banks profile

- JS: `public/js/banks-profile-nav.js` — swaps `.bank-prof .lp-main`
- Header: `X-Banks-Profile-Nav`
- Partials: `resources/views/banks/partials/content/{information,payments,receipts,cheques,ledger,documents}.blade.php`
- Controllers: `BanksController` show / payments / receipts / cheques / files (fragment hooks + list-filter gate on payments)

### Loans shell

- JS: `public/js/loans-content-nav.js` — swaps `#bodyloader`
- Header: `X-Loans-Content-Nav`
- Partials: `resources/views/loans/partials/content/{index,index_filter,index_scripts,upcoming,interest_summary}.blade.php`
- Shell routes: index, upcoming-installments, interest-summary, create
- Controllers: `LoansController` index / upcomingInstallments use `isListFilterAjax`

### Attendance roster (Activities)

- JS: `public/js/roster-demo.js` — `rosterDemo.softNavigate` / remount; swaps `#roSoftHost`
- Header: `X-Attendance-Roster-Nav` + `X-Soft-Nav-Fragment: 1`
- Partial: `resources/views/attendance/partials/content/roster_grid.blade.php` (`data-soft-nav-fragment="attendance-roster-grid"`)
- Controller: `RiderRosterController@index` returns the fragment when `wantsAttendanceRosterFragment`
- Soft-nav triggers: date `<>` / week·10 days·month window jumps that need a new boot range, rider pagination + per-page, project picker, insight/assignment pills, quick search, filter apply/reset

### Fuel module shell

- JS: `public/js/fuel-content-nav.js` — swaps `#bodyloader`
- Header: `X-Fuel-Content-Nav`
- Shell routes: Cards, Companies, Transactions, Monthly Invoices
- List-filter AJAX on those pages still uses `SoftNavigation::isListFilterAjax`
- Soft-nav and list-filter loaders cover `#bodyloader` only, not the app menu/navbar

## Anti-patterns

- Soft-nav `fetch` with `X-Requested-With` → Laravel treats it as list-filter AJAX → JSON → full reload / broken swap
- Duplicating tab init only under `@section('page-script')` outside the swapped region (banks: outside `#cardBody` / `.lp-main`; loans: outside `#bodyloader` yield) so soft-nav never re-binds
- Returning JSON from a soft-nav request, or full layout from a fragment request
