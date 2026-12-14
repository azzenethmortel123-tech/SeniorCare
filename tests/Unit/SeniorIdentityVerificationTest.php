<?php

namespace Tests\Unit;

use App\Services\SeniorIdentityVerification;
use Illuminate\Http\Request;
use Tests\TestCase;

class SeniorIdentityVerificationTest extends TestCase
{
    public function test_check_results_are_kept_without_storing_face_data(): void
    {
        $attributes = (new SeniorIdentityVerification())->registrationAttributes(Request::create('/', 'POST', [
            'id_ocr_status' => 'matched',
            'id_ocr_name_match' => '1',
            'id_ocr_birthdate_match' => '1',
            'id_ocr_birthdate' => '1950-03-02',
            'face_match_status' => 'live',
            'face_descriptor' => json_encode(array_fill(0, 128, 0.05)),
        ]));

        $this->assertSame('matched', $attributes['id_ocr_status']);
        $this->assertTrue($attributes['id_ocr_details']['name_match']);
        $this->assertSame('1950-03-02', $attributes['id_ocr_details']['birthdate_on_id']);
        $this->assertSame('live', $attributes['face_match_status']);
        $this->assertNull($attributes['face_match_distance']);
        $this->assertArrayNotHasKey('face_descriptor', $attributes);
    }

    public function test_unknown_statuses_fall_back_to_not_checked(): void
    {
        $attributes = (new SeniorIdentityVerification())->registrationAttributes(
            Request::create('/', 'POST', ['id_ocr_status' => 'genuine', 'face_match_status' => 'verified'])
        );

        $this->assertSame('not_checked', $attributes['id_ocr_status']);
        $this->assertSame('not_checked', $attributes['face_match_status']);
    }

    public function test_an_id_birthday_under_60_is_reported(): void
    {
        $this->assertTrue(SeniorIdentityVerification::idShowsUnderage(Request::create('/', 'POST', ['id_ocr_status' => 'underage'])));
        $this->assertFalse(SeniorIdentityVerification::idShowsUnderage(Request::create('/', 'POST', ['id_ocr_status' => 'matched'])));
    }

    public function test_review_flag(): void
    {
        $this->assertTrue(SeniorIdentityVerification::needsReview('mismatch', 'matched'));
        $this->assertTrue(SeniorIdentityVerification::needsReview('matched', 'no_face'));
        $this->assertTrue(SeniorIdentityVerification::needsReview('underage', 'live'));
        $this->assertTrue(SeniorIdentityVerification::needsReview('matched', 'not_live'));
        $this->assertFalse(SeniorIdentityVerification::needsReview('matched', 'live'));
        $this->assertFalse(SeniorIdentityVerification::needsReview('matched', 'uploaded'));
        $this->assertFalse(SeniorIdentityVerification::needsReview('matched', 'matched'));
        $this->assertFalse(SeniorIdentityVerification::needsReview('not_checked', 'not_checked'));
    }

    public function test_the_id_passes_only_when_both_the_name_and_the_birthday_match(): void
    {
        $passes = function (array $input): bool {
            try {
                SeniorIdentityVerification::assertIdChecked(Request::create('/', 'POST', $input));

                return true;
            } catch (\Illuminate\Validation\ValidationException) {
                return false;
            }
        };

        $this->assertTrue($passes(['id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1']));
        $this->assertFalse($passes(['id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '0']));
        $this->assertFalse($passes(['id_ocr_status' => 'partial', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '0', 'id_check_attempts' => '9']));
        $this->assertFalse($passes(['id_ocr_status' => 'wrong_type', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1', 'id_check_attempts' => '9']));
        $this->assertFalse($passes(['id_ocr_status' => 'unreadable', 'id_check_attempts' => '9']));
    }

    public function test_online_account_creation_also_requires_a_live_camera_check(): void
    {
        $matchedId = [
            'id_ocr_status' => 'matched',
            'id_ocr_name_match' => '1',
            'id_ocr_birthdate_match' => '1',
        ];
        $passes = function (array $input) use ($matchedId): bool {
            try {
                SeniorIdentityVerification::assertIdChecked(
                    Request::create('/', 'POST', array_merge($matchedId, $input)),
                    true
                );

                return true;
            } catch (\Illuminate\Validation\ValidationException) {
                return false;
            }
        };

        $this->assertTrue($passes(['face_match_status' => 'live']));
        $this->assertFalse($passes([]));
        $this->assertFalse($passes(['face_match_status' => 'not_live']));
        $this->assertFalse($passes(['face_match_status' => 'uploaded']));
    }
}
