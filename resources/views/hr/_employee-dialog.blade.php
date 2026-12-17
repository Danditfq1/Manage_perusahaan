@php
    $value = static function (string $field, mixed $default = ''): string {
        $input = old($field, $default);

        return is_scalar($input) ? (string) $input : '';
    };
    $rates = [
        'daily_salary' => ['Gaji harian (Rp)', $editing?->daily_salary],
        'half_day_salary' => ['Gaji setengah hari (Rp) · opsional', $editing?->half_day_salary],
        'overtime_pay' => ['Lembur per jam (Rp)', $editing?->overtime_pay],
    ];
@endphp

<dialog id="hr-employee-dialog" class="hr-dialog hr-employee-dialog" aria-labelledby="hr-employee-title">
    <div class="hr-dialog-heading">
        <h2 id="hr-employee-title">{{ $editing ? 'Ubah data karyawan' : 'Tambah karyawan' }}</h2>
        <a class="button button-quiet button-small" href="{{ $listUrl }}" data-dismiss-employee-dialog aria-label="Tutup">✕</a>
    </div>

    <form method="POST" action="{{ $editing ? route('hr.employees.update', ['employee' => $editing, 'page' => $page]) : route('hr.employees.store') }}">
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif

        <div class="form-grid">
            <div class="field">
                <label for="employee-name">Nama lengkap</label>
                <input id="employee-name" name="name" maxlength="150" value="{{ $value('name', $editing?->name) }}" required>
                @error('name') <small class="field-error">{{ $message }}</small> @enderror
            </div>
            <div class="field">
                <label for="employee-position">Posisi</label>
                <input id="employee-position" name="position" maxlength="120" value="{{ $value('position', $editing?->position) }}" required>
                @error('position') <small class="field-error">{{ $message }}</small> @enderror
            </div>
            <div class="field field-full">
                <label for="employee-joined-month">Bulan dan tahun bergabung</label>
                <input id="employee-joined-month" name="joined_month" type="month"
                    value="{{ $value('joined_month', $editing?->joined_month?->format('Y-m')) }}" required>
                @error('joined_month') <small class="field-error">{{ $message }}</small> @enderror
            </div>

            @foreach ($rates as $field => [$label, $default])
                <div class="field">
                    <label for="employee-{{ $field }}">{{ $label }}</label>
                    <input id="employee-{{ $field }}" name="{{ $field }}"
                        inputmode="numeric" data-rupiah data-max-amount="9000000000000000"
                        pattern="[0-9]+|[0-9]{1,3}(\.[0-9]{3})+"
                        value="{{ $value($field, $default) }}"
                        @if ($field === 'half_day_salary') aria-describedby="employee-half-day-help" @else required @endif>
                    @if ($field === 'half_day_salary')
                        <small id="employee-half-day-help" class="muted">Kosongkan untuk memakai 50% gaji harian.</small>
                    @endif
                    @error($field) <small class="field-error">{{ $message }}</small> @enderror
                </div>
            @endforeach

            <div class="field field-full">
                <label for="employee-address">Alamat</label>
                <textarea id="employee-address" name="address" rows="3" maxlength="1000" required>{{ $value('address', $editing?->address) }}</textarea>
                @error('address') <small class="field-error">{{ $message }}</small> @enderror
            </div>
        </div>

        <div class="hr-payroll-actions hr-employee-actions">
            <a class="button button-quiet" href="{{ $listUrl }}" data-dismiss-employee-dialog>Batal</a>
            <button class="button button-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan karyawan' }}</button>
        </div>
    </form>
</dialog>

