import BookingWizard from '@/Components/Booking/BookingWizard';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';

export default function CreateRoom({
    facilities,
    selectedFacilityId,
    initialDate,
    initialAvailability,
    defaultContact,
}) {
    return (
        <AppLayout title="Booking Ruangan">
            <Head title="Booking Ruangan" />

            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <nav className="text-xs font-medium text-[#475569]">
                        <Link
                            href={route('facilities.index')}
                            className="text-[#1D4ED8] hover:text-[#1E40AF]"
                        >
                            Katalog Fasilitas
                        </Link>{' '}
                        / Booking Ruangan
                    </nav>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        Booking Ruangan Kampus
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Pilih jadwal tersedia pada zona waktu Asia/Jakarta
                        (WIB). Slot yang bentrok atau di luar jam operasional
                        otomatis dinonaktifkan.
                    </p>
                </div>

                <Link
                    href={route('bookings.create', {
                        resource_type: 'table_slot',
                    })}
                    className="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-medium text-[#0F766E] transition hover:bg-teal-50"
                >
                    Booking Meja Kantin →
                </Link>
            </div>

            <BookingWizard
                facilities={facilities}
                selectedFacilityId={selectedFacilityId}
                initialDate={initialDate}
                initialAvailability={initialAvailability}
                defaultContact={defaultContact}
            />
        </AppLayout>
    );
}
