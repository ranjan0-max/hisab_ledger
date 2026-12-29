{{--
    Date wise entries: From/To bar on the page. "Show Entries" opens a modal with the entries of that day or range.
    Params: dwId, dwUrl, dwTitle, dwName (name column), dwType (type column),
            dwAmounts (amount columns: [['label' => 'Amount', 'class' => null]]; null = use the row's type colour)
--}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <form class="row g-2 align-items-end" data-dw-form="{{ $dwId }}">
            <div class="col-12 col-md-auto">
                <div class="small fw-semibold"><i class="bi bi-calendar-range me-1 text-primary"></i>Date Wise Entries</div>
                <div class="small text-muted">Pick one date for a single day, or both dates for a range.</div>
            </div>
            <div class="col-6 col-md-auto ms-md-auto">
                <label class="form-label small mb-1">From</label>
                <input type="date" class="form-control form-control-sm" name="from" value="{{ date('Y-m-d') }}">
            </div>
            <div class="col-6 col-md-auto">
                <label class="form-label small mb-1">To</label>
                <input type="date" class="form-control form-control-sm" name="to" value="{{ date('Y-m-d') }}">
            </div>
            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-list-check me-1"></i> Show Entries</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade dw-modal" id="{{ $dwId }}Modal" tabindex="-1" aria-hidden="true"
     data-dw-id="{{ $dwId }}" data-dw-url="{{ $dwUrl }}" data-dw-amounts='@json($dwAmounts)'>
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">{{ $dwTitle }}</h5>
                    <div class="small text-muted dw-label"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form class="row g-2 align-items-end mb-2" data-dw-form="{{ $dwId }}">
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-1">From</label>
                        <input type="date" class="form-control form-control-sm" name="from">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-1">To</label>
                        <input type="date" class="form-control form-control-sm" name="to">
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-search me-1"></i> Show</button>
                    </div>
                </form>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-dw-quick="today">Today</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-dw-quick="yesterday">Yesterday</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-dw-quick="week">This Week</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-dw-quick="month">This Month</button>
                </div>

                <div class="alert alert-danger py-2 small d-none dw-error"></div>
                <div class="d-flex flex-wrap gap-2 mb-3 dw-totals"></div>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>{{ $dwName }}</th>
                                <th class="d-none dw-shop">Shop</th>
                                <th>{{ $dwType }}</th>
                                @foreach ($dwAmounts as $col)
                                    <th class="text-end">{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="dw-rows"></tbody>
                    </table>
                </div>

                <div class="text-center text-muted py-5 d-none dw-empty">No entries found for the selected date range.</div>
                <div class="text-center py-4 d-none dw-loading">
                    <span class="spinner-border spinner-border-sm text-primary me-2"></span> Loading...
                </div>
                <div class="text-center mt-3">
                    <button type="button" class="btn btn-sm btn-outline-primary d-none dw-more">Load more</button>
                </div>
            </div>
        </div>
    </div>
</div>

@once
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Date as yyyy-mm-dd in local time
    function ymd(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    // Table cell with plain text (textContent keeps names safe from HTML)
    function cell(text, className) {
        const td = document.createElement('td');
        td.className = className || '';
        td.textContent = text;
        return td;
    }

    document.querySelectorAll('.dw-modal').forEach(function (modal) {
        const forms = document.querySelectorAll('[data-dw-form="' + modal.dataset.dwId + '"]');
        const amountCols = JSON.parse(modal.dataset.dwAmounts);
        const tbody = modal.querySelector('.dw-rows');
        let from = '', to = '', nextPage = null;

        function load(page) {
            modal.querySelector('.dw-error').classList.add('d-none');
            modal.querySelector('.dw-more').classList.add('d-none');
            modal.querySelector('.dw-loading').classList.remove('d-none');
            if (page === 1) {
                tbody.innerHTML = '';
                modal.querySelector('.dw-totals').innerHTML = '';
                modal.querySelector('.dw-empty').classList.add('d-none');
            }

            const url = modal.dataset.dwUrl + '?' + new URLSearchParams({ from: from, to: to, page: page });

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (res) {
                    return res.json().then(function (data) {
                        if (!res.ok) {
                            throw new Error(data.errors ? Object.values(data.errors)[0][0] : 'Could not load entries. Please try again.');
                        }
                        return data;
                    });
                })
                .then(function (data) {
                    if (page === 1) {
                        modal.querySelector('.dw-label').textContent = data.label;
                        forms.forEach(function (f) { f.from.value = data.from; f.to.value = data.to; });

                        const totals = modal.querySelector('.dw-totals');
                        const count = document.createElement('span');
                        count.className = 'badge rounded-pill text-bg-light border px-3 py-2';
                        count.textContent = data.count + ' entries';
                        totals.appendChild(count);
                        data.totals.forEach(function (t) {
                            const pill = document.createElement('span');
                            pill.className = 'badge rounded-pill px-3 py-2 bg-' + t.class + '-subtle text-' + t.class + '-emphasis';
                            pill.textContent = t.label + ': ' + t.value;
                            totals.appendChild(pill);
                        });

                        modal.querySelector('.dw-empty').classList.toggle('d-none', data.rows.length > 0);
                        modal.querySelector('.dw-shop').classList.toggle('d-none', !data.show_shop);
                    }

                    data.rows.forEach(function (row) {
                        const tr = document.createElement('tr');
                        tr.appendChild(cell(row.date, 'text-nowrap small'));

                        const nameTd = cell('', 'fw-semibold');
                        if (row.url) {
                            const link = document.createElement('a');
                            link.href = row.url;
                            link.className = 'text-decoration-none';
                            link.textContent = row.name;
                            nameTd.appendChild(link);
                        } else {
                            nameTd.textContent = row.name;
                        }
                        tr.appendChild(nameTd);

                        if (data.show_shop) {
                            tr.appendChild(cell(row.shop || '-', 'small text-muted'));
                        }

                        const typeTd = cell('');
                        const badge = document.createElement('span');
                        badge.className = 'badge bg-' + row.type_class + '-subtle text-' + row.type_class + '-emphasis';
                        badge.textContent = row.type;
                        typeTd.appendChild(badge);
                        tr.appendChild(typeTd);

                        row.amounts.forEach(function (amount, i) {
                            const colour = amountCols[i].class || row.type_class;
                            tr.appendChild(cell(amount, 'text-end text-nowrap fw-semibold text-' + colour + '-emphasis'));
                        });

                        tbody.appendChild(tr);
                    });

                    nextPage = data.next_page;
                    modal.querySelector('.dw-more').classList.toggle('d-none', !nextPage);
                })
                .catch(function (e) {
                    const box = modal.querySelector('.dw-error');
                    box.textContent = e.message;
                    box.classList.remove('d-none');
                })
                .finally(function () {
                    modal.querySelector('.dw-loading').classList.add('d-none');
                });
        }

        function show(newFrom, newTo) {
            from = newFrom;
            to = newTo;
            bootstrap.Modal.getOrCreateInstance(modal).show();
            load(1);
        }

        forms.forEach(function (f) {
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                show(f.from.value, f.to.value);
            });
        });

        modal.querySelectorAll('[data-dw-quick]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const today = new Date();
                const start = new Date();
                if (btn.dataset.dwQuick === 'yesterday') {
                    start.setDate(today.getDate() - 1);
                    return show(ymd(start), ymd(start));
                }
                if (btn.dataset.dwQuick === 'week') start.setDate(today.getDate() - ((today.getDay() + 6) % 7)); // Monday
                if (btn.dataset.dwQuick === 'month') start.setDate(1);
                show(ymd(start), ymd(today));
            });
        });

        modal.querySelector('.dw-more').addEventListener('click', function () {
            load(nextPage);
        });
    });
});
</script>
@endonce
