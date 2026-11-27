<!-- Upgrade Plan -->
<div class="modal fade" id="upgradePlanModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-simple modal-upgrade-plan">
    <div class="modal-content p-3 p-md-5">
      <div class="modal-body pt-md-0 px-0">
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        <div class="text-center mb-4">
          <h3 class="mb-2 pb-1">ارتقای اشتراک</h3>
          <p>بهترین طرح را برای کاربر انتخاب کنید.</p>
        </div>
        <form id="upgradePlanForm" class="row g-3 d-flex align-items-center" onsubmit="return false">
          <div class="col-sm-9">
            <div class="form-floating form-floating-outline">
              <select id="choosePlan" name="choosePlan" class="form-select" aria-label="Choose Plan">
                <option selected>انتخاب طرح</option>
                <option value="standard">استاندارد - 99 در ماه</option>
                <option value="exclusive">اختصاصی - 249 در ماه</option>
                <option value="Enterprise">سازمانی - 499 در ماه</option>
              </select>
              <label for="choosePlan">انتخاب طرح</label>
            </div>
          </div>
          <div class="col-sm-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary h-px-50">ارتقا</button>
          </div>
        </form>
      </div>
      <hr class="mx-md-n5 mx-n3">
      <div class="modal-body pb-md-0 px-0">
        <h6 class="mb-0">طرح فعلی کاربر: استاندارد</h6>
        <div class="d-flex justify-content-between align-items-center flex-wrap">
          <div class="d-flex justify-content-center me-2 mt-3">
            <sup class="h5 pricing-currency pt-1 mt-3 mb-0 me-1 text-primary">$</sup>
            <h1 class="display-3 mb-0 text-primary">99</h1>
            <sub class="h5 pricing-duration mt-auto mb-2">/ماه</sub>
          </div>
          <button class="btn btn-outline-danger cancel-subscription mt-3">لغو اشتراک</button>
        </div>
      </div>
    </div>
  </div>
</div>
<!--/ Upgrade Plan -->
