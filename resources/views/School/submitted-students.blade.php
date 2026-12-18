@extends('layouts-side-bar.master')
@section('content')
    <style>
        :root {
            --forest: #0d4b1f;
            --green: #287C44;
            --mint: #e8f5e9;
            --slate: #64748b;
        }

        .subs-hero {
            background: linear-gradient(135deg, #0d4b1f 0%, #287C44 100%);
            color: #fff;
            border-radius: 16px;
            padding: 24px 28px;
            margin-bottom: 22px;
        }

        .subs-hero h4 {
            margin: 0;
            font-weight: 700;
        }

        .subs-hero p {
            margin: 4px 0 0;
            opacity: .9;
            font-size: 13px;
        }

        .subs-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, .08);
        }

        .subs-filter-bar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 18px;
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .subs-filter-bar .form-group {
            margin-bottom: 0;
        }

        .subs-filter-bar label {
            font-size: 12px;
            color: var(--slate);
            margin-bottom: 4px;
            display: block;
        }

        .subs-action-bar {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        table.subs-table thead th {
            background: var(--forest);
            color: #fff;
            padding: 12px 14px;
            font-size: 13px;
            white-space: nowrap;
        }

        table.subs-table tbody td {
            padding: 10px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
        }

        .badge-pending {
            background: #ffc107;
            color: #000;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-approved {
            background: #22c55e;
            color: #fff;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-returned {
            background: #ef4444;
            color: #fff;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-review {
            background: #fff7ed;
            color: #9a3412;
            border: 1px solid #fdba74;
            padding: 4px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-confirmed {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            padding: 4px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .review-notice {
            background: #eff6ff;
            color: #1e3a8a;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 16px;
        }
    </style>

    <div class="side-app">
        <div class="subs-hero">
            <h4><i class="fas fa-file-alt mr-2"></i>{{ $schoolReviewMode ? 'Review & Confirm Students' : 'Submitted Students' }}</h4>
            <p>
                @if($schoolReviewMode)
                    Review each submitted student's details. Edit any incorrect information, then confirm it is accurate.
                @else
                    Students already sent to the ITEB admin for approval — view their information or download it as a PDF.
                @endif
            </p>
        </div>

        @if($schoolReviewMode)
            <div class="review-notice">
                <i class="fas fa-circle-info mr-1"></i>
                This is a review-only school portal. Other school pages and marking progress are unavailable during this period.
            </div>
        @endif

        <div class="row">
            <div class="col-12">
                <div class="card subs-card">
                    <div class="card-body">

                        <div class="subs-filter-bar">
                            <div class="form-group">
                                <label>Admission Year</label>
                                <select id="subs_year" class="form-control">
                                    {{-- No "All Years" option: schools can have thousands of past students, so the
                                         page always loads one year at a time, starting with the first in the list. --}}
                                    @foreach($years as $y)
                                        <option value="{{ $y->year_en }}" @if($loop->first) selected @endif>{{ $y->year_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Category</label>
                                <select id="subs_category" class="form-control">
                                    <option value="">All Categories</option>
                                    <option value="ID">Idaad</option>
                                    <option value="TH">Thanawi</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select id="subs_status" class="form-control">
                                    <option value="">All Statuses</option>
                                    <option value="Pending Admin Approval">Pending Approval</option>
                                    <option value="Approved">Approved</option>
                                    <option value="Returned">Returned</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <button id="subs_filter_btn" class="btn btn-sm"
                                    style="background:var(--forest); color:#fff;">
                                    <i class="fas fa-filter mr-1"></i>Apply Filters
                                </button>
                            </div>
                            @unless($schoolReviewMode)
                                <div class="form-group">
                                    <button id="subs_list_pdf_btn" type="button" class="btn btn-sm text-white"
                                        style="background:var(--green);"
                                        title="Download your school's student list for the selected year and category (any year, including past years)">
                                        <i class="fas fa-file-pdf mr-1"></i>Download Student List PDF
                                    </button>
                                </div>
                            @endunless
                        </div>

                        <div class="subs-action-bar">
                            <div class="d-flex align-items-center" style="gap:12px;">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="subs_check_all">
                                    <label class="custom-control-label font-weight-600" for="subs_check_all">Select
                                        All</label>
                                </div>
                                <span id="subs_selected_count" class="text-muted" style="font-size:13px;">0 selected</span>
                            </div>
                            <div class="d-flex flex-wrap" style="gap:8px;">
                                @if($schoolReviewMode)
                                    <button id="subs_confirm_selected_btn" type="button" class="btn btn-sm btn-success" disabled>
                                        <i class="fas fa-check-double mr-1"></i>Confirm Selected
                                    </button>
                                    <button id="subs_confirm_all_btn" type="button" class="btn btn-sm btn-outline-success" disabled>
                                        <i class="fas fa-check-circle mr-1"></i>Confirm All Shown
                                    </button>
                                @endif
                                <button id="subs_bulk_pdf_btn" class="btn btn-sm text-white"
                                    style="background:var(--green); display:none;">
                                    <i class="fas fa-file-pdf mr-1"></i>Download Selected as PDF
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover subs-table" id="subsTable">
                                <thead>
                                    <tr>
                                        <th style="width:36px;"></th>
                                        <th>#</th>
                                        <th>Photo</th>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Class</th>
                                        <th>Year</th>
                                        <th>Status</th>
                                        <th>Submitted On</th>
                                        @if($schoolReviewMode)
                                            <th>School Review</th>
                                        @endif
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="subsTableBody">
                                    <tr>
                                        <td colspan="{{ $schoolReviewMode ? 12 : 11 }}" class="text-center text-muted py-4"><i
                                                class="fas fa-spinner fa-spin mr-2"></i>Loading…</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div id="subs_empty" class="text-center py-5 text-muted" style="display:none;">
                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>No submitted students found.
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($schoolReviewMode)
        <div class="modal fade" id="reviewEditModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form id="reviewEditForm">
                        <div class="modal-header" style="background:var(--forest); color:#fff;">
                            <h5 class="modal-title"><i class="fas fa-pen-to-square mr-2"></i>Edit Submitted Student</h5>
                            <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="review_edit_id">
                            <input type="hidden" id="review_edit_student_id">
                            <input type="hidden" id="review_edit_category">
                            <input type="hidden" id="review_edit_year">
                            <div class="alert alert-info py-2">
                                Registration number, category, and admission year are fixed to protect the student's identity.
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label>Registration Number</label>
                                    <input id="review_edit_student_id_display" class="form-control" readonly>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Category</label>
                                    <input id="review_edit_category_display" class="form-control" readonly>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Admission Year</label>
                                    <input id="review_edit_year_display" class="form-control" readonly>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Student Name</label>
                                    <input id="review_edit_name" class="form-control" required maxlength="100">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Student Name (Arabic)</label>
                                    <input id="review_edit_name_ar" class="form-control" maxlength="45">
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Date of Birth</label>
                                    <input id="review_edit_dob" type="date" class="form-control">
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Gender</label>
                                    <select id="review_edit_gender" class="form-control" required>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Nationality</label>
                                    <input id="review_edit_nationality" class="form-control" maxlength="45">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Birth Place</label>
                                    <input id="review_edit_birth_place" class="form-control" maxlength="100">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Birth Place (Arabic)</label>
                                    <input id="review_edit_birth_place_ar" class="form-control" maxlength="100">
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Class</label>
                                    <input id="review_edit_class" class="form-control" maxlength="45">
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Section</label>
                                    <input id="review_edit_section" class="form-control" maxlength="45">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>District</label>
                                    <input id="review_edit_district" class="form-control" maxlength="45">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>District (Arabic)</label>
                                    <input id="review_edit_district_ar" class="form-control" maxlength="45">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white" style="background:var(--green);">
                                <i class="fas fa-save mr-1"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- View Student Modal --}}
    <div class="modal fade" id="subsViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background:var(--forest); color:#fff;">
                    <h5 class="modal-title"><i class="fas fa-user mr-2"></i>Student Details</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <img id="subs_modal_photo" src="/assets/images/default-user.jpg"
                            style="width:100px;height:120px;object-fit:cover;border-radius:10px;border:3px solid var(--green);">
                        <h5 class="mt-2 mb-0" id="subs_modal_name"></h5>
                        <p class="text-muted" id="subs_modal_name_ar"></p>
                        <code id="subs_modal_student_id"></code>
                    </div>
                    <div class="row" id="subs_modal_details"></div>
                </div>
                <div class="modal-footer">
                    <a href="#" id="subs_modal_pdf_link" class="btn text-white" style="background:var(--green);">
                        <i class="fas fa-file-pdf mr-1"></i>Download PDF
                    </a>
                    <button class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
     </div>
        </div>
    </div>

    <script>
        $(function () {
            let subsRegistrations = [];
            const schoolReviewMode = @json($schoolReviewMode);
            const confirmUrlTemplate = @json(route('school.submitted.students.confirm', ['id' => '__ID__']));

            function statusBadge(status) {
                if (status === 'Approved') return '<span class="badge-approved">Approved</span>';
                if (status === 'Returned') return '<span class="badge-returned">Returned</span>';
                return '<span class="badge-pending">Pending Approval</span>';
            }

            function loadSubmittedStudents() {
                subsRegistrations = [];
                $('#subs_check_all').prop({ checked: false, indeterminate: false });
                $('#subsTableBody').html(`<tr><td colspan="${schoolReviewMode ? 12 : 11}" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-2"></i>Loading…</td></tr>`);
                updateSubsSelection();
                $('#subs_empty').hide();

                $.get('{{ route("school.submitted.students.data") }}', {
                    year: $('#subs_year').val(),
                    category: $('#subs_category').val(),
                    status: $('#subs_status').val(),
                }, function (res) {
                    subsRegistrations = res.registrations || [];

                    if (!subsRegistrations.length) {
                        $('#subsTableBody').empty();
                        $('#subs_empty').show();
                        updateSubsSelection();
                        return;
                    }

                    let html = '';
                    subsRegistrations.forEach(function (r, i) {
                        const checkbox = r.legacy ? '' : `<input type="checkbox" class="subs-checkbox" value="${r.id}">`;
                        const pdfBtn = r.legacy ? '' : `<a class="btn btn-sm text-white subs-pdf-btn" style="background:var(--green);" href="/school/submitted-students/${r.id}/pdf" title="Download PDF"><i class="fas fa-file-pdf"></i></a>`;
                        const reviewBadge = r.school_confirmed_at
                            ? '<span class="badge-confirmed"><i class="fas fa-check mr-1"></i>Confirmed</span>'
                            : '<span class="badge-review">Needs review</span>';
                        const reviewActions = !schoolReviewMode
                            ? ''
                            : r.legacy
                                ? '<td>Historical record</td>'
                                : `<td style="white-space:nowrap;">
                                    <span class="d-block mb-1">${reviewBadge}</span>
                                    <button class="btn btn-sm btn-outline-primary subs-edit-btn" data-index="${i}" title="Edit student information"><i class="fas fa-pen"></i> Edit</button>
                                    <button class="btn btn-sm btn-success subs-confirm-btn" data-id="${r.id}" ${r.school_confirmed_at ? 'disabled' : ''} title="Confirm the information is accurate"><i class="fas fa-check"></i> Confirm accurate</button>
                                </td>`;
                        html += `<tr>
                        <td>${checkbox}</td>
                        <td>${i + 1}</td>
                        <td><img src="/assets/student_photos/${r.student_id}.jpg" onerror="this.src='/assets/images/default-user.jpg';" style="width:38px;height:48px;object-fit:cover;border-radius:6px;border:2px solid #e9ecef;"></td>
                        <td><code>${r.student_id}</code></td>
                        <td>${r.student_name}</td>
                        <td>${r.category === 'ID' ? 'Idaad' : 'Thanawi'}</td>
                        <td>${r.class || '—'}</td>
                        <td>${r.admission_year}</td>
                        <td>${statusBadge(r.status)}</td>
                        <td>${r.submitted_at ? r.submitted_at.replace('T', ' ').substring(0, 16) : '—'}</td>
                        ${reviewActions}
                        <td style="white-space:nowrap;">
                            <button class="btn btn-sm btn-info subs-view-btn" data-index="${i}" title="View Details"><i class="fas fa-eye"></i></button>
                            ${pdfBtn}
                        </td>
                    </tr>`;
                    });
                    $('#subsTableBody').html(html);
                    updateSubsSelection();
                }).fail(function () {
                    subsRegistrations = [];
                    $('#subsTableBody').html(`<tr><td colspan="${schoolReviewMode ? 12 : 11}" class="text-center text-danger py-4"><i class="fas fa-exclamation-circle mr-1"></i>Error loading submitted students.</td></tr>`);
                    $('#subs_check_all').prop({ checked: false, indeterminate: false });
                    updateSubsSelection();
                });
            }

            function openEditStudent(registration) {
                $('#review_edit_id').val(registration.id);
                $('#review_edit_student_id').val(registration.student_id);
                $('#review_edit_student_id_display').val(registration.student_id);
                $('#review_edit_category').val(registration.category);
                $('#review_edit_category_display').val(registration.category === 'ID' ? 'Idaad' : 'Thanawi');
                $('#review_edit_year').val(registration.admission_year);
                $('#review_edit_year_display').val(registration.admission_year);
                $('#review_edit_name').val(registration.student_name || '');
                $('#review_edit_name_ar').val(registration.student_name_ar || '');
                $('#review_edit_dob').val(registration.date_of_birth || '');
                $('#review_edit_gender').val(registration.student_sex || 'Male');
                $('#review_edit_nationality').val(registration.student_nationality || '');
                $('#review_edit_birth_place').val(registration.birth_place || '');
                $('#review_edit_birth_place_ar').val(registration.birth_place_ar || '');
                $('#review_edit_class').val(registration.class || '');
                $('#review_edit_section').val(registration.section || '');
                $('#review_edit_district').val(registration.district || '');
                $('#review_edit_district_ar').val(registration.district_ar || '');
                $('#reviewEditModal').modal('show');
            }

            function updateSubsSelection() {
                const n = $('.subs-checkbox:checked').length;
                $('#subs_selected_count').text(n + ' selected');
                $('#subs_bulk_pdf_btn').toggle(n > 0);
                if (schoolReviewMode) {
                    const selectedIds = $('.subs-checkbox:checked').map(function () { return String($(this).val()); }).get();
                    const unconfirmedIds = new Set(subsRegistrations
                        .filter(function (registration) { return !registration.legacy && !registration.school_confirmed_at; })
                        .map(function (registration) { return String(registration.id); }));
                    const allUnconfirmedCount = unconfirmedIds.size;
                    const selectedUnconfirmedCount = selectedIds.filter(function (id) { return unconfirmedIds.has(id); }).length;
                    $('#subs_confirm_selected_btn').prop('disabled', selectedUnconfirmedCount === 0);
                    $('#subs_confirm_all_btn').prop('disabled', allUnconfirmedCount === 0);
                }
            }

            $('#subs_filter_btn').on('click', loadSubmittedStudents);

            // Full student list PDF (same format as the admin export) for any year,
            // including past years that were never submitted through this portal.
            if (!schoolReviewMode) {
                $('#subs_list_pdf_btn').on('click', function () {
                    const params = new URLSearchParams();
                    const year = $('#subs_year').val();
                    const category = $('#subs_category').val();
                    if (year) params.set('year', year);
                    if (category) params.set('type', category === 'ID' ? 'idaad' : 'thanawi');
                    const qs = params.toString();
                    window.location.href = '{{ route("school.students.export.pdf") }}' + (qs ? '?' + qs : '');
                });
            }

            $('#subs_check_all').on('change', function () {
                $('.subs-checkbox').prop('checked', $(this).is(':checked'));
                updateSubsSelection();
            });

            $(document).on('change', '.subs-checkbox', function () {
                const total = $('.subs-checkbox').length;
                const checked = $('.subs-checkbox:checked').length;
                $('#subs_check_all').prop('checked', total === checked && total > 0);
                $('#subs_check_all').prop('indeterminate', checked > 0 && checked < total);
                updateSubsSelection();
            });

            $(document).on('click', '.subs-view-btn', function () {
                const r = subsRegistrations[$(this).data('index')];
                if (!r) return;

                $('#subs_modal_name').text(r.student_name);
                $('#subs_modal_name_ar').text(r.student_name_ar || '');
                $('#subs_modal_student_id').text(r.student_id);
                $('#subs_modal_photo').attr('src', '/assets/student_photos/' + r.student_id + '.jpg')
                    .off('error').on('error', function () { this.src = '/assets/images/default-user.jpg'; });
                $('#subs_modal_pdf_link').attr('href', '/school/submitted-students/' + r.id + '/pdf').toggle(!r.legacy);

                const fields = [
                    ['Category', r.category === 'ID' ? 'Idaad' : 'Thanawi'],
                    ['Gender', r.student_sex], ['Admission Year', r.admission_year],
                    ['Date of Birth', r.date_of_birth], ['Nationality', r.student_nationality || '—'],
                    ['Birth Place', r.birth_place || '—'], ['Class', r.class || '—'],
                    ['Section', r.section || '—'], ['District', r.district || '—'],
                    ['Status', r.status],
                    ['Submitted On', r.submitted_at ? r.submitted_at.replace('T', ' ').substring(0, 16) : '—'],
                ];

                let html = '';
                fields.forEach(([lbl, val]) => {
                    html += `<div class="col-md-4 mb-2"><small class="text-muted">${lbl}</small><div><strong>${val || '—'}</strong></div></div>`;
                });
                $('#subs_modal_details').html(html);
                $('#subsViewModal').modal('show');
            });

            $(document).on('click', '.subs-edit-btn', function () {
                const registration = subsRegistrations[$(this).data('index')];
                if (registration) openEditStudent(registration);
            });

            $(document).on('click', '.subs-confirm-btn', function () {
                const id = $(this).data('id');
                const url = confirmUrlTemplate.replace('__ID__', encodeURIComponent(id));

                Swal.fire({
                    title: 'Confirm student information?',
                    text: 'Confirm that the submitted information is accurate.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, it is accurate',
                    confirmButtonColor: '#287C44',
                }).then(function (result) {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: url,
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    }).done(function (response) {
                        Swal.fire('Confirmed', response.message, 'success');
                        loadSubmittedStudents();
                    }).fail(function (error) {
                        Swal.fire('Error', error.responseJSON?.message || 'Could not confirm this record.', 'error');
                    });
                });
            });

            function confirmStudents(ids, title, text, confirmButtonText) {
                if (!ids.length) {
                    Swal.fire({ icon: 'info', title: 'No students to confirm', text: 'There are no unconfirmed students in this selection.' });
                    return;
                }

                Swal.fire({
                    title: title,
                    text: text,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: confirmButtonText,
                    confirmButtonColor: '#287C44',
                }).then(function (result) {
                    if (!result.isConfirmed) return;

                    Swal.fire({
                        title: 'Confirming students…',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: function () { Swal.showLoading(); },
                    });

                    $.ajax({
                        url: '{{ route("school.submitted.students.confirm.selected") }}',
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        data: { ids: ids },
                    }).done(function (response) {
                        Swal.fire('Done', response.message, 'success');
                        loadSubmittedStudents();
                    }).fail(function (error) {
                        Swal.fire('Error', error.responseJSON?.message || 'Could not confirm the selected students.', 'error');
                    });
                });
            }

            $('#subs_confirm_selected_btn').on('click', function () {
                const ids = $('.subs-checkbox:checked').map(function () { return String($(this).val()); }).get();
                const unconfirmed = new Set(subsRegistrations
                    .filter(function (registration) { return !registration.legacy && !registration.school_confirmed_at; })
                    .map(function (registration) { return String(registration.id); }));
                const idsToConfirm = ids.filter(function (id) { return unconfirmed.has(id); });
                confirmStudents(
                    idsToConfirm,
                    'Confirm selected students?',
                    'Confirm that the information for the selected students is accurate.',
                    'Yes, confirm selected'
                );
            });

            $('#subs_confirm_all_btn').on('click', function () {
                const ids = subsRegistrations
                    .filter(function (registration) { return !registration.legacy && !registration.school_confirmed_at; })
                    .map(function (registration) { return String(registration.id); });
                confirmStudents(
                    ids,
                    'Confirm all shown students?',
                    'This will confirm all unconfirmed submitted students currently shown for the selected filters.',
                    'Yes, confirm all shown'
                );
            });

            if (schoolReviewMode) {
                $('#reviewEditForm').on('submit', function (event) {
                    event.preventDefault();

                    $.ajax({
                        url: '{{ route("school.update.registration") }}',
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        data: {
                            id: $('#review_edit_id').val(),
                            student_id: $('#review_edit_student_id').val(),
                            category: $('#review_edit_category').val(),
                            admission_year: $('#review_edit_year').val(),
                            student_name: $('#review_edit_name').val(),
                            student_name_ar: $('#review_edit_name_ar').val(),
                            date_of_birth: $('#review_edit_dob').val(),
                            student_sex: $('#review_edit_gender').val(),
                            student_nationality: $('#review_edit_nationality').val(),
                            birth_place: $('#review_edit_birth_place').val(),
                            birth_place_ar: $('#review_edit_birth_place_ar').val(),
                            class: $('#review_edit_class').val(),
                            section: $('#review_edit_section').val(),
                            district: $('#review_edit_district').val(),
                            district_ar: $('#review_edit_district_ar').val(),
                        },
                    }).done(function (response) {
                        $('#reviewEditModal').modal('hide');
                        Swal.fire('Saved', response.message, 'success');
                        loadSubmittedStudents();
                    }).fail(function (error) {
                        const message = error.responseJSON?.message || 'Could not update this student.';
                        Swal.fire('Error', message, 'error');
                    });
                });
            }

            $('#subs_bulk_pdf_btn').on('click', function () {
                const ids = $('.subs-checkbox:checked').map(function () { return $(this).val(); }).get();
                if (!ids.length) return;

                const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Preparing…');

                fetch('{{ route("school.submitted.students.pdf") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ ids: JSON.stringify(ids) }),
                })
                    .then(function (res) {
                        if (!res.ok) throw new Error('Failed to generate PDF');
                        return res.blob();
                    })
                    .then(function (blob) {
                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = 'submitted_students.pdf';
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                        window.URL.revokeObjectURL(url);
                    })
                    .catch(function () {
                        Swal.fire('Error', 'Could not generate the PDF. Please try again.', 'error');
                    })
                    .finally(function () {
                        $btn.prop('disabled', false).html('<i class="fas fa-file-pdf mr-1"></i>Download Selected as PDF');
                    });
            });

            loadSubmittedStudents();
        });
    </script>
@endsection