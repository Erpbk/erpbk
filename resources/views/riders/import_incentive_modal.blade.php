<form action="{{ route('riders.import_incentive') }}" method="POST" enctype="multipart/form-data" id="incentiveImportForm">
    @csrf
    <div class="row">
        <div class="col-12">
            <a href="{{ url('sample/rider_incentive_sample.xlsx') }}" class="text-success" download="Rider Incentive Sample">
                <i class="fa fa-file-download text-success"></i> &nbsp; Download Sample File
            </a>
        </div>
    </div>
    <div class="form-group mt-3 mb-0">
        <label for="incentive_import_file">Excel File (.xlsx)</label>
        <input type="file" name="file" id="incentive_import_file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx" required>
        @error('file')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <small class="form-text text-muted">
            Columns: Rider ID, Billing Month, Date, Amount, Narration (optional), Reference (optional).
            Posts like the Incentive form (debit incentive account, credit rider).
        </small>
    </div>
    <div class="text-right mt-3">
        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-upload"></i> Import</button>
    </div>
</form>
