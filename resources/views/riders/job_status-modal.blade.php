<style>
  #modalTop .rider-timeline-form .modal-footer {
    border-top: 1px solid #E2E8F2;
    padding: 12px 16px;
  }
  #modalTop .rider-timeline-save.rider-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    height: auto;
    min-height: 0;
    padding: 7px 14px;
    border: 1px solid #93C5FD;
    border-radius: 9px;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    color: #2563EB;
    font-weight: 700;
    font-size: 13.5px;
    line-height: 1.25;
    white-space: nowrap;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    transition:
      background .2s ease,
      border-color .2s ease,
      color .2s ease,
      box-shadow .2s ease,
      transform .2s cubic-bezier(0.22, 1, 0.36, 1);
  }
  #modalTop .rider-timeline-save.rider-btn::after {
    content: "";
    position: absolute;
    left: -1px;
    right: -1px;
    bottom: -1px;
    height: 9px;
    border: 0;
    border-bottom: 4px solid #2563EB;
    border-left: 1.5px solid #2563EB;
    border-right: 1.5px solid #2563EB;
    border-radius: 0 0 10px 10px;
    pointer-events: none;
  }
  #modalTop .rider-timeline-save.rider-btn:hover,
  #modalTop .rider-timeline-save.rider-btn:focus {
    background: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%);
    border-color: #1E4B8E;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(30, 75, 142, 0.35);
  }
  #modalTop .rider-timeline-save.rider-btn:active {
    transform: translateY(0) scale(0.97);
    box-shadow: 0 2px 8px rgba(30, 75, 142, 0.2);
  }
</style>
<form action="{{ route('rider.job_status', ['company_slug' => request()->route('company_slug'), 'id' => @$riders->id]) }}" method="post" enctype="multipart/form-data" id="formajax" class="rider-timeline-form">
@csrf
{{-- <input type="hidden" id="reload_page" value="1" /> --}}
<input type="hidden" name="job_status" value="1" />
    <div class="row mt-1">
        <div class="col-md-12">
            {{-- <div class="form-group">
                <label>Job Status <span style="color:red;">*</span></label>
                        <select class="form-select" name="job_status">
                            <option value="">Select</option>
                            @foreach(App\Helpers\General::JobStatus() as $key=>$value)
                            <option value="{{$key}}"@if(@$result['status']==$key)selected @endif>{{$value}}</option>
                            @endforeach
                        </select>
            </div> --}}
            <div class="form-group">
                <textarea rows="5" name="reason" class="form-control" placeholder="Write a timeline note" aria-label="Timeline note"></textarea>
            </div>
        </div>
        <!--col-->
    </div>
    <!--row-->
    <div class="modal-footer">
        <button type="submit" class="save_rec rider-btn rider-timeline-save">Save</button>
    </div>
</form>
