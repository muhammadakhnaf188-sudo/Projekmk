@extends('layout')

@section('title', $label . ' - PassGo')
@section('page-title', $label)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <div class="section-kicker">Manajemen PassGo</div>
        <h2 class="h5 mb-0">{{ $label }}</h2>
    </div>
    <div class="d-flex gap-2">
        @if ($module === 'wisata')
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.module', 'paket-tiket') }}"><i class="bi bi-ticket-perforated me-1"></i>Kelola semua tiket</a>
        @elseif ($module === 'paket-anggaran')
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.module', 'lokasi-paket') }}"><i class="bi bi-map me-1"></i>Kelola rute wisata</a>
        @endif
        @if ($module === 'pesanan')
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.export.orders') }}"><i class="bi bi-download me-1"></i>Export CSV</a>
        @endif
        <button class="btn btn-primary btn-sm js-open-record-modal" type="button" data-mode="create">
            <i class="bi bi-plus-lg me-1"></i>Tambah {{ $label }}
        </button>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
@if ($helpText)
    <div class="alert alert-info d-flex align-items-start gap-2">
        <i class="bi bi-info-circle mt-1"></i>
        <span>{{ $helpText }}</span>
    </div>
@endif

<section class="panel">
    <form class="mb-3" method="GET">
        <div class="input-group">
            <span class="input-group-text" style="background:#ffffff;border-color:var(--border);color:var(--muted)"><i class="bi bi-search"></i></span>
            <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari data {{ strtolower($label) }}...">
            @if (request()->filled('q'))
                <a class="btn btn-outline-secondary" href="{{ route('admin.module', $module) }}">Reset</a>
            @endif
            <button class="btn btn-primary" type="submit">Cari</button>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-secondary small">{{ count($rows) }} data ditemukan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    @foreach ($displayFields as $fieldLabel)
                        <th>{{ $fieldLabel }}</th>
                    @endforeach
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($displayFields as $key => $fieldLabel)
                        <td>
                            @if ($key === 'gambar')
                                @if (!empty($row['gambar_url']))
                                    <img src="{{ $row['gambar_url'] }}" alt="Foto {{ $row['nama_lokasi'] ?? $row['nama_produk'] ?? 'katalog' }}" class="catalog-photo-thumb">
                                @else
                                    <span class="text-secondary small">Belum diunggah</span>
                                @endif
                            @elseif ($key === 'harga_tiket')
                                {{ (float) ($row[$key] ?? 0) > 0 ? 'Rp ' . number_format((float) $row[$key], 0, ',', '.') : 'Belum ada tiket' }}
                            @elseif ($key === 'harga')
                                Rp {{ number_format((float) ($row[$key] ?? 0), 0, ',', '.') }}
                            @elseif ($key === 'rute')
                                {{ $row[$key] !== '' ? $row[$key] : 'Rute belum disusun' }}
                            @else
                                {{ $row[$key] ?? '-' }}
                            @endif
                        </td>
                    @endforeach
                    <td>
                        <div class="d-flex gap-1">
                            @if ($module === 'wisata')
                                <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('admin.module', ['module' => 'paket-tiket', 'id_lokasi' => $row['id']]) }}" title="Kelola semua tiket untuk {{ $row['nama_lokasi'] }}">Atur tiket</a>
                            @elseif ($module === 'paket-anggaran')
                                <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('admin.module', ['module' => 'lokasi-paket', 'id_paket' => $row['id']]) }}" title="Atur destinasi {{ $row['nama_paket'] }}">Atur destinasi</a>
                            @endif
                            <button class="btn btn-sm btn-outline-secondary js-open-record-modal" type="button" data-mode="edit" data-record="{{ json_encode($row) }}" aria-label="Edit data">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            @if ($module === 'pesanan' && ($row['status_pesanan'] ?? '') === 'Menunggu Verifikasi')
                                <form method="POST" action="{{ route('admin.orders.confirm-payment', $row['id']) }}" onsubmit="return confirm('Pastikan dana QRIS benar-benar masuk sebelum menyetujui pembayaran ini.')">
                                    @csrf
                                    <button class="btn btn-sm btn-primary text-nowrap" type="submit"><i class="bi bi-check2-circle me-1"></i>Konfirmasi</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.module.destroy', [$module, $row['id']]) }}" onsubmit="return confirm('Hapus data ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="Hapus data"><i class="bi bi-trash3"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($displayFields) + 1 }}" class="text-center text-secondary py-4">Tidak ada data yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="modal fade" id="recordModal" tabindex="-1" aria-labelledby="recordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="background:var(--surface);border:1px solid var(--border)">
            <form id="recordForm" method="POST" enctype="multipart/form-data"
                  action="{{ route('admin.module.store', $module) }}"
                  data-store-url="{{ route('admin.module.store', $module) }}"
                  data-update-url="{{ route('admin.module.update', [$module, '__RECORD_ID__']) }}">
                @csrf
                <input id="recordMethod" type="hidden" name="_method" value="" disabled>
                <input id="recordMode" type="hidden" name="_record_mode" value="{{ old('_record_mode') }}">
                <input id="recordId" type="hidden" name="_record_id" value="{{ old('_record_id') }}">
                <div class="modal-header" style="border-color:var(--border)">
                    <div>
                        <div class="section-kicker">Manajemen PassGo</div>
                        <h2 class="modal-title fs-5" id="recordModalTitle">Tambah {{ $label }}</h2>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        @foreach ($fields as $key => $fieldLabel)
                            @if ($key === 'gambar')
                                @continue
                            @endif
                            @php
                                $fieldOptions = $selectOptions[$key] ?? null;
                                $fieldDefault = match ($key) {
                                    'peran' => 'pengguna',
                                    'status_pesanan' => 'Menunggu Pembayaran',
                                    'status_lunas' => '0',
                                    default => $defaultValues[$key] ?? '',
                                };
                            @endphp
                            <div class="col-md-{{ in_array($key, ['deskripsi', 'alamat'], true) ? '12' : '6' }}">
                                <label class="form-label" for="recordField-{{ $key }}">{{ $fieldLabel }}</label>
                                @if ($fieldOptions)
                                    <select class="form-select record-field" id="recordField-{{ $key }}" name="{{ $key }}" data-field="{{ $key }}" data-default-value="{{ $fieldDefault }}" @required(!in_array($key, ['id_paket', 'id_petugas_verif', 'id_perjalanan', 'id_titik_pickup'], true))>
                                        <option value="">Pilih {{ strtolower($fieldLabel) }}</option>
                                        @foreach ($fieldOptions as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}" @selected((string) old($key, $fieldDefault) === (string) $optionValue)>{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($key === 'kata_sandi')
                                    <input class="form-control record-field" id="recordField-{{ $key }}" name="{{ $key }}" type="password" autocomplete="new-password" data-field="{{ $key }}" data-required-on-create="true" placeholder="Minimal 8 karakter" value="" required>
                                    <div class="form-text text-secondary">Kata sandi di-hash sebelum disimpan; saat edit, kosongkan jika tidak ingin mengganti.</div>
                                @elseif (in_array($key, ['alamat', 'deskripsi'], true))
                                    <textarea class="form-control record-field" id="recordField-{{ $key }}" name="{{ $key }}" rows="3" data-field="{{ $key }}">{{ old($key) }}</textarea>
                                @else
                                    @php
                                        $inputType = in_array($key, ['tanggal_mulai', 'tanggal_selesai', 'tanggal_kunjungan'], true)
                                            ? 'date'
                                            : (in_array($key, ['tanggal_pesan', 'tanggal_ambil', 'waktu_verifikasi', 'tgl_pengeluaran'], true)
                                                ? 'datetime-local'
                                                : (in_array($key, ['harga', 'harga_tiket', 'anggaran_min', 'anggaran_maks', 'total_anggaran', 'total_bayar', 'nominal', 'nominal_bagian'], true)
                                                    ? 'number'
                                                    : (in_array($key, ['stok', 'stok_tiket', 'kapasitas_orang', 'durasi_hari', 'hari_ke', 'jumlah'], true) ? 'number' : 'text')));
                                        $optional = in_array($key, ['id_paket', 'id_petugas_verif', 'id_perjalanan', 'id_titik_pickup', 'tanggal_ambil', 'tanggal_kunjungan', 'waktu_verifikasi'], true);
                                    @endphp
                                    <input class="form-control record-field" id="recordField-{{ $key }}" name="{{ $key }}" type="{{ $inputType }}" @if ($inputType === 'number') min="0" step="{{ in_array($key, ['harga', 'harga_tiket', 'anggaran_min', 'anggaran_maks', 'total_anggaran', 'total_bayar', 'nominal', 'nominal_bagian'], true) ? '0.01' : '1' }}" @endif data-field="{{ $key }}" data-default-value="{{ old($key, $fieldDefault) }}" value="{{ old($key) }}" @required(!$optional)>
                                @endif
                            </div>
                        @endforeach
                        @if (array_key_exists('gambar', $fields))
                            <div class="col-12">
                                <label class="form-label" for="recordPhoto">Unggah foto katalog (opsional)</label>
                                <input class="form-control" id="recordPhoto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                                <div id="recordPhotoPreview" class="catalog-photo-preview">Belum ada foto.</div>
                                <div class="form-text text-secondary">JPG, PNG, atau WebP, maksimal 2 MB. Saat mengedit, biarkan kosong untuk mempertahankan foto lama.</div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer" style="border-color:var(--border)">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" id="recordSubmit" type="submit">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    #recordModal {
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    #recordModal .modal-dialog {
        height: calc(100% - 1rem);
        max-height: calc(100vh - 1rem);
        margin: .5rem auto;
    }

    #recordModal .modal-content {
        height: 100%;
        max-height: 100%;
        min-height: 0;
        overflow: hidden;
    }

    #recordModal .modal-content > #recordForm {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
        overflow: hidden;
    }

    #recordModal .modal-header,
    #recordModal .modal-footer {
        flex: 0 0 auto;
    }

    #recordModal .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }

    .catalog-photo-thumb {
        width: 76px;
        height: 56px;
        object-fit: cover;
        border-radius: 8px;
    }

    .catalog-photo-preview {
        min-height: 24px;
        margin-top: 8px;
        color: var(--muted);
        font-size: .875rem;
    }

    .catalog-photo-preview img {
        max-width: 180px;
        max-height: 120px;
        object-fit: cover;
        border-radius: 8px;
    }

    @media (max-height: 575.98px) {
        #recordModal .modal-dialog {
            height: calc(100% - .5rem);
            max-height: calc(100vh - .5rem);
            margin: .25rem auto;
        }
    }
</style>

<script>
    (() => {
        const form = document.getElementById('recordForm');
        const modalElement = document.getElementById('recordModal');
        const method = document.getElementById('recordMethod');
        const mode = document.getElementById('recordMode');
        const recordId = document.getElementById('recordId');
        const title = document.getElementById('recordModalTitle');
        const submit = document.getElementById('recordSubmit');
        const photo = document.getElementById('recordPhoto');
        const photoPreview = document.getElementById('recordPhotoPreview');
        const fields = form.querySelectorAll('.record-field');
        const moduleLabel = @json($label);
        const module = @json($module);
        let photoPreviewObjectUrl = '';

        function updatePhotoPreview(src) {
            if (!photoPreview) return;
            if (photoPreviewObjectUrl) {
                URL.revokeObjectURL(photoPreviewObjectUrl);
                photoPreviewObjectUrl = '';
            }
            photoPreview.replaceChildren();
            if (!src) {
                photoPreview.textContent = 'Belum ada foto.';
                return;
            }
            const image = document.createElement('img');
            image.src = src;
            image.alt = 'Pratinjau foto katalog';
            photoPreview.append(image);
            if (src.startsWith('blob:')) photoPreviewObjectUrl = src;
        }

        function showModal() {
            modalElement.classList.add('show');
            modalElement.style.display = 'block';
            modalElement.removeAttribute('aria-hidden');
            document.body.classList.add('modal-open');
            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade show';
            backdrop.dataset.recordModalBackdrop = 'true';
            document.body.appendChild(backdrop);
        }

        function hideModal() {
            modalElement.classList.remove('show');
            modalElement.style.display = 'none';
            modalElement.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            document.querySelector('[data-record-modal-backdrop]')?.remove();
        }

        function prepareForm(formMode, record = {}) {
            const isEdit = formMode === 'edit';
            const values = { ...record };
            if (module === 'wisata' && typeof values.jam === 'string') {
                const hours = values.jam.match(/^(\d{1,2}:\d{2})(?:\s*-\s*(\d{1,2}:\d{2}))?$/);
                if (hours) {
                    values.jam = hours[1];
                    values.jam_tutup = values.jam_tutup || hours[2] || '';
                }
            }
            form.action = isEdit
                ? form.dataset.updateUrl.replace('__RECORD_ID__', encodeURIComponent(record.id))
                : form.dataset.storeUrl;
            method.disabled = !isEdit;
            method.value = isEdit ? 'PUT' : '';
            mode.value = formMode;
            recordId.value = isEdit ? record.id : '';
            title.textContent = `${isEdit ? 'Edit' : 'Tambah'} ${moduleLabel}`;
            submit.textContent = isEdit ? 'Simpan Perubahan' : 'Tambah Data';
            fields.forEach((field) => {
                field.querySelectorAll('option[data-legacy-value]').forEach((option) => option.remove());
                const value = isEdit
                    ? (values[field.dataset.field] ?? '')
                    : (field.dataset.defaultValue ?? '');
                    if (field.dataset.requiredOnCreate) field.required = !isEdit;
                    if (field.dataset.field === 'kata_sandi' && isEdit) field.value = '';
                    const normalizedValue = field.type === 'datetime-local' && value
                        ? String(value).replace(' ', 'T').slice(0, 16)
                        : value;
                if (field.dataset.field === 'status' && module === 'pesanan') {
                    const paymentStatuses = ['Dibayar', 'Lunas'];
                    const settledStatuses = [
                        ...paymentStatuses, 'Diproses', 'Disiapkan UMKM', 'Siap Diambil', 'Selesai',
                    ];
                    const awaitingVerification = values.status === 'Menunggu Verifikasi';
                    const canMarkPaid = isEdit && (awaitingVerification || [
                        'Menunggu Verifikasi', 'Dibayar', 'Lunas', 'Diproses',
                        'Disiapkan UMKM', 'Siap Diambil', 'Selesai',
                    ].includes(String(values.status || '')));
                    field.querySelectorAll('option').forEach((option) => {
                        if (settledStatuses.includes(option.value)) {
                            option.disabled = !canMarkPaid
                                || (awaitingVerification && !paymentStatuses.includes(option.value));
                        }
                    });
                }
                if (field.tagName === 'SELECT' && value !== '' && ![...field.options].some((option) => option.value === String(value))) {
                    const legacyOption = new Option(`Nilai tersimpan (${value})`, value);
                    legacyOption.dataset.legacyValue = 'true';
                    field.add(legacyOption);
                }
                field.value = normalizedValue;
            });
            if (photo) photo.value = '';
            updatePhotoPreview(isEdit ? values.gambar_url || '' : '');
        }

        photo?.addEventListener('change', () => {
            const file = photo.files?.[0];
            if (file) updatePhotoPreview(URL.createObjectURL(file));
        });

        form.addEventListener('submit', (event) => {
            const status = form.querySelector('[data-field="status"]')?.value;
            if (module === 'pesanan' && ['Dibayar', 'Lunas'].includes(status)
                && !window.confirm('Pastikan dana sudah benar-benar masuk sebelum memverifikasi pembayaran. Lanjutkan?')) {
                event.preventDefault();
            }
        });

        document.querySelectorAll('.js-open-record-modal').forEach((button) => {
            button.addEventListener('click', () => {
                let record = {};
                if (button.dataset.mode === 'edit') {
                    record = JSON.parse(button.dataset.record);
                }
                prepareForm(button.dataset.mode, record);
                showModal();
            });
        });

        modalElement.querySelectorAll('[data-bs-dismiss="modal"]').forEach((button) => {
            button.addEventListener('click', hideModal);
        });
        modalElement.addEventListener('click', (event) => {
            if (event.target === modalElement) hideModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modalElement.classList.contains('show')) hideModal();
        });

        @if ($errors->any() && old('_record_mode'))
            const previousMode = @json(old('_record_mode'));
            const previousId = @json(old('_record_id'));
            const wasEdit = previousMode === 'edit';
            form.action = wasEdit
                ? form.dataset.updateUrl.replace('__RECORD_ID__', encodeURIComponent(previousId))
                : form.dataset.storeUrl;
            method.disabled = !wasEdit;
            method.value = wasEdit ? 'PUT' : '';
            title.textContent = `${wasEdit ? 'Edit' : 'Tambah'} ${moduleLabel}`;
            submit.textContent = wasEdit ? 'Simpan Perubahan' : 'Tambah Data';
            showModal();
        @endif
    })();
</script>
@endsection
