<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Session
        Schema::table('sessions', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_sessions_user')->references('id_user')->on('users')->onDelete('cascade');
        });

        // User
        foreach (['users_personal', 'users_data', 'users_phone', 'users_social_media', 'users_account_status', 'users_remember_token'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                $table->foreign('id_user', 'fk_' . $tbl . '_user')->references('id_user')->on('users')->onDelete('cascade');
            });
        }

        // Documents
        Schema::table('documents', function (Blueprint $table) {
            $table->foreign('owner_id', 'fk_documents_owner')->references('id_user')->on('users')->onDelete('cascade');
        });

        Schema::table('documents_information', function (Blueprint $table) {
            $table->foreign('id_document', 'fk_docinfo_doc')->references('id_document')->on('documents')->onDelete('cascade');
        });

        Schema::table('documents_publicity', function (Blueprint $table) {
            $table->foreign('id_document', 'fk_docpub_doc')->references('id_document')->on('documents')->onDelete('cascade');
        });

        Schema::table('documents_collaborator', function (Blueprint $table) {
            $table->foreign('id_document', 'fk_dcollab_doc')->references('id_document')->on('documents')->onDelete('cascade');
            $table->foreign('id_user', 'fk_dcollab_user')->references('id_user')->on('users')->onDelete('cascade');
        });

        Schema::table('documents_versions', function (Blueprint $table) {
            $table->foreign('id_document', 'fk_docver_doc')->references('id_document')->on('documents')->onDelete('cascade');
        });

        Schema::table('documents_file', function (Blueprint $table) {
            $table->foreign('id_document_version', 'fk_docfile_ver')->references('id_document_version')->on('documents_versions')->onDelete('cascade');
            $table->foreign('id_file_document', 'fk_docfile_file')->references('id_file_document')->on('files_documents')->onDelete('cascade');
        });

        Schema::table('documents_audit_logs', function (Blueprint $table) {
            $table->foreign('id_document', 'fk_daudit_doc')->references('id_document')->on('documents')->onDelete('cascade');
            $table->foreign('id_user', 'fk_daudit_user')->references('id_user')->on('users')->onDelete('set null');
        });

        // Documents signatures
        Schema::table('documents_signatures', function (Blueprint $table) {
            $table->foreign('id_document', 'fk_dsig_doc')->references('id_document')->on('documents')->onDelete('cascade');
        });

        Schema::table('documents_signatures_type', function (Blueprint $table) {
            $table->foreign('id_document_signature', 'fk_dsigtype_dsig')->references('id_document_signature')->on('documents_signatures')->onDelete('cascade');
        });

        Schema::table('documents_signatures_status', function (Blueprint $table) {
            $table->foreign('id_document_signature', 'fk_dsigstatus_dsig')->references('id_document_signature')->on('documents_signatures')->onDelete('cascade');
        });

        Schema::table('documents_signatures_signer', function (Blueprint $table) {
            $table->foreign('id_document_signature', 'fk_dsigsigner_dsig')->references('id_document_signature')->on('documents_signatures')->onDelete('cascade');
            $table->foreign('id_document_collaborator', 'fk_dsigsigner_dcollab')->references('id_document_collaborator')->on('documents_collaborator')->onDelete('cascade');
            $table->foreign('id_signature_type', 'fk_dsigsigner_sigtype')->references('id_signature_type')->on('signatures_type')->onDelete('set null');
        });

        Schema::table('documents_signatures_permission', function (Blueprint $table) {
            $table->foreign('id_document_signature', 'fk_dsigperm_dsig')->references('id_document_signature')->on('documents_signatures')->onDelete('cascade');
            $table->foreign('id_document_collaborator', 'fk_dsigperm_dcollab')->references('id_document_collaborator')->on('documents_collaborator')->onDelete('cascade');
        });

        Schema::table('documents_signatures_flows', function (Blueprint $table) {
            $table->foreign('id_document_signature', 'fk_dsigflow_dsig')->references('id_document_signature')->on('documents_signatures')->onDelete('cascade');
            $table->foreign('id_dc_sign_permission', 'fk_dsigflow_perm')->references('id_document_signature_permission')->on('documents_signatures_permission')->onDelete('cascade');
        });

        // Signatures
        Schema::table('signatures', function (Blueprint $table) {
            $table->foreign('id_user', 'fk_sig_user')->references('id_user')->on('users')->onDelete('cascade');
        });

        Schema::table('signatures_type', function (Blueprint $table) {
            $table->foreign('id_signature', 'fk_sigtype_sig')->references('id_signature')->on('signatures')->onDelete('cascade');
        });

        Schema::table('signatures_drawings', function (Blueprint $table) {
            $table->foreign('id_signature_type', 'fk_sigdraw_sigtype')->references('id_signature_type')->on('signatures_type')->onDelete('cascade');
        });

        Schema::table('signatures_files', function (Blueprint $table) {
            $table->foreign('id_signature_type', 'fk_sigfile_sigtype')->references('id_signature_type')->on('signatures_type')->onDelete('cascade');
            $table->foreign('id_file_signature', 'fk_sigfile_fsig')->references('id_file_signature')->on('files_signatures')->onDelete('cascade');
        });

        // Files
        Schema::table('files_signatures', function (Blueprint $table) {
            $table->foreign('id_user', 'fk_fsig_user')->references('id_user')->on('users')->onDelete('cascade');
        });

        Schema::table('files_document', function (Blueprint $table) {
            $table->foreign('owner_id', 'fk_fdoc_owner')->references('id_user')->on('users')->onDelete('cascade');
        });

        Schema::table('files_disk', function (Blueprint $table) {
            // no FKs defined in migrations
        });

        Schema::table('files_disk_entity', function (Blueprint $table) {
            $table->foreign('id_file_disk', 'fk_fdiskent_disk')->references('id_file_disk')->on('files_disk')->onDelete('cascade');
            $table->foreign('owner_id', 'fk_fdiskent_owner')->references('id_user')->on('users')->onDelete('cascade');
        });

        Schema::table('files_disk_token', function (Blueprint $table) {
            $table->foreign('id_file_disk_entity', 'fk_fdisktok_entity')->references('id_file_disk_entity')->on('files_disk_entity')->onDelete('cascade');
            $table->foreign('shared_user_id', 'fk_fdisktok_user')->references('id_user')->on('users')->onDelete('set null');
        });

        // Documents signed
        Schema::table('documents_signed', function (Blueprint $table) {
            $table->foreign('id_document', 'fk_dsigned_doc')->references('id_document')->on('documents')->onDelete('cascade');
            $table->foreign('id_document_signature', 'fk_dsigned_dsig')->references('id_document_signature')->on('documents_signatures')->onDelete('cascade');
            $table->foreign('id_certificate', 'fk_dsigned_cert')->references('id_certificate')->on('certificates')->onDelete('set null');
        });

        Schema::table('documents_signed_status', function (Blueprint $table) {
            $table->foreign('id_document_signed', 'fk_dsignedstatus_signed')->references('id_document_signed')->on('documents_signed')->onDelete('cascade');
        });

        Schema::table('documents_signed_integrity', function (Blueprint $table) {
            $table->foreign('id_document_signed', 'fk_dsignedint_signed')->references('id_document_signed')->on('documents_signed')->onDelete('cascade');
        });

        Schema::table('documents_signed_qr', function (Blueprint $table) {
            $table->foreign('id_document_signed', 'fk_dsignedqr_signed')->references('id_document_signed')->on('documents_signed')->onDelete('cascade');
        });

        Schema::table('documents_signed_check', function (Blueprint $table) {
            $table->foreign('id_document_signed', 'fk_dsignedcheck_signed')->references('id_document_signed')->on('documents_signed')->onDelete('cascade');
        });

        // Certificates
        Schema::table('certificates', function (Blueprint $table) {
            $table->foreign('id_user', 'fk_cert_user')->references('id_user')->on('users')->onDelete('cascade');
        });

        Schema::table('certificates_identity', function (Blueprint $table) {
            $table->foreign('id_certificate', 'fk_certid_cert')->references('id_certificate')->on('certificates')->onDelete('cascade');
        });

        // Jobs docs
        Schema::table('app_jobs_process_docs', function (Blueprint $table) {
            $table->foreign('id_user', 'fk_jobdocs_user')->references('id_user')->on('users')->onDelete('cascade');
        });

        // User action token
        Schema::table('user_action_token', function (Blueprint $table) {
            $table->foreign('id_user', 'fk_uat_user')->references('id_user')->on('users')->onDelete('cascade');
        });

        // Token upload (session_id is string, no FK)
    }

    public function down(): void
    {
        //
    }
};
