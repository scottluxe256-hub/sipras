<div class="mb-3">
    <label class="form-label" for="captcha">Kode verifikasi</label>
    <div class="d-flex align-items-center gap-2 mb-2">
        <img class="auth-captcha-image" src="{{ $captchaImage }}" alt="Kode verifikasi lima huruf">
        <button class="btn btn-outline-secondary" type="button" data-captcha-refresh aria-label="Buat kode verifikasi baru" title="Muat ulang kode">
            <i class="fa-solid fa-rotate" aria-hidden="true"></i><span class="visually-hidden">Muat ulang kode</span>
        </button>
    </div>
    <input class="form-control" id="captcha" name="captcha" type="text" maxlength="5" autocomplete="off" autocapitalize="off" spellcheck="false" required>
    <div class="invalid-feedback d-block" data-captcha-error hidden></div>
    @error('captcha')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
