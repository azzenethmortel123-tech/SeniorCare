<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>I-review ang Record - SeniorCare</title>
    <link rel="icon" type="image/png" href="/assets/img/osca-logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
                <span class="rc-mark"><img src="/assets/img/osca-logo.png" alt="OSCA SeniorCare logo"></span>
                <div><div class="rc-eyebrow">OSCA Bansud</div><h1>SeniorCare</h1></div>
            </div>
        </header>
        <section class="rc-panel">
            <div class="rc-topbar">
                <a href="{{ route('senior.register.record', [], false) }}"><i class="bi bi-arrow-left me-1"></i>Bumalik</a>
                <span class="rc-badge">OSCA ID {{ $senior->osca_id_no }}</span>
            </div>
            <h2>Nahanap ang iyong record</h2>
            <p class="rc-intro">Suriin ang impormasyon. Itama kung may mali, saka gawin ang iyong account.</p>

            @if($errors->any())
                <div class="rc-alert" role="alert">Pakisuri ang mga field na may pulang mensahe.</div>
            @endif

            <form method="POST" action="{{ route('senior.register.record.save', [], false) }}" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="rc-box">
                    <h3><i class="bi bi-person-vcard me-1"></i> Iyong impormasyon</h3>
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
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $senior->email) }}" required maxlength="255">
                            @error('email')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="rc-box">
                    <h3><i class="bi bi-camera me-1"></i> Litrato at valid ID</h3>
                    <p class="rc-hint mb-2">Mase-save ang mga ito sa iyong My Documents, kaya hindi mo na kailangang i-upload ulit tuwing mag-a-apply.</p>
                    <div class="rc-field">
                        <label for="id_photo">1x1 ID picture o selfie</label>
                        <input type="file" id="id_photo" name="id_photo" class="form-control" accept="image/jpeg,image/png" capture="user" required>
                        <div class="rc-hint">Malinaw na mukha, nakaharap sa camera. JPG o PNG, hanggang 3 MB.</div>
                        @error('id_photo')<div class="rc-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="rc-field">
                        <label for="valid_id_type">Uri ng valid ID</label>
                        <select id="valid_id_type" name="valid_id_type" class="form-select" required data-valid-id-type>
                            <option value="">-- Piliin --</option>
                            @foreach(\App\Services\RequirementDocuments::registrationIdTypes() as $idType)
                                <option value="{{ $idType }}" data-one-sided="{{ in_array($idType, \App\Services\RequirementDocuments::ONE_SIDED_IDS, true) ? '1' : '0' }}" @selected(old('valid_id_type') === $idType)>{{ $idType }}</option>
                            @endforeach
                        </select>
                        @error('valid_id_type')<div class="rc-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="rc-grid">
                        <div class="rc-field">
                            <label for="valid_id_document">Valid ID (harap)</label>
                            <input type="file" id="valid_id_document" name="valid_id_document" class="form-control" accept="image/*,application/pdf" required data-valid-id-front>
                            @error('valid_id_document')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="rc-field" data-valid-id-back-wrap>
                            <label for="valid_id_back">Valid ID (likod)</label>
                            <input type="file" id="valid_id_back" name="valid_id_back" class="form-control" accept="image/*,application/pdf" data-valid-id-back>
                            @error('valid_id_back')<div class="rc-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="rc-hint">JPG, PNG o PDF, hanggang 3 MB. Kunan nang malinaw, walang flash. Dalhin pa rin ang orihinal kapag pupunta sa OSCA.</div>
                    @include('partials.valid_id_sides_script')
                </div>

                <div class="rc-box">
                    <h3><i class="bi bi-shield-lock me-1"></i> Iyong account</h3>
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

                <button type="submit" class="rc-btn mt-3"><i class="bi bi-check-lg"></i> I-save at gawin ang account</button>
            </form>
        </section>
    </main>
    <script src="/assets/js/osca-password-rules.js"></script>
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
