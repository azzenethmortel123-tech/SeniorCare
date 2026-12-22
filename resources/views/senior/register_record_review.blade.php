<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Record - SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    @include('senior.partials.record_shell_styles')
</head>
<body>
    {{-- "May record na ako sa OSCA", step 2: check the record, correct what is wrong, create the account. --}}
    @php
        $gender = ['Lalaki' => 'Male', 'Babae' => 'Female'][$senior->gender] ?? $senior->gender;
        $civil = ['Single / Walang Asawa' => 'Single', 'Married / May Asawa' => 'Married', 'Widowed / Balo' => 'Widowed', 'Separated / Hiwalay' => 'Separated', 'May asawa' => 'Married', 'Balo' => 'Widowed', 'Binata' => 'Single', 'Dalaga' => 'Single'][$senior->civil_status] ?? $senior->civil_status;
        $civilOptions = ['Single' => 'Single / Walang Asawa', 'Married' => 'Married / May Asawa', 'Widowed' => 'Widowed / Balo', 'Separated' => 'Separated / Hiwalay'];
        if ($civil && !isset($civilOptions[$civil])) { $civilOptions[$civil] = $civil; }
        $barangayValue = old('barangay_id', $senior->barangay_id);
        $sitioValue = old('sitio_zone_id', $senior->sitio_zone_id);
    @endphp
    <main class="rc-shell is-wide">
        <header class="rc-brand">
            <span class="rc-badge">Official Portal</span>
            <div class="rc-brand-header">
                <span class="rc-mark"><img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo"></span>
                <div><div class="rc-eyebrow">OSCA Bansud</div><h1>SeniorCare</h1></div>
            </div>
        </header>
        <section class="rc-panel">
            <div class="rc-topbar">
                <a href="{{ route('senior.register.record', [], false) }}"><i class="bi bi-arrow-left me-1"></i>Bumalik</a>
                <span class="rc-badge">OSCA ID {{ $senior->osca_id_no }}</span>
            </div>
            <h2>Record Found</h2>
            <p class="rc-intro">Suriin ang impormasyon. Itama kung may mali, saka gawin ang iyong account.</p>

            @if($errors->any())
                <div class="rc-alert" role="alert">Pakisuri ang mga field na may pulang mensahe.</div>
            @endif

            <form method="POST" action="{{ route('senior.register.record.save', [], false) }}" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="rc-box">
                    <h3><i class="bi bi-person-vcard me-1"></i> Your Information</h3>
                    <div class="rc-grid-3">
                        <div class="rc-field">
                            <label for="last_name">Apelyido</label>
                            <input type="text" id="last_name" name="last_name" class="form-control" value="{{ old('last_name', $senior->last_name) }}" required maxlength="255">
                            @error('last_name')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="rc-field">
                            <label for="first_name">Pangalan</label>
                            <input type="text" id="first_name" name="first_name" class="form-control" value="{{ old('first_name', $senior->first_name) }}" required maxlength="255">
                            @error('first_name')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="rc-field">
                            <label for="middle_name">Gitnang pangalan</label>
                            <input type="text" id="middle_name" name="middle_name" class="form-control" value="{{ old('middle_name', $senior->middle_name) }}" maxlength="255">
                        </div>
                    </div>
                    <div class="rc-grid-3">
                        <div class="rc-field">
                            <label>Petsa ng kapanganakan</label>
                            <input type="text" class="form-control" value="{{ $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->format('M d, Y') : '' }}" readonly>
                        </div>
                        <div class="rc-field">
                            <label for="gender">Kasarian</label>
                            <select id="gender" name="gender" class="form-select">
                                <option value="">-- Piliin --</option>
                                <option value="Male" @selected(old('gender', $gender) === 'Male')>Lalaki</option>
                                <option value="Female" @selected(old('gender', $gender) === 'Female')>Babae</option>
                            </select>
                        </div>
                        <div class="rc-field">
                            <label for="civil_status">Katayuang sibil</label>
                            <select id="civil_status" name="civil_status" class="form-select">
                                <option value="">-- Piliin --</option>
                                @foreach($civilOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('civil_status', $civil) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="rc-grid">
                        <div class="rc-field">
                            <label for="barangay_id">Barangay</label>
                            <select id="barangay_id" name="barangay_id" class="form-select" required>
                                @foreach($barangays as $barangay)
                                    <option value="{{ $barangay->id }}" @selected((int) $barangayValue === (int) $barangay->id)>{{ $barangay->name }}</option>
                                @endforeach
                            </select>
                            @error('barangay_id')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="rc-field">
                            <label for="sitio_zone_id">Sitio / Zone</label>
                            <select id="sitio_zone_id" name="sitio_zone_id" class="form-select">
                                <option value="">-- Piliin --</option>
                                @foreach($sitios as $sitio)
                                    <option value="{{ $sitio->id }}" data-barangay="{{ $sitio->barangay_id }}" @selected((int) $sitioValue === (int) $sitio->id)>{{ $sitio->name }}</option>
                                @endforeach
                            </select>
                            @error('sitio_zone_id')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="rc-field">
                        <label for="address_line">Street / Purok / House No.</label>
                        <input type="text" id="address_line" name="address_line" class="form-control" value="{{ old('address_line', $senior->address_line) }}" maxlength="255">
                    </div>
                    <div class="rc-grid">
                        <div class="rc-field">
                            <label for="phone">Numero ng telepono</label>
                            <input type="tel" id="phone" name="phone" class="form-control" value="{{ old('phone', $senior->phone) }}" maxlength="30" placeholder="09XX XXX XXXX">
                        </div>
                        <div class="rc-field">
                            <label for="email">Email (optional)</label>
                            <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $senior->email) }}" maxlength="255">
                            @error('email')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    @include('partials.contact_otp_field')
                </div>

                <div class="rc-box">
                    <h3><i class="bi bi-camera me-1"></i> Photo and Valid ID</h3>
                    <p class="rc-hint mb-2">Mase-save ang mga ito sa iyong My Documents, kaya hindi mo na kailangang i-upload ulit tuwing mag-a-apply.</p>
                    <div class="rc-field">
                        <label for="id_photo">1x1 ID picture o selfie</label>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <button type="button" id="recordStartCamera" class="btn btn-outline-success">Buksan ang camera</button>
                            <button type="button" id="recordCapturePhoto" class="btn btn-success" hidden>Suriin at kunan ng selfie</button>
                            <button type="button" id="recordRetakePhoto" class="btn btn-outline-secondary" hidden>Kunan ulit</button>
                        </div>
                        <video id="recordCameraVideo" autoplay playsinline style="display:none;width:100%;max-width:420px;background:#111;border-radius:12px"></video>
                        <canvas id="recordCameraCanvas" hidden></canvas>
                        <img id="recordPhotoPreview" alt="Selfie preview" style="display:none;width:160px;height:160px;object-fit:cover;border-radius:12px">
                        <input type="file" id="id_photo" name="id_photo" accept="image/jpeg,image/png" hidden>
                        <div id="recordCameraStatus" class="rc-hint" role="status" aria-live="polite">Kailangan pumasa sa live camera check. Kung walang camera, magpatulong sa Barangay.</div>
                        @error('id_photo')<div class="rc-error">{{ $message }}</div>@enderror
                    </div>
                    @include('partials.valid_id_fields', ['field' => 'rc-field', 'control' => 'form-control', 'hint' => 'rc-hint', 'camera' => true])
                    {{-- Same ID OCR and live camera check as the new-registration form. --}}
                    <div class="osca-idcheck mt-2" id="recordIdentityPanel" aria-live="polite"></div>
                </div>

                <div id="recordAccountGate" class="alert alert-info" role="status">
                    Kumpletuhin muna ang ID check at face aliveness check bago ilagay ang account details.
                </div>

                <div class="rc-box" id="recordAccountSection" hidden>
                    <h3><i class="bi bi-shield-lock me-1"></i> Your Account</h3>
                    <div class="rc-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="form-control" value="{{ old('username') }}" required minlength="4" maxlength="80" autocomplete="username">
                        @error('username')<div class="rc-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="rc-grid">
                        <div class="rc-field">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" class="form-control" required autocomplete="new-password" data-password-rules data-password-confirm="password_confirmation">
                            @error('password')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="rc-field">
                            <label for="password_confirmation">Ulitin ang password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
                        </div>
                    </div>
                    <label class="rc-check"><input type="checkbox" name="info_certified" value="1" @checked(old('info_certified')) required> Pinapatunayan kong tama ang impormasyon sa itaas.</label>
                    @error('info_certified')<div class="rc-error">{{ $message }}</div>@enderror
                    <label class="rc-check"><input type="checkbox" name="privacy_consent" value="1" @checked(old('privacy_consent')) required> Pumapayag ako na gamitin ng OSCA Bansud ang aking impormasyon ayon sa Data Privacy Act.</label>
                    @error('privacy_consent')<div class="rc-error">{{ $message }}</div>@enderror
                </div>

                <button type="submit" id="recordAccountSubmit" class="rc-btn mt-3" disabled><i class="bi bi-check-lg"></i> I-save at gawin ang account</button>
            </form>
        </section>
    </main>
    <script src="/assets/js/osca-password-rules.js"></script>
    <script src="/assets/js/osca-identity-check.js?v={{ @filemtime(public_path('assets/js/osca-identity-check.js')) ?: 1 }}"></script>
    <script>
        (function () {
            var form = document.querySelector('form[action*="register/record"]');
            if (!form || !window.OscaIdentity) return;
            var accountSection = document.getElementById('recordAccountSection');
            var accountGate = document.getElementById('recordAccountGate');
            var submitButton = document.getElementById('recordAccountSubmit');
            var video = document.getElementById('recordCameraVideo');
            var photoInput = document.getElementById('id_photo');
            var cameraStream = null;
            var identityCheck = window.OscaIdentity.attachRegistrationCheck({
                form: form,
                photoInput: photoInput,
                idInput: document.getElementById('valid_id_document'),
                panel: document.getElementById('recordIdentityPanel'),
                requirePass: true,
                person: function () {
                    return {
                        firstName: document.getElementById('first_name').value,
                        lastName: document.getElementById('last_name').value,
                        birthdate: @json($senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->toDateString() : ''),
                    };
                },
            });

            function updateAccountGate() {
                var passed = identityCheck.identityOk();
                accountSection.hidden = !passed;
                accountGate.hidden = passed;
                submitButton.disabled = !passed;
                if (passed) {
                    document.getElementById('recordCameraStatus').textContent =
                        'Pumasa ang ID at face aliveness check. Maaari nang ilagay ang account details.';
                }
            }

            function stopCamera() {
                if (cameraStream) {
                    cameraStream.getTracks().forEach(function (track) { track.stop(); });
                    cameraStream = null;
                }
                video.srcObject = null;
            }

            form.addEventListener('osca:idcheck', updateAccountGate);
            form.addEventListener('submit', function (event) {
                if (!identityCheck.identityOk()) {
                    event.preventDefault();
                    document.getElementById('recordCameraStatus').textContent =
                        identityCheck.identityFailMessage();
                }
            });

            document.getElementById('recordStartCamera').addEventListener('click', async function () {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    document.getElementById('recordCameraStatus').textContent = 'Hindi available ang camera sa device na ito. Magpatulong sa Barangay para magawa ang account.';
                    return;
                }
                try {
                    stopCamera();
                    cameraStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
                        audio: false,
                    });
                    video.srcObject = cameraStream;
                    video.style.display = 'block';
                    await video.play();
                    document.getElementById('recordStartCamera').hidden = true;
                    document.getElementById('recordCapturePhoto').hidden = false;
                    document.getElementById('recordCameraStatus').textContent = 'Ilingon ang ulo ayon sa tagubilin sa screen, saka humarap muli.';
                } catch (error) {
                    console.error('Unable to access the registration camera.', error);
                    document.getElementById('recordCameraStatus').textContent = 'Hindi ma-access ang camera. Payagan ang camera access at subukan muli; kailangan ang live check.';
                }
            });

            document.getElementById('recordCapturePhoto').addEventListener('click', async function () {
                var button = this;
                var status = document.getElementById('recordCameraStatus');
                button.disabled = true;
                identityCheck.setLive(null);
                try {
                    var result = await window.OscaIdentity.runLiveness(video, function (text) {
                        status.textContent = text;
                    });
                    if (result.status !== 'live') {
                        status.textContent = result.status === 'no_face'
                            ? 'Walang nakitang mukha. Ayusin ang ilaw at posisyon, saka subukan muli.'
                            : 'Hindi pumasa ang face aliveness check. Sundan ang galaw na hinihingi at subukan muli.';
                        return;
                    }
                    var canvas = document.getElementById('recordCameraCanvas');
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob(function (blob) {
                        if (!blob) {
                            status.textContent = 'Hindi makuha ang larawan. Subukan muli.';
                            return;
                        }
                        var file = new File([blob], 'id_photo.jpg', { type: 'image/jpeg' });
                        var transfer = new DataTransfer();
                        transfer.items.add(file);
                        photoInput.files = transfer.files;
                        identityCheck.setLive('live');
                        photoInput.dispatchEvent(new Event('change', { bubbles: true }));
                        var preview = document.getElementById('recordPhotoPreview');
                        preview.src = URL.createObjectURL(blob);
                        preview.style.display = 'block';
                        video.style.display = 'none';
                        stopCamera();
                        document.getElementById('recordCapturePhoto').hidden = true;
                        document.getElementById('recordRetakePhoto').hidden = false;
                        status.textContent = 'Pumasa ang aliveness check. Tinatapos ang ID at selfie verification...';
                    }, 'image/jpeg', 0.92);
                } catch (error) {
                    console.error('Unable to complete the face aliveness check.', error);
                    status.textContent = 'Hindi makumpleto ang face aliveness check. Subukan muli o magpatulong sa Barangay.';
                } finally {
                    button.disabled = false;
                }
            });

            document.getElementById('recordRetakePhoto').addEventListener('click', function () {
                identityCheck.setLive(null);
                photoInput.value = '';
                updateAccountGate();
                document.getElementById('recordPhotoPreview').style.display = 'none';
                document.getElementById('recordRetakePhoto').hidden = true;
                document.getElementById('recordStartCamera').hidden = false;
                stopCamera();
                document.getElementById('recordStartCamera').click();
            });
        })();
    </script>
    <script>
        // Sitio list follows the chosen barangay.
        (function () {
            var barangay = document.getElementById('barangay_id');
            var sitio = document.getElementById('sitio_zone_id');
            function filter() {
                Array.prototype.forEach.call(sitio.options, function (option) {
                    if (!option.value) return;
                    var show = option.getAttribute('data-barangay') === barangay.value;
                    option.hidden = !show;
                    if (!show && option.selected) sitio.value = '';
                });
            }
            barangay.addEventListener('change', filter);
            filter();
        })();
    </script>
    @includeWhen(view()->exists('partials.help_widget'), 'partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
