window.initFixedAssetForm = function (options) {
    options = options || {};
    var isEdit = !!options.isEdit;
    var lastMonthStart = options.lastMonthStart || '';
    var $form = options.$form && options.$form.length
        ? options.$form
        : $('.fixed-asset-form').last();

    if (!$form.length) {
        return;
    }

    var $modalParent = $form.closest('.modal-body, #modalTopbody, #rightSideModalBody');
    if (!$modalParent.length) {
        $modalParent = $(document.body);
    }

    function $f(selector) {
        return $form.find(selector);
    }

    function ensureSelect2($el, opts) {
        if (!$el.length || !$.fn || !$.fn.select2) {
            return $el;
        }
        if ($el.hasClass('select2-hidden-accessible')) {
            try { $el.select2('destroy'); } catch (e) {}
        }
        $el.next('.select2-container').remove();
        return $el.select2($.extend({
            width: '100%',
            dropdownParent: $modalParent
        }, opts || {}));
    }

    function selectedCategoryOption() {
        return $f('#asset_category_id option:selected');
    }

    function isVehiclesCategory() {
        var $selected = selectedCategoryOption();
        if (!$selected.length || !$selected.val()) {
            return false;
        }
        if (String($selected.attr('data-is-vehicles')) === '1') {
            return true;
        }
        return String($selected.attr('data-code') || '').toUpperCase() === 'VEHICLES';
    }

    function syncInServiceMinDate() {
        if ($f('#acquisition_type').val() === 'opening_balance') {
            $f('#in_service_date').removeAttr('min');
            return;
        }
        var acquisitionDate = $f('#acquisition_date').val();
        if (acquisitionDate) {
            $f('#in_service_date').attr('min', acquisitionDate);
            if ($f('#in_service_date').val() && $f('#in_service_date').val() < acquisitionDate) {
                $f('#in_service_date').val(acquisitionDate);
            }
        }
    }

    function syncPastDepreciationSection() {
        var $section = $f('#past-depreciation-section');
        if (!$section.length || !lastMonthStart) {
            return;
        }

        var acquisitionType = $f('#acquisition_type').val();
        var inServiceDate = $f('#in_service_date').val();
        var needsHandling = acquisitionType !== 'opening_balance'
            && inServiceDate
            && inServiceDate < lastMonthStart;

        if (needsHandling) {
            $section.show();
            $f('.past-depreciation-option').prop('required', true);
        } else {
            $section.hide();
            $f('.past-depreciation-option').prop('required', false);
            if (acquisitionType === 'opening_balance') {
                $f('.past-depreciation-option').prop('checked', false);
            }
        }
    }

    function syncOpeningBalanceMode() {
        var isOpeningBalance = $f('#acquisition_type').val() === 'opening_balance';
        var $statusSelectWrap = $f('#asset-status-select-wrap');
        var $statusLockedWrap = $f('#asset-status-locked-wrap');
        var $statusHelpWrap = $f('#asset-status-help-wrap');
        var $openingHelpWrap = $f('#asset-status-opening-help-wrap');
        var $acquisitionSection = $f('#active-acquisition-section');

        if (isOpeningBalance) {
            $statusSelectWrap.hide();
            $statusLockedWrap.show();
            $statusHelpWrap.hide();
            $openingHelpWrap.show();
            if (!isEdit) {
                $f('#asset_status_locked').val('active');
                $f('#asset_status_display').val('Active');
            }
            $f('#asset_status_locked').attr('name', 'status');
            $f('#asset_status').prop('disabled', true).removeAttr('name');

            if ($acquisitionSection.length) {
                $acquisitionSection.hide();
            }
            setVoucherFieldsRequired(false);
        } else {
            $statusSelectWrap.show();
            $statusLockedWrap.hide();
            $statusHelpWrap.show();
            $openingHelpWrap.hide();
            $f('#asset_status').prop('disabled', false).attr('name', 'status');
            $f('#asset_status_locked').removeAttr('name');
            syncAcquisitionSections();
        }
    }

    function syncAcquisitionSections() {
        if ($f('#acquisition_type').val() === 'opening_balance') {
            return;
        }

        var status = $f('#asset_status').val();
        var posting = $f('input[name="acquisition_posting"]:checked').val();
        var $activeSection = $f('#active-acquisition-section');
        var $voucherSection = $f('#acquisition-voucher-section');

        if (!$activeSection.length) {
            return;
        }

        if (status === 'active') {
            $activeSection.show();
            if (posting === 'post_now') {
                $voucherSection.show();
                setVoucherFieldsRequired(true);
            } else {
                $voucherSection.hide();
                setVoucherFieldsRequired(false);
            }
        } else {
            $activeSection.hide();
            $voucherSection.hide();
            setVoucherFieldsRequired(false);
        }
    }

    function setVoucherFieldsRequired(required) {
        $f('#acquisition_credit_account_id, #voucher_trans_date, #voucher_billing_month, #voucher_reference_number')
            .prop('required', required);
    }

    function updateAssetAccountDisplay(accountId, accountName) {
        $f('#asset_account_id').val(accountId || '');
        $f('#asset_account_display').val(accountName || '');
    }

    function syncVoucherAmount() {
        var cost = parseFloat($f('#acquisition_cost').val()) || 0;
        $f('#acquisition_voucher_amount').val(cost > 0 ? cost.toFixed(2) : '');
    }

    function clearBranchSubmitOverride() {
        $f('#branch_id_vehicle_hidden').remove();
        $f('#branch_id').attr('name', 'branch_id').prop('disabled', false);
    }

    function setBranchSubmitOverride(branchId) {
        var $hidden = $f('#branch_id_vehicle_hidden');
        if (!$hidden.length) {
            $hidden = $('<input type="hidden" id="branch_id_vehicle_hidden">').insertAfter($f('#branch_id'));
        }
        $hidden.attr('name', 'branch_id').val(branchId || '');
        $f('#branch_id').removeAttr('name').prop('disabled', true);
    }

    function syncVehicleBikeFields() {
        var $serial = $f('#serial_number');
        var $branch = $f('#branch_id');

        if (!isVehiclesCategory()) {
            $serial.prop('readonly', false);
            clearBranchSubmitOverride();
            return;
        }

        $serial.prop('readonly', true);

        var $selectedBike = $f('#bike_id option:selected');
        var chassis = $selectedBike.attr('data-chassis-number') || '';
        var branchId = $selectedBike.attr('data-branch-id') || '';
        var label = $selectedBike.attr('data-label') || $.trim($selectedBike.text());

        $serial.val(chassis);
        $f('#asset_name_hidden').val(label || '');

        if (branchId) {
            $branch.val(String(branchId)).trigger('change');
            setBranchSubmitOverride(branchId);
        } else {
            clearBranchSubmitOverride();
        }
    }

    function syncVehicleCategoryMode() {
        var isVehicles = isVehiclesCategory();
        var $nameWrap = $f('#asset-name-field-wrap');
        var $bikeWrap = $f('#asset-bike-field-wrap');
        var $nameInput = $f('#asset_name');
        var $hiddenName = $f('#asset_name_hidden');
        var $bike = $f('#bike_id');

        if (!$nameWrap.length || !$bikeWrap.length) {
            return;
        }

        if (isVehicles) {
            $nameWrap.hide();
            $bikeWrap.show();
            $nameInput.prop('required', false).removeAttr('name');
            $bike.prop('required', true);
            $hiddenName.prop('disabled', false).attr('name', 'name');
            // Re-init Select2 after becoming visible so the control has a proper width.
            ensureSelect2($bike, {
                allowClear: true,
                placeholder: 'Select vehicle'
            }).off('change.fixedAssetBike').on('change.fixedAssetBike', syncVehicleBikeFields);
            syncVehicleBikeFields();
        } else {
            $bikeWrap.hide();
            $nameWrap.show();
            $bike.prop('required', false).val(null).trigger('change');
            $hiddenName.prop('disabled', true).removeAttr('name');
            $nameInput.prop('required', true).attr('name', 'name');
            syncVehicleBikeFields();
        }
    }

    function applyCategoryDefaults() {
        var $selected = selectedCategoryOption();
        if (!$selected.val()) {
            syncVehicleCategoryMode();
            return;
        }

        $f('#depreciation_method').val($selected.data('method')).trigger('change');
        $f('#depreciation_frequency').val($selected.data('frequency')).trigger('change');
        $f('#useful_life_months').val($selected.data('life'));

        var cost = parseFloat($f('#acquisition_cost').val()) || 0;
        var percent = parseFloat($selected.data('salvage-percent')) || 0;
        $f('#salvage_value').val((cost * percent / 100).toFixed(2));

        var defaultsUrl = typeof options.getCategoryDefaultsUrl === 'function'
            ? options.getCategoryDefaultsUrl($form)
            : options.categoryDefaultsUrl;

        if (defaultsUrl) {
            $.get(defaultsUrl, { acquisition_cost: cost }, function (data) {
                updateAssetAccountDisplay(data.asset_account_id, data.asset_account_name);
            });
        } else {
            updateAssetAccountDisplay($selected.data('asset-account-id'), $selected.data('asset-account-name'));
        }

        syncVoucherAmount();
        syncVehicleCategoryMode();
    }

    if ($f('#bike_id').length) {
        ensureSelect2($f('#bike_id'), {
            allowClear: true,
            placeholder: 'Select vehicle'
        }).off('change.fixedAssetBike').on('change.fixedAssetBike', syncVehicleBikeFields);
    }

    ensureSelect2($f('#branch_id'), {
        allowClear: true,
        placeholder: 'Select branch'
    });

    if ($f('#acquisition_credit_account_id').length) {
        ensureSelect2($f('#acquisition_credit_account_id'), {
            allowClear: true,
            placeholder: 'Select credit account'
        });
    }

    ensureSelect2($f('#asset_category_id'), {
        allowClear: true,
        placeholder: 'Select category'
    });

    ensureSelect2($f('#depreciation_method'), {
        allowClear: true,
        placeholder: 'Select depreciation method'
    });

    ensureSelect2($f('#acquisition_type'), {
        allowClear: true,
        placeholder: 'Select acquisition type'
    });

    if ($f('#asset_status').length) {
        ensureSelect2($f('#asset_status'), {
            allowClear: true,
            placeholder: 'Select status'
        });
    }

    ensureSelect2($f('#depreciation_frequency'), {
        allowClear: true,
        placeholder: 'Select depreciation frequency'
    });

    $f('#acquisition_type').off('change.fixedAsset').on('change.fixedAsset', function () {
        if ($(this).val() === 'opening_balance') {
            $f('#acquisition_date_help').text('Date the asset is recorded in the system.');
            $f('#depreciation_as_of_date').val($f('#acquisition_date').val());
        } else {
            $f('#acquisition_date_help').text('Date the asset was purchased.');
        }
        syncInServiceMinDate();
        syncOpeningBalanceMode();
        syncPastDepreciationSection();
    });

    $f('#acquisition_date').off('change.fixedAsset').on('change.fixedAsset', function () {
        if ($f('#acquisition_type').val() === 'opening_balance') {
            if (!$f('#depreciation_as_of_date').data('userEdited')) {
                $f('#depreciation_as_of_date').val($(this).val());
            }
        } else if (!$f('#in_service_date').data('userEdited')) {
            $f('#in_service_date').val($(this).val());
        }
        syncInServiceMinDate();
        syncPastDepreciationSection();
    });

    $f('#depreciation_as_of_date').off('change.fixedAsset input.fixedAsset').on('change.fixedAsset input.fixedAsset', function () {
        $(this).data('userEdited', true);
    });

    $f('#in_service_date').off('change.fixedAsset input.fixedAsset').on('change.fixedAsset input.fixedAsset', function () {
        $(this).data('userEdited', true);
        syncInServiceMinDate();
        syncPastDepreciationSection();
    });

    $f('#asset_status').off('change.fixedAsset').on('change.fixedAsset', syncAcquisitionSections);
    $f('input[name="acquisition_posting"]').off('change.fixedAsset').on('change.fixedAsset', syncAcquisitionSections);
    $f('#asset_category_id').off('change.fixedAsset select2:select.fixedAsset select2:clear.fixedAsset')
        .on('change.fixedAsset select2:select.fixedAsset select2:clear.fixedAsset', applyCategoryDefaults);
    $f('#acquisition_cost').off('change.fixedAsset input.fixedAsset')
        .on('change.fixedAsset input.fixedAsset', applyCategoryDefaults);

    applyCategoryDefaults();
    syncInServiceMinDate();
    syncOpeningBalanceMode();
    syncPastDepreciationSection();
    syncVehicleCategoryMode();
    syncVoucherAmount();
};
