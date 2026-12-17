<section class="panel hr-attendance-panel" aria-labelledby="attendance-title">
    <div class="panel-heading">
        <div>
            <h2 id="attendance-title">Absensi mingguan</h2>
            <p class="muted">{{ $days[0]->translatedFormat('d M Y') }} – {{ $days[6]->translatedFormat('d M Y') }}</p>
        </div>

        <form class="hr-attendance-week" action="{{ route('hr.dashboard') }}" method="GET">
            <label for="attendance-week" class="sr-only">Tanggal acuan minggu</label>
            <input id="attendance-week" name="week" type="date" value="{{ $week->toDateString() }}" required>
            <button class="button button-secondary" type="submit">Lihat minggu</button>
        </form>
    </div>

    <div class="hr-attendance-navigation">
        <a class="button button-quiet button-small" href="{{ route('hr.dashboard', ['week' => $week->subWeek()->toDateString()]) }}">
            ← Minggu sebelumnya
        </a>
        <a class="button button-quiet button-small" href="{{ route('hr.dashboard', ['week' => $week->addWeek()->toDateString()]) }}">
            Minggu berikutnya →
        </a>
    </div>

    @if ($employees->isEmpty())
        <div class="empty-state">
            <strong>Belum ada karyawan untuk diabsen</strong>
            <a class="text-link" href="{{ route('hr.employees.index') }}">Tambah karyawan</a>
        </div>
    @else
        <div class="table-wrap" tabindex="0" aria-label="Tabel absensi karyawan">
            <table class="hr-attendance-table">
                <thead>
                    <tr>
                        <th scope="col">Karyawan</th>
                        @foreach ($days as $date)
                            <th scope="col">
                                {{ $date->translatedFormat('l') }}
                                <time datetime="{{ $date->toDateString() }}">{{ $date->format('d/m') }}</time>
                            </th>
                        @endforeach
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($employees as $employee)
                        @php($formId = 'attendance-'.$employee->id)
                        <tr>
                            <th scope="row">{{ $employee->name }}</th>
                            @foreach ($days as $offset => $date)
                                <td>
                                    @php($record = $attendance->get($employee->id)?->get($date->toDateString()))
                                    @if ($record?->payroll_reference)
                                        <small>{{ (int) $record->work_units === 2 ? 'Penuh' : 'Setengah' }} · Dibayar</small>
                                    @elseif ($date->toDateString() <= now('Asia/Jakarta')->toDateString())
                                        <select name="attendance[{{ $offset }}]" form="{{ $formId }}"
                                            aria-label="{{ $employee->name }} · {{ $date->translatedFormat('l, d F Y') }}">
                                            <option value="0" @selected(! $record)>—</option>
                                            <option value="2" @selected((int) ($record?->work_units ?? 0) === 2)>Penuh</option>
                                            <option value="1" @selected((int) ($record?->work_units ?? 0) === 1)>Setengah</option>
                                        </select>
                                    @else
                                        <span>—</span>
                                    @endif
                                </td>
                            @endforeach

                            <td>
                                <form
                                    id="{{ $formId }}"
                                    method="POST"
                                    action="{{ route('hr.attendance.store', $employee) }}"
                                    data-confirm-attendance="{{ $employee->name }}"
                                >
                                    @csrf
                                    <input type="hidden" name="week" value="{{ $week->toDateString() }}">
                                    <input type="hidden" name="page" value="{{ $employees->currentPage() }}">
                                    <button class="button button-primary button-small" type="submit">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($employees->hasPages())
            <div class="pagination-wrap">
                {{ $employees->links() }}
            </div>
        @endif
    @endif
</section>

