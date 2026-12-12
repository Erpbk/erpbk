<?php

use App\Support\CompanyQuery;
use Illuminate\Database\Query\Builder;

if (! function_exists('storage_url')) {
    /**
     * URL for a file on the public disk (asset storage/…) or local disk (storage2/…).
     */
    function storage_url(?string $path): ?string
    {
        return \App\Support\StorageUrl::resolve($path);
    }
}

if (! function_exists('voucher_attachment_url')) {
    /**
     * Public URL for a voucher attach_file value (basename or vouchers/… path).
     */
    function voucher_attachment_url(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }

        $resolved = storage_url($path);
        if ($resolved) {
            return $resolved;
        }

        $rel = ltrim(str_replace('\\', '/', $path), '/');
        if (! str_contains($rel, '/')) {
            $rel = 'vouchers/'.$rel;
        }

        return \App\Support\PublicStorageDisk::localPublicUrl($rel);
    }
}

if (! function_exists('user_avatar_url')) {
    /**
     * URL for a user profile image stored on the public disk.
     */
    function user_avatar_url(?string $imageName): string
    {
        if ($imageName && $imageName !== 'default.png') {
            return storage_url('uploads/' . $imageName) ?? asset('uploads/default.png');
        }

        return asset('uploads/default.png');
    }
}

if (! function_exists('company_table')) {
    /**
     * Tenant-safe query builder: filters by current company_id, excludes NULL company_id
     * rows, and excludes soft-deleted rows when the table has a deleted_at column.
     * Use instead of DB::table() in company routes, views, reports, and settings.
     *
     * Pass $withTrashed = true (or use company_table_with_trashed) to include recycle-bin rows.
     */
    function company_table(string $table, ?string $connection = null, bool $withTrashed = false): Builder
    {
        return CompanyQuery::table($table, $connection, $withTrashed);
    }
}

if (! function_exists('company_table_with_trashed')) {
    /**
     * Same as company_table(), but includes soft-deleted rows.
     */
    function company_table_with_trashed(string $table, ?string $connection = null): Builder
    {
        return CompanyQuery::tableWithTrashed($table, $connection);
    }
}

if (! function_exists('company_table_only_trashed')) {
    /**
     * Soft-deleted rows only (recycle bin style listings via the query builder).
     */
    function company_table_only_trashed(string $table, ?string $connection = null): Builder
    {
        return CompanyQuery::tableOnlyTrashed($table, $connection);
    }
}

if (! function_exists('ga_id')) {
    /**
     * Resolve a global account ID by code from the global_accounts registry.
     */
    function ga_id(string $code): int
    {
        return \App\Support\GlobalAccounts::id($code);
    }
}

if (! function_exists('ga_name')) {
    /**
     * Resolve a global account display name by code from the chart of accounts.
     */
    function ga_name(string $code): string
    {
        return \App\Support\GlobalAccounts::name($code);
    }
}

if (! function_exists('ga_account')) {
    /**
     * Resolve a global Accounts model by code, or null when not configured.
     */
    function ga_account(string $code): ?\App\Models\Accounts
    {
        return \App\Support\GlobalAccounts::accountOrNull($code);
    }
}

/*
|--------------------------------------------------------------------------
| Field-level permission helpers (single source of truth)
|--------------------------------------------------------------------------
| These thin wrappers are the ONE canonical way to check field visibility,
| editability and required-state anywhere in the app (controllers, views,
| exports, jobs). They all delegate to App\Support\RoleFieldAccess so the
| logic lives in exactly one place. Prefer these over calling the class
| directly, and prefer the matching Blade directives inside views:
|   @fieldVisible($module,$field) ... @endfieldVisible
|   @fieldEditable($module,$field) ... @endfieldEditable
|   <input ... @fieldReadonly($module,$field) @fieldRequired($module,$field)>
*/

if (! function_exists('user_can')) {
    /**
     * Centralised, non-throwing module/action permission check. Use this everywhere
     * instead of $user->hasPermissionTo() / auth()->user()->hasPermissionTo(), which
     * throw PermissionDoesNotExist when a permission name no longer exists (e.g. after
     * permissions were regenerated with the hierarchical naming scheme).
     *
     * Understands both old flat names ("voucher_view") and the new hierarchical ones
     * ("vouchers_view", "bikes_bike_view"). Admins bypass. See RoleFieldAccess::userCan().
     */
    function user_can(string $ability, ?\App\Models\User $user = null): bool
    {
        return \App\Support\RoleFieldAccess::userCan($ability, $user);
    }
}

if (! function_exists('company_app_url')) {
    /**
     * Absolute URL under the current tenant: /app/{company_slug}/{path}.
     * Use as a fallback when a named route is missing on a partially deployed server.
     */
    function company_app_url(string $path = '', array $query = []): string
    {
        $slug = request()->route('company_slug');
        $path = ltrim($path, '/');
        $url = $slug
            ? url('app/' . $slug . ($path !== '' ? '/' . $path : ''))
            : url($path);

        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        return $url;
    }
}

if (! function_exists('safe_route')) {
    /**
     * Like route(), but never throws RouteNotFoundException.
     * When $fallbackPath is given (tenant-relative, e.g. "employeeInvoices/export"),
     * builds company_app_url() instead of returning "#".
     *
     * @param  mixed  $parameters
     */
    function safe_route(string $name, $parameters = [], ?string $fallbackPath = null, bool $absolute = true): string
    {
        if (\Illuminate\Support\Facades\Route::has($name)) {
            return route($name, $parameters, $absolute);
        }

        if ($fallbackPath !== null) {
            $query = [];
            if (is_array($parameters)) {
                $routeKeys = ['id', 'employee', 'employeeInvoice', 'attendance', 'rider', 'company_slug', 'refType', 'ref_type', 'user_type'];
                $path = $fallbackPath;
                foreach ($parameters as $key => $value) {
                    if (is_int($key)) {
                        continue;
                    }
                    $token = '{' . $key . '}';
                    if (str_contains($path, $token)) {
                        $path = str_replace($token, (string) $value, $path);
                        continue;
                    }
                    if (in_array($key, $routeKeys, true)) {
                        continue;
                    }
                    $query[$key] = $value;
                }
                if (str_contains($path, '{id}')) {
                    foreach (['id', 'employee', 'employeeInvoice', 'attendance', 'rider', 0] as $idKey) {
                        if (array_key_exists($idKey, $parameters) && $parameters[$idKey] !== null && $parameters[$idKey] !== '') {
                            $path = str_replace('{id}', (string) $parameters[$idKey], $path);
                            break;
                        }
                    }
                }

                return company_app_url($path, $query);
            }

            if ($parameters !== [] && $parameters !== null && str_contains($fallbackPath, '{id}')) {
                return company_app_url(str_replace('{id}', (string) $parameters, $fallbackPath));
            }

            return company_app_url($fallbackPath);
        }

        return '#';
    }
}

if (! function_exists('field_visible')) {
    /**
     * Whether the current user may SEE a field of a module.
     * $module is the entity slug (e.g. "rider", "customer"); $field is a DB
     * column name or "cf_{id}" / "custom_field_values.{id}" for a custom field.
     */
    function field_visible(string $module, string $field): bool
    {
        return \App\Support\RoleFieldAccess::canViewColumn($module, $field);
    }
}

if (! function_exists('field_editable')) {
    /**
     * Whether the current user may EDIT a field of a module.
     */
    function field_editable(string $module, string $field): bool
    {
        return \App\Support\RoleFieldAccess::canEdit($module, \App\Support\RoleFieldAccess::columnField($field));
    }
}

if (! function_exists('field_required')) {
    /**
     * Whether a field is REQUIRED for the current user (only when visible).
     */
    function field_required(string $module, string $field): bool
    {
        return \App\Support\RoleFieldAccess::isRequired($module, \App\Support\RoleFieldAccess::columnField($field));
    }
}

if (! function_exists('field_lock')) {
    /**
     * Attribute array to merge into a Laravel Collective / HTML control so that a
     * non-editable field is locked while staying visible. Returns [] when editable.
     *
     * Use 'select' for <select>, checkbox, radio and other controls that ignore
     * "readonly" (they need "disabled"); everything else gets "readonly".
     *
     * Example:
     *   {!! Form::text('name', null, ['class' => 'form-control'] + field_lock('customer','name')) !!}
     *   {!! Form::select('branch_id', $opts, null, ['class'=>'form-select'] + field_lock('customer','branch_id','select')) !!}
     *
     * @return array<string, string>
     */
    function field_lock(string $module, string $field, string $control = 'input'): array
    {
        if (field_editable($module, $field)) {
            return [];
        }

        $attrs = in_array($control, ['select', 'checkbox', 'radio', 'multiselect'], true)
            ? ['disabled' => 'disabled']
            : ['readonly' => 'readonly'];

        // Marker for the global field-permission lock script (Select2, AJAX modals, etc.).
        $attrs['data-rfp-locked'] = '1';

        return $attrs;
    }
}

if (! function_exists('field_input_name')) {
    /**
     * Normalize an HTML input name to a Role Field Permission field key.
     * custom_field_values[7] / custom_field_values.7 => cf_7
     */
    function field_input_name(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return $name;
        }
        if (preg_match('/^custom_field_values\[(\d+)\]$/', $name, $m)
            || preg_match('/^custom_field_values\.(\d+)$/', $name, $m)
            || preg_match('/^voucher_custom_fields\[(\d+)\]$/', $name, $m)) {
            return 'cf_' . $m[1];
        }

        // Strip array suffixes: debit_account_id[] => debit_account_id
        if (str_ends_with($name, '[]')) {
            $name = substr($name, 0, -2);
        }

        return $name;
    }
}

if (! function_exists('delete_approval_enabled')) {
    function delete_approval_enabled(): bool
    {
        return \App\Services\DeleteRequestService::enabled();
    }
}

if (! function_exists('record_is_pending_deletion')) {
    function record_is_pending_deletion($model): bool
    {
        return $model instanceof \Illuminate\Database\Eloquent\Model
            && method_exists($model, 'isPendingDeletion')
            && $model->isPendingDeletion();
    }
}

if (! function_exists('pending_deletion_ids_for')) {
    /**
     * @return array<int, int> id => id
     */
    function pending_deletion_ids_for(string $modelClass): array
    {
        $ids = \App\Services\DeleteRequestService::pendingIdsFor($modelClass);

        return array_combine($ids, $ids) ?: [];
    }
}


if (! function_exists('delete_outcome_message')) {
    /**
     * User-facing message after a destroy action (pending approval vs recycle bin).
     */
    function delete_outcome_message(string $entityName = 'Record', ?string $recycleBinUrl = null): string
    {
        if (request()->attributes->get('delete_approval_created')) {
            return \App\Services\DeleteRequestService::pendingMessage(
                request()->attributes->get('delete_approval_request')
            );
        }

        $link = $recycleBinUrl
            ? ' <a href="' . e($recycleBinUrl) . '" class="alert-link">View Recycle Bin</a> to restore if needed.'
            : '';

        return $entityName . ' moved to Recycle Bin.' . $link;
    }
}

if (! function_exists('delete_json_response')) {
    /**
     * Standard JSON payload for soft-delete / delete-approval outcomes.
     */
    function delete_json_response(string $entityName = 'Record', ?string $recycleBinUrl = null, int $status = 200): \Illuminate\Http\JsonResponse
    {
        $queued = (bool) request()->attributes->get('delete_approval_created');

        return response()->json([
            'success' => true,
            'message' => delete_outcome_message($entityName, $recycleBinUrl),
            'queued' => $queued,
            'reload' => true,
        ], $status);
    }
}

if (! function_exists('wants_delete_json')) {
    /**
     * True when the client expects a JSON delete outcome (AJAX / Accept: application/json).
     */
    function wants_delete_json(?\Illuminate\Http\Request $request = null): bool
    {
        $request = $request ?: request();

        if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
            return true;
        }

        return str_contains((string) $request->header('Accept', ''), 'application/json');
    }
}

if (! function_exists('delete_error_response')) {
    /**
     * JSON or redirect error for soft-delete guards (e.g. linked transactions).
     */
    function delete_error_response(string $message, $redirectTo = null, int $status = 422)
    {
        if (wants_delete_json()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'queued' => false,
            ], $status);
        }

        \Laracasts\Flash\Flash::error($message);

        return $redirectTo
            ? redirect($redirectTo)
            : redirect()->back();
    }
}

if (! function_exists('resolve_linked_account_id')) {
    /**
     * Resolve Chart of Accounts id from a model that stores account_id / account relation.
     */
    function resolve_linked_account_id($model): ?int
    {
        if (! $model) {
            return null;
        }

        if (! empty($model->account_id)) {
            return (int) $model->account_id;
        }

        if (isset($model->account) && $model->account && ! empty($model->account->id)) {
            return (int) $model->account->id;
        }

        return null;
    }
}

if (! function_exists('linked_account_delete_block_reason')) {
    /**
     * Block soft-delete / delete-request when a linked COA account has activity.
     * Ignores branch scope so approval is never queued for blocked records.
     */
    function linked_account_delete_block_reason(?int $accountId, string $entityLabel = 'Record'): ?string
    {
        if (! $accountId) {
            return null;
        }

        $transactionCount = \App\Models\Transactions::withoutGlobalScope('branch')
            ->where('account_id', $accountId)
            ->count();

        if ($transactionCount > 0) {
            return $entityLabel . ' cannot be deleted. The linked account has '
                . $transactionCount
                . ' transaction(s). Remove related transactions first.';
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('ledger_entries')) {
            $ledgerEntriesCount = \App\Support\CompanyQuery::table('ledger_entries')
                ->where('account_id', $accountId)
                ->count();

            if ($ledgerEntriesCount > 0) {
                return $entityLabel . ' cannot be deleted. The linked account has '
                    . $ledgerEntriesCount
                    . ' ledger entry(ies).';
            }
        }

        return null;
    }
}
