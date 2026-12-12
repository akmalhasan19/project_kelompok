import { renderAppLayout } from '@/Layouts/AppLayout';
import Modal from '@/Components/Modal';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

function paginationLabel(label) {
    return label
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace('Previous', 'Sebelumnya')
        .replace('Next', 'Berikutnya');
}

function actionBadgeClass(action) {
    if (action.includes('reject') || action.includes('cancel')) {
        return 'bg-red-100 text-[#B91C1C]';
    }

    if (action.includes('approve') || action.includes('check')) {
        return 'bg-emerald-100 text-[#047857]';
    }

    if (action.includes('blackout')) {
        return 'bg-amber-100 text-[#B45309]';
    }

    return 'bg-blue-100 text-[#1D4ED8]';
}

function emptyFilters() {
    return {
        action: '',
        auditable_type: '',
        actor: '',
        from: '',
        to: '',
        q: '',
    };
}

const inputClass =
    'mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none';

function JsonBlock({ label, values }) {
    const isEmpty =
        values === null ||
        values === undefined ||
        Object.keys(values).length === 0;

    return (
        <div className="min-w-0">
            <p className="text-xs font-bold uppercase tracking-wide text-[#475569]">
                {label}
            </p>
            <pre className="mt-1 max-h-72 overflow-auto rounded-lg bg-[#0F172A] p-3 text-xs leading-relaxed text-slate-100">
                {isEmpty ? '—' : JSON.stringify(values, null, 2)}
            </pre>
        </div>
    );
}

export default function AdminAuditLogsIndex({
    logs,
    filters,
    actionOptions = [],
    auditableTypeOptions = [],
}) {
    const [form, setForm] = useState(() => ({
        ...emptyFilters(),
        ...Object.fromEntries(
            Object.entries(filters ?? {}).map(([key, value]) => [
                key,
                value ?? '',
            ]),
        ),
    }));
    const [selectedLog, setSelectedLog] = useState(null);

    const updateField = (field) => (event) => {
        setForm((current) => ({ ...current, [field]: event.target.value }));
    };

    const submit = (event) => {
        event.preventDefault();

        router.get(route('admin.audit-logs.index'), form, {
            only: ['logs', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const reset = () => {
        const cleared = emptyFilters();
        setForm(cleared);
        router.get(route('admin.audit-logs.index'), cleared, {
            only: ['logs', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return (
        <>
            <Head title="Audit Log" />

            <div className="mb-5">
                <h1 className="text-2xl font-bold text-[#0F172A]">Audit Log</h1>
                <p className="mt-1 text-sm text-[#475569]">
                    Telusuri aktivitas sistem dan periksa perubahan nilai lama
                    versus nilai baru.
                </p>
            </div>

            <form
                onSubmit={submit}
                className="mb-4 grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm md:grid-cols-3"
            >
                <div>
                    <label
                        htmlFor="filter-action"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Aksi
                    </label>
                    <select
                        id="filter-action"
                        value={form.action}
                        onChange={updateField('action')}
                        className={inputClass}
                    >
                        <option value="">Semua aksi</option>
                        {actionOptions.map((action) => (
                            <option key={action} value={action}>
                                {action}
                            </option>
                        ))}
                    </select>
                </div>

                <div>
                    <label
                        htmlFor="filter-auditable-type"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Tipe Resource
                    </label>
                    <select
                        id="filter-auditable-type"
                        value={form.auditable_type}
                        onChange={updateField('auditable_type')}
                        className={inputClass}
                    >
                        <option value="">Semua tipe</option>
                        {auditableTypeOptions.map((type) => (
                            <option key={type} value={type}>
                                {type}
                            </option>
                        ))}
                    </select>
                </div>

                <div>
                    <label
                        htmlFor="filter-actor"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Aktor / Sistem
                    </label>
                    <input
                        id="filter-actor"
                        type="search"
                        value={form.actor}
                        onChange={updateField('actor')}
                        placeholder="Nama, email, atau system"
                        className={inputClass}
                    />
                </div>

                <div>
                    <label
                        htmlFor="filter-from"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Dari Tanggal
                    </label>
                    <input
                        id="filter-from"
                        type="date"
                        value={form.from}
                        onChange={updateField('from')}
                        className={inputClass}
                    />
                </div>

                <div>
                    <label
                        htmlFor="filter-to"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Sampai Tanggal
                    </label>
                    <input
                        id="filter-to"
                        type="date"
                        value={form.to}
                        onChange={updateField('to')}
                        className={inputClass}
                    />
                </div>

                <div>
                    <label
                        htmlFor="filter-q"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Kata Kunci ID/IP
                    </label>
                    <input
                        id="filter-q"
                        type="search"
                        value={form.q}
                        onChange={updateField('q')}
                        placeholder="ID resource, IP, atau aksi"
                        className={inputClass}
                    />
                </div>

                <div className="flex items-center gap-2 md:col-span-3">
                    <button
                        type="submit"
                        className="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                    >
                        Cari
                    </button>
                    <button
                        type="button"
                        onClick={reset}
                        className="rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-medium text-[#475569] hover:bg-slate-50"
                    >
                        Reset
                    </button>
                </div>
            </form>

            {logs.data.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                    <p className="text-base font-semibold text-[#0F172A]">
                        Tidak ada audit log yang cocok
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Ubah filter atau kata kunci yang dipakai.
                    </p>
                </div>
            ) : (
                <>
                    <div className="hidden overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm md:block">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-[#E2E8F0] text-sm">
                                <thead className="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wide text-[#475569]">
                                    <tr>
                                        <th scope="col" className="px-4 py-3">
                                            Waktu (WIB)
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Aktor
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Aksi
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Target Resource
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            IP Address
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 text-right"
                                        >
                                            Detail
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#E2E8F0]">
                                    {logs.data.map((log) => (
                                        <tr key={log.id}>
                                            <td className="whitespace-nowrap px-4 py-3 text-[#475569]">
                                                {log.created_at_local ?? '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                {log.actor ? (
                                                    <>
                                                        <p className="font-semibold text-[#0F172A]">
                                                            {log.actor.name}
                                                        </p>
                                                        <p className="text-xs text-[#475569]">
                                                            {log.actor.email}
                                                        </p>
                                                    </>
                                                ) : (
                                                    <span className="text-xs font-semibold text-[#64748B]">
                                                        Sistem
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${actionBadgeClass(
                                                        log.action,
                                                    )}`}
                                                >
                                                    {log.action}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                <span className="text-[#0F172A]">
                                                    {log.auditable_type}
                                                </span>
                                                <span className="text-xs text-[#475569]">
                                                    {' '}
                                                    #{log.auditable_id}
                                                </span>
                                                {log.auditable_url && (
                                                    <Link
                                                        href={log.auditable_url}
                                                        className="ml-2 text-xs font-semibold text-[#1D4ED8] hover:underline"
                                                    >
                                                        Buka
                                                    </Link>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-[#475569]">
                                                {log.ip_address ?? '—'}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setSelectedLog(log)
                                                    }
                                                    className="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#0F172A] hover:bg-slate-50"
                                                >
                                                    Detail
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <ul className="space-y-3 md:hidden">
                        {logs.data.map((log) => (
                            <li
                                key={log.id}
                                className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <p className="text-xs text-[#475569]">
                                            {log.created_at_local ?? '—'}
                                        </p>
                                        <p className="mt-1 truncate text-sm font-semibold text-[#0F172A]">
                                            {log.actor
                                                ? log.actor.name
                                                : 'Sistem'}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {log.auditable_type} #
                                            {log.auditable_id}
                                        </p>
                                    </div>
                                    <span
                                        className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold ${actionBadgeClass(
                                            log.action,
                                        )}`}
                                    >
                                        {log.action}
                                    </span>
                                </div>
                                <div className="mt-3 flex items-center gap-3">
                                    <button
                                        type="button"
                                        onClick={() => setSelectedLog(log)}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-[#0F172A]"
                                    >
                                        Detail
                                    </button>
                                    {log.auditable_url && (
                                        <Link
                                            href={log.auditable_url}
                                            className="text-xs font-semibold text-[#1D4ED8]"
                                        >
                                            Buka reservasi
                                        </Link>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>

                    {logs.links.length > 3 && (
                        <nav
                            aria-label="Pagination audit log"
                            className="mt-5 flex flex-wrap items-center gap-1"
                        >
                            {logs.links.map((link, index) =>
                                link.url ? (
                                    <Link
                                        key={index}
                                        href={link.url}
                                        only={['logs', 'filters']}
                                        preserveState
                                        preserveScroll
                                        className={`rounded-lg border px-3 py-1.5 text-sm ${
                                            link.active
                                                ? 'border-[#1D4ED8] bg-[#1D4ED8] font-semibold text-white'
                                                : 'border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50'
                                        }`}
                                    >
                                        {paginationLabel(link.label)}
                                    </Link>
                                ) : (
                                    <span
                                        key={index}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-sm text-slate-400"
                                    >
                                        {paginationLabel(link.label)}
                                    </span>
                                ),
                            )}
                        </nav>
                    )}
                </>
            )}

            <Modal
                show={selectedLog !== null}
                maxWidth="2xl"
                onClose={() => setSelectedLog(null)}
            >
                {selectedLog && (
                    <div className="max-h-[85vh] overflow-y-auto p-5">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h2 className="text-lg font-bold text-[#0F172A]">
                                    Detail Audit Log #{selectedLog.id}
                                </h2>
                                <p className="mt-1 text-sm text-[#475569]">
                                    {selectedLog.action} ·{' '}
                                    {selectedLog.auditable_type} #
                                    {selectedLog.auditable_id}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setSelectedLog(null)}
                                className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-[#475569] hover:bg-slate-50"
                            >
                                Tutup
                            </button>
                        </div>

                        <dl className="mt-4 grid gap-2 rounded-xl bg-[#F8FAFC] p-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="text-xs font-semibold text-[#64748B]">
                                    Waktu (WIB)
                                </dt>
                                <dd className="text-[#0F172A]">
                                    {selectedLog.created_at_local ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-[#64748B]">
                                    Aktor
                                </dt>
                                <dd className="text-[#0F172A]">
                                    {selectedLog.actor
                                        ? `${selectedLog.actor.name} (${selectedLog.actor.email})`
                                        : 'Sistem'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-[#64748B]">
                                    IP Address
                                </dt>
                                <dd className="break-all text-[#0F172A]">
                                    {selectedLog.ip_address ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-[#64748B]">
                                    User Agent
                                </dt>
                                <dd className="break-all text-[#0F172A]">
                                    {selectedLog.user_agent ?? '—'}
                                </dd>
                            </div>
                        </dl>

                        <div className="mt-4 grid gap-4 md:grid-cols-2">
                            <JsonBlock
                                label="Nilai Lama (old_values)"
                                values={selectedLog.old_values}
                            />
                            <JsonBlock
                                label="Nilai Baru (new_values)"
                                values={selectedLog.new_values}
                            />
                        </div>
                    </div>
                )}
            </Modal>
        </>
    );
}

AdminAuditLogsIndex.layout = renderAppLayout;
