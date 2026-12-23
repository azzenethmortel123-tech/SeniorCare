@extends('layouts.system_admin')

@section('title', 'Settings & Maintenance')
@section('page_title', 'System Settings')
@section('page_subtitle', 'OSCA SeniorCare configuration and controls')

@section('content')

    @if($section === 'smtp')
        <div class="sa-card mb-3">
            <div class="sa-card-header"><i class="bi bi-envelope me-1"></i> Email (SMTP)</div>
            <div class="p-4">
                <form action="{{ route('admin.system.settings.smtp.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="smtp_enabled" value="0">
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="smtpEnabled" name="smtp_enabled" value="1" @checked(old('smtp_enabled', $settings['smtp_enabled']) === '1')>
                        <label class="form-check-label fw-semibold" for="smtpEnabled">Enable outgoing SMTP email</label>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="small fw-bold text-muted d-block mb-1">SMTP Host</label>
                            <input type="text" name="smtp_host" class="form-control" value="{{ old('smtp_host', $settings['smtp_host']) }}" placeholder="smtp.example.com">
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-muted d-block mb-1">Port</label>
                            <input type="number" name="smtp_port" class="form-control" min="1" max="65535" value="{{ old('smtp_port', $settings['smtp_port']) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-muted d-block mb-1">Encryption</label>
                            <select name="smtp_encryption" class="form-select">
                                @foreach(['none' => 'None / STARTTLS', 'tls' => 'TLS', 'ssl' => 'SSL'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('smtp_encryption', $settings['smtp_encryption']) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="small fw-bold text-muted d-block mb-1">Username</label>
                            <input type="text" name="smtp_username" class="form-control" value="{{ old('smtp_username', $settings['smtp_username']) }}" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold text-muted d-block mb-1">Password</label>
                            <input type="password" name="smtp_password" class="form-control" autocomplete="new-password" placeholder="{{ $settings['smtp_password_set'] ? 'Saved; leave blank to keep it' : 'Enter the SMTP password' }}">
                            <div class="form-text">The password is encrypted when saved and is never shown again.</div>
                            @if($settings['smtp_password_set'])
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="clearSmtpPassword" name="clear_smtp_password" value="1">
                                    <label class="form-check-label small" for="clearSmtpPassword">Remove the saved password</label>
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold text-muted d-block mb-1">From Address</label>
                            <input type="email" name="smtp_from_address" class="form-control" value="{{ old('smtp_from_address', $settings['smtp_from_address']) }}" placeholder="no-reply@example.com">
                        </div>
                        <div class="col-12">
                            <label class="small fw-bold text-muted d-block mb-1">From Name</label>
                            <input type="text" name="smtp_from_name" class="form-control" value="{{ old('smtp_from_name', $settings['smtp_from_name']) }}">
                        </div>
                    </div>
                    <button type="submit" class="btn-sa-primary mt-4"><i class="bi bi-check-lg me-1"></i> Save SMTP Settings</button>
                </form>
            </div>
        </div>

        <div class="sa-card">
            <div class="sa-card-header"><i class="bi bi-send me-1"></i> Test Email</div>
            <div class="p-4">
                <form action="{{ route('admin.system.settings.smtp.test') }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-8">
                        <label class="small fw-bold text-muted d-block mb-1">Send test email to</label>
                        <input type="email" name="test_email" class="form-control" value="{{ old('test_email', $settings['smtp_from_address']) }}" required>
                    </div>
                    <div class="col-md-4"><button type="submit" class="btn-sa-outline w-100"><i class="bi bi-send me-1"></i> Send Test</button></div>
                </form>
            </div>
        </div>
    @elseif($section === 'sms')
        @php $ST = \App\Services\SmsTemplates::class; @endphp
        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <div class="sa-card h-100">
                    <div class="sa-card-header"><i class="bi bi-phone me-1"></i> SMS (IPROG SMS)</div>
                    <div class="p-4">
                        <p class="small text-muted mb-4">Text messages to seniors are sent through your IPROG SMS account. Copy the API token from the IPROG dashboard. Seniors receive an SMS only when their record has a mobile number.</p>
                        <form action="{{ route('admin.system.settings.sms.update') }}" method="POST">
                            @csrf
                            <input type="hidden" name="sms_enabled" value="0">
                            <div class="form-check form-switch mb-4">
                                <input class="form-check-input" type="checkbox" role="switch" id="smsEnabled" name="sms_enabled" value="1" @checked(old('sms_enabled', $sms['enabled'] ? '1' : '0') === '1')>
                                <label class="form-check-label fw-semibold" for="smsEnabled">Send SMS to seniors</label>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="small fw-bold text-muted d-block mb-1" for="smsToken">API token</label>
                                    <input type="password" id="smsToken" name="sms_api_token" class="form-control" autocomplete="new-password" placeholder="{{ $sms['token_set'] ? 'Saved; leave blank to keep it' : 'Paste the IPROG API token' }}">
                                    <div class="form-text">The token is encrypted when saved and is never shown again.</div>
                                    @if($sms['token_set'])
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="clearSmsToken" name="clear_sms_api_token" value="1">
                                            <label class="form-check-label small" for="clearSmsToken">Remove the saved token</label>
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-4">
                                    <label class="small fw-bold text-muted d-block mb-1" for="smsProvider">SMS provider</label>
                                    <select id="smsProvider" name="sms_provider" class="form-select">
                                        @foreach(['0' => '0 (default)', '1' => '1', '2' => '2'] as $value => $label)
                                            <option value="{{ $value }}" @selected((string) old('sms_provider', $sms['provider']) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Keep 0 unless IPROG tells you to use another.</div>
                                </div>
                            </div>
                            <button type="submit" class="btn-sa-primary mt-4"><i class="bi bi-check-lg me-1"></i> Save SMS Settings</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="sa-card mb-3">
                    <div class="sa-card-header"><i class="bi bi-wallet2 me-1"></i> Credits</div>
                    <div class="p-4">
                        @if(!$sms['token_set'])
                            <p class="small text-muted mb-0">Save the API token to see the credits left.</p>
                        @elseif($sms['credits'] === null)
                            <p class="small text-muted mb-0">The credits could not be checked right now. Check the token, or open the IPROG dashboard.</p>
                        @else
                            <div class="sms-credits">{{ rtrim(rtrim(number_format($sms['credits'], 2), '0'), '.') }}</div>
                            <p class="small text-muted mb-0">credits left in the IPROG account</p>
                        @endif
                        <p class="small mt-3 mb-0">Status:
                            @if($sms['enabled'] && $sms['token_set'])
                                <span class="badge text-bg-success">On</span>
                            @else
                                <span class="badge text-bg-light border">Off</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="sa-card">
                    <div class="sa-card-header"><i class="bi bi-send me-1"></i> Test SMS</div>
                    <div class="p-4">
                        <form action="{{ route('admin.system.settings.sms.test') }}" method="POST">
                            @csrf
                            <label class="small fw-bold text-muted d-block mb-1" for="smsTestPhone">Mobile number</label>
                            <input type="tel" id="smsTestPhone" name="test_phone" class="form-control mb-2" inputmode="tel" maxlength="20" placeholder="09171234567" value="{{ old('test_phone') }}" required>
                            <button type="submit" class="btn-sa-outline w-100"><i class="bi bi-send me-1"></i> Send Test</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="sa-card">
            <div class="sa-card-header"><i class="bi bi-clock-history me-1"></i> Recent SMS</div>
            <div class="p-0">
                @if(empty($sms['recent']))
                    <p class="small text-muted p-4 mb-0">No SMS has been sent yet.</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Time</th><th>Message</th><th>To</th><th>Result</th><th>Delivery (IPROG)</th></tr></thead>
                            <tbody>
                                @foreach($sms['recent'] as $row)
                                    <tr>
                                        <td class="small text-nowrap">{{ \Carbon\Carbon::parse($row['at'])->format('M d, Y g:i A') }}</td>
                                        <td class="small">{{ $ST::DEFAULTS[$row['key']]['label'] ?? ($row['key'] === 'test' ? 'Test SMS' : $row['key']) }}</td>
                                        <td class="small">{{ $row['to'] }}</td>
                                        <td class="small">
                                            @if($row['ok'])<span class="badge text-bg-success">Sent</span>@else<span class="badge text-bg-danger">Failed</span>@endif
                                            <span class="text-muted ms-1">{{ $row['note'] }}</span>
                                        </td>
                                        <td class="small">
                                            @php $status = $row['status'] ?? null; @endphp
                                            @if(!$status)
                                                <span class="text-muted">—</span>
                                            @elseif(in_array($status, ['completed', 'delivered', 'sent', 'success'], true))
                                                <span class="badge text-bg-success">{{ ucfirst($status) }}</span>
                                            @elseif(in_array($status, \App\Services\SmsService::WAITING_STATUSES, true) && now()->diffInHours($row['at'], true) >= 48)
                                                <span class="badge text-bg-secondary" title="IPROG was not asked in time; it is no longer followed.">Not checked</span>
                                            @elseif(in_array($status, \App\Services\SmsService::WAITING_STATUSES, true))
                                                <span class="badge text-bg-warning">{{ ucfirst($status) }}</span>
                                            @else
                                                <span class="badge text-bg-danger">{{ ucfirst($status) }}</span>
                                            @endif
                                            @if(!empty($row['status_at']) && $status && !in_array($status, \App\Services\SmsService::WAITING_STATUSES, true))
                                                <span class="text-muted d-block">after {{ \Carbon\Carbon::parse($row['at'])->diffForHumans(\Carbon\Carbon::parse($row['status_at']), \Carbon\CarbonInterface::DIFF_ABSOLUTE) }} or less</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <style>
            .sms-credits { font-family: var(--osca-serif, Georgia, serif); font-size: 2.4rem; font-weight: 600; line-height: 1; color: var(--osca-green-dark, var(--os-forest, #183324)); font-variant-numeric: lining-nums; }
        </style>
        <p class="small text-muted mt-3 mb-1"><i class="bi bi-arrow-clockwise me-1"></i> Delivery is asked from IPROG every 10 minutes and each time this page opens: <strong>Pending</strong> is still in their queue, <strong>Completed</strong> was handed to the network. Texts older than 2 days are no longer asked (<strong>Not checked</strong>). "Completed" does not always mean the phone already shows it.</p>
        <p class="small text-muted mt-0 mb-0"><i class="bi bi-info-circle me-1"></i> The wording of each SMS and the site link are in <a href="{{ route('admin.system.settings', ['section' => 'messages']) }}">Messages</a>.</p>
    @elseif($section === 'messages')
        @php $T = \App\Services\EmailTemplates::class; $ST = \App\Services\SmsTemplates::class; $siteUrl = \App\Services\SystemSettingsService::siteUrl(); @endphp
        <div class="sa-card mb-3">
            <div class="sa-card-header"><i class="bi bi-globe2 me-1"></i> Site Link</div>
            <div class="p-4">
                <p class="small text-muted mb-3">One link for all messages: it opens from the button of every email and fills in <code>{link}</code> in the SMS messages. Change it here once and both emails and SMS use the new link.</p>
                <form action="{{ route('admin.system.settings.site_link.update') }}" method="POST" class="row g-2 align-items-start">
                    @csrf
                    <div class="col-md-8">
                        <label class="small fw-bold text-muted d-block mb-1" for="publicSiteUrl">Site link</label>
                        <input type="text" id="publicSiteUrl" name="public_site_url" value="{{ old('public_site_url', $settings['public_site_url']) }}" class="form-control @error('public_site_url') is-invalid @enderror" maxlength="150" inputmode="url" placeholder="{{ preg_replace('#^https?://#', '', url('/')) }}">
                        @error('public_site_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Now used: <strong>{{ $siteUrl }}</strong>. Leave empty to use this site's own address.</div>
                    </div>
                    <div class="col-md-4 d-flex align-items-md-end" style="padding-top: 22px;">
                        <button type="submit" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save Site Link</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="sa-card mb-3">
            <div class="sa-card-header"><i class="bi bi-envelope-paper me-1"></i> Email Templates</div>
            <div class="p-4">
                <p class="small text-muted mb-3">Change the wording of the emails sent to seniors. Words in curly brackets, like <code>{name}</code>, are filled in automatically. A blank line starts a new paragraph. Lists, codes and reasons are still added by the system.</p>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Email</th><th>When it is sent</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @foreach($T::DEFAULTS as $key => $template)
                                <tr>
                                    <td class="fw-semibold">{{ $template['label'] }}</td>
                                    <td class="small text-muted">{{ $template['when'] }}</td>
                                    <td>
                                        @if($T::isCustomized($key))
                                            <span class="badge text-bg-warning">Customized</span>
                                        @else
                                            <span class="badge text-bg-light border">Default</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex gap-2 email-tpl-actions">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#emailTplEdit-{{ $key }}"><i class="bi bi-pencil"></i> Edit</button>
                                        @if($T::hasPreview($key))
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#emailTplPreview" data-preview-url="{{ route('admin.system.settings.email_templates.preview', $key) }}" data-preview-title="{{ $template['label'] }}"><i class="bi bi-eye"></i> Preview</button>
                                        @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="sa-card mb-3">
            <div class="sa-card-header"><i class="bi bi-chat-left-text me-1"></i> SMS Messages</div>
            <div class="p-4">
                <p class="small text-muted mb-3">Turn each SMS on or off and change its wording. Words in curly brackets, like <code>{name}</code>, are filled in automatically. One SMS holds 160 characters; a longer message is sent in parts and uses more credits.</p>
                <form action="{{ route('admin.system.settings.sms.templates') }}" method="POST">
                    @csrf
                    <div class="sms-tpl-list">
                        @foreach($ST::DEFAULTS as $key => $template)
                            <div class="sms-tpl">
                                <div class="sms-tpl-head">
                                    <div>
                                        <div class="fw-semibold">{{ $template['label'] }}
                                            @if($ST::isCustomized($key))<span class="badge text-bg-warning ms-1">Customized</span>@endif
                                        </div>
                                        <div class="small text-muted">{{ $template['when'] }}</div>
                                    </div>
                                    <div class="form-check form-switch m-0">
                                        <input type="hidden" name="on[{{ $key }}]" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="smsOn-{{ $key }}" name="on[{{ $key }}]" value="1" @checked($ST::isOn($key))>
                                        <label class="form-check-label small" for="smsOn-{{ $key }}">Send</label>
                                    </div>
                                </div>
                                <textarea name="text[{{ $key }}]" class="form-control sms-tpl-text" rows="2" maxlength="480" aria-label="{{ $template['label'] }} message">{{ $ST::raw($key) }}</textarea>
                                <div class="sms-tpl-foot">
                                    <span class="small text-muted">
                                        @foreach($template['placeholders'] as $placeholder)
                                            <code class="me-1" title="{{ $ST::PLACEHOLDER_HELP[$placeholder] }}">{{ '{' . $placeholder . '}' }}</code>
                                        @endforeach
                                    </span>
                                    <span class="small text-muted sms-count"></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button type="submit" name="action" value="reset" class="btn btn-outline-danger me-auto" formnovalidate data-confirm="Reset every SMS message to the default text and on/off setting?" data-confirm-tone="danger" data-confirm-ok="Reset"><i class="bi bi-arrow-counterclockwise"></i> Reset to default</button>
                        <button type="submit" name="action" value="save" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save SMS Messages</button>
                    </div>
                </form>
            </div>
        </div>

        @foreach($T::DEFAULTS as $key => $template)
            <div class="modal fade" id="emailTplEdit-{{ $key }}" tabindex="-1" aria-labelledby="emailTplEditTitle-{{ $key }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <form action="{{ route('admin.system.settings.email_templates.update', $key) }}" method="POST">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title" id="emailTplEditTitle-{{ $key }}"><i class="bi bi-envelope-paper me-1"></i> {{ $template['label'] }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <p class="small text-muted">{{ $template['when'] }}</p>
                                @if($template['placeholders'])
                                    <p class="small mb-3">Placeholders:
                                        @foreach($template['placeholders'] as $placeholder)
                                            <code class="me-2">{{ '{' . $placeholder . '}' }}</code><span class="text-muted me-3">{{ $T::PLACEHOLDER_HELP[$placeholder] }}</span>
                                        @endforeach
                                    </p>
                                @endif
                                @foreach($T::fieldsOf($key) as $field)
                                    @php
                                        $fieldId = 'emailTpl-' . $key . '-' . $field;
                                        $isLink = in_array($field, $T::LINK_FIELDS, true);
                                        $hint = match (true) {
                                            $key !== $T::FOOTER_KEY && $field === 'button' => 'Empty: uses the button text in "Layout (all emails)".',
                                            $key === $T::FOOTER_KEY && $field === 'link_text' => 'Empty: shows the site link itself (' . preg_replace('#^https?://#', '', $siteUrl) . '). The link is changed in "Site Link" above.',
                                            default => null,
                                        };
                                        $value = $T::raw($key, $field);
                                    @endphp
                                    <div class="mb-3">
                                        <label class="small fw-bold text-muted d-block mb-1" for="{{ $fieldId }}">{{ $T::fieldLabel($key, $field) }}</label>
                                        @if($isLink)
                                            <input type="text" id="{{ $fieldId }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" maxlength="300" inputmode="url" value="{{ $value }}" placeholder="https://">
                                        @elseif($T::isShort($field))
                                            <input type="text" id="{{ $fieldId }}" name="{{ $field }}" class="form-control" maxlength="200" value="{{ $value }}">
                                        @else
                                            <textarea id="{{ $fieldId }}" name="{{ $field }}" class="form-control" rows="{{ $key === $T::FOOTER_KEY || str_starts_with($field, 'msg_') || str_starts_with($field, 'inc_') || str_starts_with($field, 'close_') ? 2 : 5 }}" maxlength="3000">{{ $value }}</textarea>
                                        @endif
                                        @if($hint)<div class="form-text">{{ $hint }}</div>@endif
                                    </div>
                                @endforeach
                                <p class="small text-muted mb-0">Leave a field empty to use the default text.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="action" value="reset" class="btn btn-outline-danger me-auto" formnovalidate data-confirm="Reset this email to the default text? Your changes to it will be removed." data-confirm-tone="danger" data-confirm-ok="Reset"><i class="bi bi-arrow-counterclockwise"></i> Reset to default</button>
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="action" value="save" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="modal fade" id="emailTplPreview" tabindex="-1" aria-labelledby="emailTplPreviewTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="emailTplPreviewTitle"><i class="bi bi-eye me-1"></i> Preview</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-0">
                        <p class="small text-muted px-3 pt-3 mb-2">Sample email for "{{ \App\Services\EmailTemplates::SAMPLE['name'] }}" using the saved wording.</p>
                        <iframe title="Email preview" style="width:100%;height:60vh;border:0;background:var(--os-ivory, #f4f6f9);"></iframe>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><i class="bi bi-arrow-left"></i> Back</button>
                    </div>
                </div>
            </div>
        </div>
        <style>
            .email-tpl-actions .btn { width: auto !important; min-width: 0; height: auto; padding: 4px 10px; white-space: nowrap; }
        </style>
        <script>
            document.getElementById('emailTplPreview').addEventListener('show.bs.modal', (event) => {
                const button = event.relatedTarget;
                const modal = event.currentTarget;
                modal.querySelector('.modal-title').innerHTML = '<i class="bi bi-eye me-1"></i> ' + button.dataset.previewTitle.replace(/[<>&]/g, '');
                modal.querySelector('iframe').src = button.dataset.previewUrl;
            });
        </script>
        <style>
            .sms-credits { font-family: var(--osca-serif, Georgia, serif); font-size: 2.4rem; font-weight: 600; line-height: 1; color: var(--osca-green-dark, var(--os-forest, #183324)); font-variant-numeric: lining-nums; }
            .sms-tpl-list { display: grid; gap: 12px; }
            .sms-tpl { padding: 14px 16px; border: 1px solid var(--osca-border, var(--os-beige, #e8dec4)); border-radius: var(--osca-radius-sm, 10px); background: var(--osca-panel, #fff); }
            .sms-tpl-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 8px; }
            .sms-tpl-foot { display: flex; justify-content: space-between; gap: 12px; margin-top: 6px; flex-wrap: wrap; }
            .sms-count.is-long { color: var(--osca-gold, var(--os-gold, #a8822f)) !important; font-weight: 600; }
        </style>
        <script>
            document.querySelectorAll('.sms-tpl').forEach((card) => {
                const text = card.querySelector('.sms-tpl-text');
                const count = card.querySelector('.sms-count');
                const update = () => {
                    const length = text.value.length;
                    const parts = length <= 160 ? 1 : Math.ceil(length / 153);
                    count.textContent = length + ' characters · ' + parts + (parts === 1 ? ' SMS' : ' SMS parts') + ' (before filling in the words in brackets)';
                    count.classList.toggle('is-long', parts > 1);
                };
                text.addEventListener('input', update);
                update();
            });
        </script>
    @elseif($section === 'links')
        @php
            $PL = \App\Services\PublicLinks::class;
            $linkRows = old('links', $PL::all());
        @endphp
        <div class="sa-card">
            <div class="sa-card-header"><i class="bi bi-link-45deg me-1"></i> Helpful Links</div>
            <div class="p-4">
                <p class="small text-muted mb-3">Links seniors and their families may want to read, like DSWD or PhilHealth. They are shown on the home page under "Helpful Links" and open in a new tab. Write the description in Tagalog so seniors can read it easily. Remove every link to hide the section.</p>
                @if($errors->has('links') || $errors->has('links.*'))
                    <div class="alert alert-danger small py-2">Please check the links marked in red.</div>
                @endif
                <form action="{{ route('admin.system.settings.links.update') }}" method="POST" id="publicLinksForm">
                    @csrf
                    <div class="pl-list" id="publicLinkList">
                        @foreach($linkRows as $i => $row)
                            <div class="pl-row">
                                <div class="pl-fields">
                                    <div>
                                        <label class="small fw-bold text-muted d-block mb-1">Name</label>
                                        <input type="text" name="links[{{ $i }}][title]" value="{{ $row['title'] ?? '' }}" class="form-control @error('links.'.$i.'.title') is-invalid @enderror" maxlength="80" placeholder="e.g. PhilHealth">
                                        @error('links.'.$i.'.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div>
                                        <label class="small fw-bold text-muted d-block mb-1">Link</label>
                                        <input type="text" name="links[{{ $i }}][url]" value="{{ $row['url'] ?? '' }}" class="form-control @error('links.'.$i.'.url') is-invalid @enderror" maxlength="300" inputmode="url" placeholder="www.philhealth.gov.ph">
                                        @error('links.'.$i.'.url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="pl-wide">
                                        <label class="small fw-bold text-muted d-block mb-1">Short description (Tagalog)</label>
                                        <input type="text" name="links[{{ $i }}][description]" value="{{ $row['description'] ?? '' }}" class="form-control @error('links.'.$i.'.description') is-invalid @enderror" maxlength="200" placeholder="Ano ang mababasa dito?">
                                        @error('links.'.$i.'.description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                                <div class="pl-tools">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-pl-move="-1" title="Move up" aria-label="Move up"><i class="bi bi-arrow-up"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-pl-move="1" title="Move down" aria-label="Move down"><i class="bi bi-arrow-down"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-pl-remove title="Remove" aria-label="Remove"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="small text-muted mb-0 mt-2 {{ count($linkRows) ? 'd-none' : '' }}" id="publicLinkEmpty">No links. The section is hidden on the home page.</p>
                    <button type="button" class="btn btn-outline-success btn-sm mt-3" id="publicLinkAdd"><i class="bi bi-plus-lg me-1"></i> Add link</button>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" name="action" value="reset" class="btn btn-outline-danger me-auto" formnovalidate data-confirm="Go back to the default links (DSWD, PhilHealth, NCSC)? Your list will be replaced." data-confirm-tone="danger" data-confirm-ok="Reset"><i class="bi bi-arrow-counterclockwise"></i> Reset to default</button>
                        <a href="{{ url('/') }}#links" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="bi bi-box-arrow-up-right me-1"></i> View on home page</a>
                        <button type="submit" name="action" value="save" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save Links</button>
                    </div>
                </form>
                <template id="publicLinkTemplate">
                    <div class="pl-row">
                        <div class="pl-fields">
                            <div><label class="small fw-bold text-muted d-block mb-1">Name</label><input type="text" data-name="title" class="form-control" maxlength="80" placeholder="e.g. PhilHealth"></div>
                            <div><label class="small fw-bold text-muted d-block mb-1">Link</label><input type="text" data-name="url" class="form-control" maxlength="300" inputmode="url" placeholder="www.philhealth.gov.ph"></div>
                            <div class="pl-wide"><label class="small fw-bold text-muted d-block mb-1">Short description (Tagalog)</label><input type="text" data-name="description" class="form-control" maxlength="200" placeholder="Ano ang mababasa dito?"></div>
                        </div>
                        <div class="pl-tools">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-pl-move="-1" title="Move up" aria-label="Move up"><i class="bi bi-arrow-up"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-pl-move="1" title="Move down" aria-label="Move down"><i class="bi bi-arrow-down"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-pl-remove title="Remove" aria-label="Remove"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        <style>
            .pl-list { display: grid; gap: 12px; }
            .pl-row { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border: 1px solid var(--osca-border, var(--os-beige, #e8dec4)); border-radius: var(--osca-radius-sm, 10px); background: var(--osca-panel, #fff); }
            .pl-fields { flex: 1; display: grid; grid-template-columns: 1fr 1.4fr; gap: 10px; min-width: 0; }
            .pl-wide { grid-column: 1 / -1; }
            .pl-tools { display: flex; flex-direction: column; gap: 6px; padding-top: 22px; }
            .pl-tools .btn { width: 34px !important; min-width: 0; padding: 4px 0; }
            @media (max-width: 767.98px) { .pl-fields { grid-template-columns: 1fr; } .pl-row { flex-direction: column; } .pl-tools { flex-direction: row; padding-top: 0; } }
        </style>
        <script>
            (() => {
                const list = document.getElementById('publicLinkList');
                const empty = document.getElementById('publicLinkEmpty');
                const max = {{ \App\Services\PublicLinks::MAX }};
                const addButton = document.getElementById('publicLinkAdd');
                // Inputs are renamed in order before saving, so the saved list follows what is on screen.
                const renumber = () => {
                    list.querySelectorAll('.pl-row').forEach((row, index) => {
                        row.querySelectorAll('input').forEach((input) => {
                            const field = input.dataset.name || input.name.replace(/^links\[\d+\]\[(\w+)\]$/, '$1');
                            input.dataset.name = field;
                            input.name = 'links[' + index + '][' + field + ']';
                        });
                    });
                    const count = list.querySelectorAll('.pl-row').length;
                    empty.classList.toggle('d-none', count > 0);
                    addButton.disabled = count >= max;
                };
                addButton.addEventListener('click', () => {
                    list.appendChild(document.getElementById('publicLinkTemplate').content.cloneNode(true));
                    renumber();
                    list.lastElementChild.querySelector('input').focus();
                });
                list.addEventListener('click', (event) => {
                    const row = event.target.closest('.pl-row');
                    if (!row) return;
                    if (event.target.closest('[data-pl-remove]')) { row.remove(); renumber(); return; }
                    const move = event.target.closest('[data-pl-move]');
                    if (!move) return;
                    if (move.dataset.plMove === '-1' && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
                    if (move.dataset.plMove === '1' && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
                    renumber();
                });
                renumber();
            })();
        </script>
    @elseif($section === 'notifications')
        <div class="sa-card">
            <div class="sa-card-header"><i class="bi bi-bell me-1"></i> Notification Settings</div>
            <div class="p-4">
                <p class="small text-muted mb-4">Global channel switches for notifications sent by the system.</p>
                <form action="{{ route('admin.system.settings.notifications.update') }}" method="POST">
                    @csrf
                    @foreach(['email' => 'Email notifications', 'in_app' => 'In-app notifications'] as $channel => $label)
                        @php $key = 'notifications_' . $channel . '_enabled'; @endphp
                        <input type="hidden" name="{{ $key }}" value="0">
                        <div class="form-check form-switch border-bottom py-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="{{ $key }}" name="{{ $key }}" value="1" @checked(old($key, $notifications[$channel]) === '1')>
                            <label class="form-check-label fw-semibold" for="{{ $key }}">{{ $label }}</label>
                            @if($channel === 'email')<div class="form-text">Delivery also depends on the SMTP configuration.</div>@endif
                        </div>
                    @endforeach
                    <button type="submit" class="btn-sa-primary mt-4"><i class="bi bi-check-lg me-1"></i> Save Notification Settings</button>
                </form>
            </div>
        </div>
    @elseif($section === 'security')
        <div class="sa-card">
            <div class="sa-card-header"><i class="bi bi-shield-lock me-1"></i> Security</div>
            <div class="p-4">
                <p class="small text-muted mb-4">Login lockout policy for admin, barangay admin, and senior accounts. A new policy applies to the next login attempts.</p>
                <form action="{{ route('admin.system.settings.security.update') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="small fw-bold text-muted d-block mb-1">Failed attempts before lock</label>
                        <input type="number" name="security_lockout_attempts" class="form-control" min="2" max="10" value="{{ old('security_lockout_attempts', $security['lockout_attempts']) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="small fw-bold text-muted d-block mb-1">Lockout duration (hours)</label>
                        <input type="number" name="security_lockout_hours" class="form-control" min="1" max="168" value="{{ old('security_lockout_hours', $security['lockout_hours']) }}" required>
                    </div>
                    <div class="col-12">
                        <h3 class="h6 fw-bold mb-1 mt-2"><i class="bi bi-hourglass-split me-1"></i> Login Form Lock</h3>
                        <p class="small text-muted mb-0">After wrong credentials, the username, password and login button of that device cannot be used until the time is up. A countdown is shown on the login page. Set the duration to 0 to turn it off.</p>
                    </div>
                    <div class="col-md-6">
                        <label class="small fw-bold text-muted d-block mb-1">Wrong tries before the form locks</label>
                        <input type="number" name="security_form_lock_attempts" class="form-control" min="1" max="10" value="{{ old('security_form_lock_attempts', $security['form_lock_attempts']) }}" required>
                    </div>
                    @php
                        $lockSeconds = (int) $security['form_lock_seconds'];
                        $lockUnit = old('form_lock_unit', $lockSeconds >= 60 && $lockSeconds % 60 === 0 ? 'minutes' : 'seconds');
                        $lockAmount = old('form_lock_amount', $lockUnit === 'minutes' ? intdiv($lockSeconds, 60) : $lockSeconds);
                    @endphp
                    <div class="col-md-6">
                        <label class="small fw-bold text-muted d-block mb-1" for="formLockAmount">Form lock duration</label>
                        <div class="input-group">
                            <input type="number" id="formLockAmount" name="form_lock_amount" class="form-control @error('form_lock_amount') is-invalid @enderror" min="0" max="3600" value="{{ $lockAmount }}" required>
                            <select name="form_lock_unit" class="form-select" style="max-width: 9rem" aria-label="Unit">
                                <option value="seconds" @selected($lockUnit === 'seconds')>Seconds</option>
                                <option value="minutes" @selected($lockUnit === 'minutes')>Minutes</option>
                            </select>
                        </div>
                        @error('form_lock_amount')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        <div class="small text-muted mt-1">Now: {{ $lockSeconds ? \App\Services\LoginFormLock::describe($lockSeconds) : 'off' }}. Up to 60 minutes; 0 turns it off.</div>
                    </div>
                    <div class="col-12">
                        <h3 class="h6 fw-bold mb-1 mt-2"><i class="bi bi-key me-1"></i> Admin PIN and idle lock</h3>
                        <p class="small text-muted mb-2">Every admin account types a 4 to 6 digit PIN after the password; each admin sets it on the first sign-in and changes it from the profile box. A forgotten PIN: reset the account's password on Reset Password, which clears the PIN.</p>
                        @if(!$security['pin_ready'])
                            <div class="alert alert-warning small mb-2">Run <code>php artisan migrate --force</code> on the server to turn on the PIN.</div>
                        @endif
                        <input type="hidden" name="security_otp_admin_login" value="0">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="security_otp_admin_login" name="security_otp_admin_login" value="1" @checked(old('security_otp_admin_login', $security['pin'] ? '1' : '0') === '1')>
                            <label class="form-check-label" for="security_otp_admin_login"><strong>Ask for the PIN</strong><span class="d-block small text-muted">On the lock screen after the idle minutes below (set once on the first sign-in). Turned off, admins sign in with the password only and the pages do not lock.</span></label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="small fw-bold text-muted d-block mb-1" for="idleLockMinutes">Lock the admin pages after no activity (minutes)</label>
                        <input type="number" id="idleLockMinutes" name="security_idle_lock_minutes" class="form-control @error('security_idle_lock_minutes') is-invalid @enderror" min="0" max="120" value="{{ old('security_idle_lock_minutes', $security['idle_minutes']) }}" required>
                        @error('security_idle_lock_minutes')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        <div class="small text-muted mt-1">A countdown shows during the last 30 seconds; then the PIN opens the pages again. 0 turns it off. Admin pages only.</div>
                    </div>
                    <div class="col-12">
                        <h3 class="h6 fw-bold mb-1 mt-2"><i class="bi bi-shield-check me-1"></i> One-time codes (OTP)</h3>
                        <p class="small text-muted mb-2">A 6-digit code sent by email or SMS, valid for 10 minutes. Forgot password always uses a code.</p>
                        @if(!$security['otp_ready'])
                            <div class="alert alert-warning small mb-2">Run <code>php artisan migrate --force</code> on the server to turn on the codes.</div>
                        @endif
                        <p class="small mb-2">
                            Email: <strong class="{{ $security['otp_email'] ? 'text-success' : 'text-danger' }}">{{ $security['otp_email'] ? 'ready' : 'not set up (SMTP)' }}</strong>
                            · SMS: <strong class="{{ $security['otp_sms'] ? 'text-success' : 'text-danger' }}">{{ $security['otp_sms'] ? 'ready' : 'off' }}</strong>
                        </p>
                        @foreach([
                            'security_otp_contact_change' => ['contact_change', 'New phone or email on the senior profile', 'Code sent to the new number (SMS) and the new email before the change goes to the Encoder.'],
                            'security_otp_registration' => ['registration', 'Registration (new members and "May record na ako")', 'Code sent to the mobile number on the form, or to the email when SMS is off.'],
                        ] as $field => [$key, $label, $help])
                            <input type="hidden" name="{{ $field }}" value="0">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="{{ $field }}" name="{{ $field }}" value="1" @checked(old($field, $security['otp'][$key] ? '1' : '0') === '1')>
                                <label class="form-check-label" for="{{ $field }}"><strong>{{ $label }}</strong><span class="d-block small text-muted">{{ $help }}</span></label>
                            </div>
                        @endforeach
                    </div>
                    <div class="col-12"><button type="submit" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save Security Settings</button></div>
                </form>
            </div>
        </div>
    @elseif($section === 'backup')
        @php $oldUploads = rescue(fn () => \App\Services\SeniorFiles::oldFilesLeft(), 0, false); @endphp
        @if($oldUploads > 0)
            <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <span><i class="bi bi-shield-exclamation me-1"></i> {{ number_format($oldUploads) }} older upload(s) are still in the public folder.</span>
                <form method="POST" action="{{ route('admin.system.settings.secure_uploads') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success">Move to private storage</button>
                </form>
            </div>
        @endif
        <div class="sa-card mb-3">
            <div class="sa-card-header"><i class="bi bi-database-down me-1"></i> Backup</div>
            <div class="p-4">
                <p class="small text-muted mb-2">Two kinds of backup, both kept in private storage (not in the public web folder). Both are needed to restore the system:</p>
                <ul class="small text-muted mb-3 ps-3">
                    <li><strong>Database</strong>: every record. Made daily on its own; old ones are removed based on the setting below.</li>
                    <li><strong>Files</strong>: a ZIP of every upload (senior IDs and documents, photos, referral files, forms). Made weekly on its own; the newest {{ \App\Services\FileBackupService::KEEP }} are kept.</li>
                </ul>
                <div class="alert alert-warning small py-2"><i class="bi bi-exclamation-triangle me-1"></i> These copies are on the same server. Download the newest database and files backups regularly (for example weekly) and keep them on another device or drive. Your to-do list reminds you when none was downloaded in {{ \App\Services\BackupDownloadReminder::EVERY_DAYS }} days.</div>
                @if(!empty($backupDownloads))
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach($backupDownloads as $kind => $info)
                            <div @class(['border rounded-3 px-3 py-2 small flex-grow-1', 'border-warning bg-warning-subtle' => $info['due']])>
                                <div class="fw-semibold">{{ $info['label'] }} backup</div>
                                @if(!$info['latest'])
                                    <span class="text-muted">No backup yet.</span>
                                @elseif($info['last_download'])
                                    Last downloaded {{ $info['last_download']->diffForHumans() }}
                                    @if($info['due'])<span class="fw-semibold">: download the newest one.</span>@endif
                                @else
                                    <span class="fw-semibold">Never downloaded: download the newest one.</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
                @if(!$backupAvailable)
                    <div class="alert alert-warning small">Database backups work with a MySQL database only.</div>
                @endif
                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('admin.system.settings.backup.create') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-sa-primary" @disabled(!$backupAvailable)><i class="bi bi-cloud-arrow-down me-1"></i> Create Database Backup</button>
                    </form>
                    <form action="{{ route('admin.system.settings.backup.files') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-sa-outline"><i class="bi bi-file-earmark-zip me-1"></i> Create Files Backup</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="sa-card mb-3" id="unusedUploads">
            <div class="sa-card-header"><i class="bi bi-trash3 me-1"></i> Unused Uploads</div>
            <div class="p-4">
                <p class="small text-muted mb-3">Senior files (IDs, photos, requirements, proofs, referral files) that no record uses any more, for example after a senior or an application was deleted. Files from the last {{ \App\Services\UnusedUploads::MIN_AGE_HOURS }} hours are not counted.</p>
                @if(!request()->boolean('check_unused'))
                    <a href="{{ route('admin.system.settings', ['section' => 'backup', 'check_unused' => 1]) }}#unusedUploads" class="btn-sa-outline"><i class="bi bi-search me-1"></i> Check for Unused Files</a>
                @else
                    @php
                        $unusedFiles = \App\Services\UnusedUploads::find();
                        $unusedBytes = array_sum(array_column($unusedFiles, 'size'));
                    @endphp
                    @if(empty($unusedFiles))
                        <div class="alert alert-success small py-2 mb-0"><i class="bi bi-check-circle me-1"></i> No unused files. Every uploaded senior file belongs to a record.</div>
                    @else
                        <div class="alert alert-warning small py-2"><i class="bi bi-exclamation-triangle me-1"></i> {{ number_format(count($unusedFiles)) }} unused file(s), {{ \App\Services\UnusedUploads::humanSize($unusedBytes) }} in all. Create a files backup first if you may need them later.</div>
                        <div class="table-responsive mb-3" style="max-height: 280px;">
                            <table class="table table-sm small align-middle mb-0">
                                <thead><tr><th>File</th><th class="text-end">Size</th><th>Uploaded</th></tr></thead>
                                <tbody>
                                    @foreach(array_slice($unusedFiles, 0, 100) as $file)
                                        <tr>
                                            <td class="text-break">{{ $file['path'] }}</td>
                                            <td class="text-end text-nowrap">{{ \App\Services\UnusedUploads::humanSize($file['size']) }}</td>
                                            <td class="text-nowrap">{{ \Illuminate\Support\Carbon::createFromTimestamp($file['modified'])->timezone(config('app.timezone'))->format('M d, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if(count($unusedFiles) > 100)
                            <p class="small text-muted">Showing the oldest 100.</p>
                        @endif
                        <form method="POST" action="{{ route('admin.system.settings.unused_uploads.delete') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger"
                                data-confirm-title="Delete unused files?"
                                data-confirm="{{ number_format(count($unusedFiles)) }} file(s) that no record uses will be deleted from the server. This cannot be undone."
                                data-confirm-ok="Delete files" data-confirm-tone="danger">
                                <i class="bi bi-trash3 me-1"></i> Delete {{ number_format(count($unusedFiles)) }} Unused File(s)
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        <div class="sa-card mb-3">
            <div class="sa-card-header"><i class="bi bi-robot me-1"></i> Automation</div>
            <div class="p-4">
                <p class="small text-muted mb-3">
                    Once a day the system does these on its own: a <strong>database backup</strong> (and a <strong>files backup</strong> once a week), day-of reminders for Federation broadcasts,
                    a reminder to the Encoder from the 25th when no masterlist was submitted (can be turned off below), and on the 1st of the month, a notice that the
                    <strong>monthly report</strong> is ready plus the <strong>incentive list</strong>. It runs on the first admin page load of the day
                    (or through the scheduler, if set up).
                </p>
                <form action="{{ route('admin.system.settings.automation.update') }}" method="POST" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-sm-6">
                        <label class="form-label fw-semibold" for="automationBackupEnabled">Daily automatic backup</label>
                        <select class="form-select" id="automationBackupEnabled" name="automation_backup_enabled">
                            <option value="1" @selected($automation['backup_enabled'])>On</option>
                            <option value="0" @selected(!$automation['backup_enabled'])>Off</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label fw-semibold" for="automationBackupKeep">Backups to keep</label>
                        <input type="number" class="form-control" id="automationBackupKeep" name="automation_backup_keep" min="3" max="90" value="{{ $automation['backup_keep'] }}">
                        <div class="form-text">Older ones are removed so the disk does not fill up.</div>
                    </div>
                    <div class="col-sm-2">
                        <button type="submit" class="btn-sa-primary w-100">Save</button>
                    </div>
                </form>

                <div class="mt-4">
                    <div class="small fw-semibold mb-2">Last run:
                        {{ $automation['last_run_at'] ? \Illuminate\Support\Carbon::parse($automation['last_run_at'])->format('M d, Y g:i A') : 'Not run yet' }}
                    </div>
                    @if($automation['last_results'])
                        <ul class="list-unstyled small mb-0">
                            @foreach($automation['last_results'] as $task => $result)
                                <li class="d-flex gap-2 py-1 border-bottom">
                                    <i class="bi {{ str_starts_with($result, 'error') ? 'bi-x-circle-fill text-danger' : (str_starts_with($result, 'skipped') ? 'bi-dash-circle text-muted' : 'bi-check-circle-fill text-success') }}"></i>
                                    <span class="fw-semibold" style="min-width: 160px;">{{ \Illuminate\Support\Str::headline($task) }}</span>
                                    <span class="text-muted">{{ $result }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>

        <div class="sa-card">
            <div class="sa-card-header">Available Backups</div>
            <div class="sa-table-wrap">
                <table class="sa-table">
                    <thead><tr><th>Filename</th><th>Type</th><th>Created</th><th>Size</th><th>Download</th></tr></thead>
                    <tbody>
                    @forelse($backups as $backup)
                        <tr>
                            <td class="fw-semibold">{{ $backup['filename'] }}
                                @if(in_array($backup['filename'], $downloadedBackups ?? [], true))<span class="badge bg-success-subtle text-success-emphasis ms-1" title="Downloaded at least once">Downloaded</span>@endif
                            </td>
                            <td>{{ $backup['kind'] ?? 'Database' }}</td>
                            <td>{{ $backup['created_at']->format('M d, Y g:i A') }}</td>
                            <td>{{ number_format($backup['size'] / 1048576, 2) }} MB</td>
                            <td><a class="btn-sa-outline btn-sm" href="{{ route('admin.system.settings.backup.download', $backup['filename']) }}" aria-label="Download backup"><i class="bi bi-download"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No backups yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="sa-card">
                    <div class="sa-card-header"><i class="bi bi-sliders me-1"></i> General Settings</div>
                    <div class="p-4">
                        <form action="{{ route('admin.system.settings.update') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label class="small fw-bold text-muted d-block mb-1">System Name</label>
                                <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" class="form-control" required>
                            </div>
                            <hr class="my-4">
                            <h6 class="fw-bold mb-2"><i class="bi bi-building me-1"></i> OSCA Office Details</h6>
                            <p class="small text-muted mb-3">Shown to the public on the home page (footer and help).</p>
                            <div class="row g-2 mb-3">
                                <div class="col-12">
                                    <label class="small fw-bold text-muted d-block mb-1" for="officeAddress">Office address</label>
                                    <input type="text" id="officeAddress" name="office_address" value="{{ old('office_address', $settings['office_address']) }}" class="form-control" maxlength="200">
                                </div>
                                <div class="col-12">
                                    <label class="small fw-bold text-muted d-block mb-1" for="officeHours">Office hours</label>
                                    <input type="text" id="officeHours" name="office_hours" value="{{ old('office_hours', $settings['office_hours']) }}" class="form-control" maxlength="150" placeholder="Monday to Friday, 8:00 AM – 5:00 PM">
                                </div>
                                <div class="col-sm-6">
                                    <label class="small fw-bold text-muted d-block mb-1" for="officePhone">Phone number</label>
                                    <input type="text" id="officePhone" name="office_phone" value="{{ old('office_phone', $settings['office_phone']) }}" class="form-control" maxlength="60" placeholder="e.g. (043) 123 4567">
                                </div>
                                <div class="col-sm-6">
                                    <label class="small fw-bold text-muted d-block mb-1" for="officeEmail">Email</label>
                                    <input type="email" id="officeEmail" name="office_email" value="{{ old('office_email', $settings['office_email']) }}" class="form-control @error('office_email') is-invalid @enderror" maxlength="150">
                                    @error('office_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <hr class="my-4">
                            <h6 class="fw-bold mb-2"><i class="bi bi-image me-1"></i> Home Page Photo</h6>
                            <p class="small text-muted mb-3">The large photo at the top of the home page. A wide (landscape) photo of the OSCA office works best, at least 1600 px wide.</p>
                            <div class="d-flex flex-wrap gap-3 align-items-start mb-3">
                                <img src="{{ \App\Services\SystemSettingsService::landingHeroUrl() }}" alt="Current home page photo" id="heroPreview"
                                     style="width: 240px; aspect-ratio: 16 / 9; object-fit: cover; border: 1px solid var(--os-beige); border-radius: 10px;">
                                <div class="flex-grow-1" style="min-width: 220px;">
                                    <label class="small fw-bold text-muted d-block mb-1" for="landingHeroImage">Upload a new photo</label>
                                    <input type="file" id="landingHeroImage" name="landing_hero_image" accept="image/jpeg,image/png,image/webp" class="form-control @error('landing_hero_image') is-invalid @enderror">
                                    @error('landing_hero_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">JPG, PNG or WEBP, up to 6 MB.</div>
                                    @if(!empty($settings['landing_hero_image']))
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" value="1" id="landingHeroReset" name="landing_hero_reset">
                                            <label class="form-check-label small" for="landingHeroReset">Use the default photo instead</label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <script>
                                document.getElementById('landingHeroImage')?.addEventListener('change', function () {
                                    const file = this.files && this.files[0];
                                    if (file) document.getElementById('heroPreview').src = URL.createObjectURL(file);
                                });
                            </script>
                            <hr class="my-4">
                            <h6 class="fw-bold mb-2"><i class="bi bi-flag me-1"></i> Vision and Mission</h6>
                            <p class="small text-muted mb-3">Shown on the home page. Leave both empty to hide the section. Use the office's official wording.</p>
                            <div class="row g-2 mb-3">
                                <div class="col-12">
                                    <label class="small fw-bold text-muted d-block mb-1" for="officeVision">Vision</label>
                                    <textarea id="officeVision" name="office_vision" class="form-control @error('office_vision') is-invalid @enderror" rows="3" maxlength="1000">{{ old('office_vision', $settings['office_vision']) }}</textarea>
                                    @error('office_vision')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="small fw-bold text-muted d-block mb-1" for="officeMission">Mission</label>
                                    <textarea id="officeMission" name="office_mission" class="form-control @error('office_mission') is-invalid @enderror" rows="4" maxlength="1500">{{ old('office_mission', $settings['office_mission']) }}</textarea>
                                    @error('office_mission')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <hr class="my-4">
                            <h6 class="fw-bold mb-2"><i class="bi bi-cone-striped me-1"></i> Maintenance Mode</h6>
                            <p class="small text-muted mb-3">When ON, other users see the maintenance page; only the System Admin has access.</p>
                            <input type="hidden" name="maintenance_mode" value="0">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="maintToggle" name="maintenance_mode" value="1" @checked(old('maintenance_mode', $settings['maintenance_mode']) === '1')>
                                <label class="form-check-label fw-semibold" for="maintToggle">Turn on Maintenance Mode</label>
                            </div>
                            <div class="mb-4">
                                <label class="small fw-bold text-muted d-block mb-1">Maintenance Page Message</label>
                                <textarea name="maintenance_message" class="form-control" rows="3">{{ old('maintenance_message', $settings['maintenance_message']) }}</textarea>
                            </div>
                            <button type="submit" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save Settings</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sa-card">
                    <div class="sa-card-header"><i class="bi bi-info-circle-fill me-1"></i> System Info</div>
                    <div class="sa-table-wrap">
                        <table class="sa-table"><tbody>
                            <tr><td class="fw-semibold" style="width:45%;">Laravel Version</td><td>{{ $systemInfo['laravel_version'] }}</td></tr>
                            <tr><td class="fw-semibold">PHP Version</td><td>{{ $systemInfo['php_version'] }}</td></tr>
                            <tr><td class="fw-semibold">Database</td><td>{{ $systemInfo['db_connection'] }}</td></tr>
                            <tr><td class="fw-semibold">Environment</td><td>{{ $systemInfo['environment'] }}</td></tr>
                        </tbody></table>
                    </div>
                </div>
            </div>
        </div>
    @endif

@endsection
