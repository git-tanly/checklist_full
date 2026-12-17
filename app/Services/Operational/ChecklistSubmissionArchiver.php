<?php

namespace App\Services\Operational;

use App\Models\ChecklistSubmission;
use App\Models\ChecklistSubmissionRevision;
use App\Models\ChecklistSubmissionRevisionAnswer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChecklistSubmissionArchiver
{
    /**
     * Salin submission dan seluruh jawabannya ke tabel arsip sebelum
     * status penolakan diterapkan. Dipanggil dalam transaksi yang sama
     * dengan reject agar arsip dan perubahan status selalu konsisten.
     */
    public function archiveOnReject(ChecklistSubmission $submission, string $verificationNote): ChecklistSubmissionRevision
    {
        return DB::transaction(function () use ($submission, $verificationNote) {
            $now = now();
            $verifierId = Auth::id();

            $revision = ChecklistSubmissionRevision::create([
                'submission_id' => $submission->id,
                'restaurant_id' => $submission->restaurant_id,
                'section_id' => $submission->section_id,
                'employee_id' => $submission->employee_id,
                'session_type' => $submission->session_type,
                'date' => $submission->date,
                'status' => 'rejected',
                'verified_by' => $verifierId,
                'verified_at' => $now,
                'verification_note' => $verificationNote,
                'submitted_at' => $submission->submitted_at,
                'rejected_at' => $now,
            ]);

            foreach ($submission->answers as $answer) {
                ChecklistSubmissionRevisionAnswer::create([
                    'revision_id' => $revision->id,
                    'question_id' => $answer->question_id,
                    'answer_number' => $answer->answer_number,
                    'answer_boolean' => $answer->answer_boolean,
                    'remarks' => $answer->remarks,
                    'photo_path' => $answer->photo_path,
                    'correction_note' => $answer->correction_note,
                    'correction_photo_path' => $answer->correction_photo_path,
                    'corrected_by' => $answer->corrected_by,
                    'corrected_at' => $answer->corrected_at,
                    'result' => $answer->result,
                    'check_point' => $answer->check_point,
                    'key_check_point' => $answer->key_check_point,
                    'answer_type' => $answer->answer_type,
                    'unit' => $answer->unit,
                    'std_min' => $answer->std_min,
                    'std_max' => $answer->std_max,
                    'temp_max' => $answer->temp_max,
                ]);
            }

            $submission->update([
                'status' => 'rejected',
                'verified_by' => $verifierId,
                'verified_at' => $now,
                'verification_note' => $verificationNote,
            ]);

            return $revision;
        });
    }

    /**
     * Salin snapshot sebelum koreksi manager diterapkan, agar NOT OK
     * versi awal tetap tersimpan walau jawaban aktif kemudian diperbaiki.
     * Koreksi tidak mengubah status submission (tetap pending).
     */
    public function archiveOnCorrection(ChecklistSubmission $submission): ChecklistSubmissionRevision
    {
        return DB::transaction(function () use ($submission) {
            $now = now();
            $verifierId = Auth::id();

            $revision = ChecklistSubmissionRevision::create([
                'submission_id' => $submission->id,
                'restaurant_id' => $submission->restaurant_id,
                'section_id' => $submission->section_id,
                'employee_id' => $submission->employee_id,
                'session_type' => $submission->session_type,
                'date' => $submission->date,
                'status' => 'pending',
                'verified_by' => $verifierId,
                'verified_at' => $now,
                'verification_note' => null,
                'submitted_at' => $submission->submitted_at,
                'rejected_at' => $now,
            ]);

            foreach ($submission->answers as $answer) {
                ChecklistSubmissionRevisionAnswer::create([
                    'revision_id' => $revision->id,
                    'question_id' => $answer->question_id,
                    'answer_number' => $answer->answer_number,
                    'answer_boolean' => $answer->answer_boolean,
                    'remarks' => $answer->remarks,
                    'photo_path' => $answer->photo_path,
                    'correction_note' => $answer->correction_note,
                    'correction_photo_path' => $answer->correction_photo_path,
                    'corrected_by' => $answer->corrected_by,
                    'corrected_at' => $answer->corrected_at,
                    'result' => $answer->result,
                    'check_point' => $answer->check_point,
                    'key_check_point' => $answer->key_check_point,
                    'answer_type' => $answer->answer_type,
                    'unit' => $answer->unit,
                    'std_min' => $answer->std_min,
                    'std_max' => $answer->std_max,
                    'temp_max' => $answer->temp_max,
                ]);
            }

            return $revision;
        });
    }
}
