import BookingWizard from '@/Components/Booking/BookingWizard';
import NoShowCooldownBanner from '@/Components/Booking/NoShowCooldownBanner';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';

export default function CreateRoom({
    facilities,
    selectedFacilityId,
    initialDate,
    initialStartsAt = null,
    initialEndsAt = null,
    initialParticipants = null,
    initialAvailability,
    defaultContact,
    noShowStatus = null,
}) {
    const initialFacility =
        facilities.find(
            (item) => Number(item.id) === Number(selectedFacilityId),
        ) ??
        facilities[0] ??
        null;

    return (
        <>
            <Head title="Booking Ruangan" />

            {/* Breadcrumb */}
            <nav
                aria-label="Breadcrumb"
                className="mb-4 flex flex-wrap items-center gap-1.5 text-xs font-medium text-[#64748B]"
            >
                <Link
                    href="/"
                    aria-label="Beranda"
                    className="inline-flex items-center text-[#64748B] transition hover:text-[#0F172A]"
                >
                    <svg
                        aria-hidden="true"
                        className="h-3.5 w-3.5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    >
                        <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z" />
                    </svg>
                </Link>
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 text-[#94A3B8]"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <Link
                    href={route('facilities.index')}
                    className="transition hover:text-[#1D4ED8]"
                >
                    Katalog Fasilitas
                </Link>
                {initialFacility?.building && (
                    <>
                        <svg
                            aria-hidden="true"
                            className="h-3.5 w-3.5 text-[#94A3B8]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <path d="M9 18l6-6-6-6" />
                        </svg>
                        <span>{initialFacility.building}</span>
                    </>
                )}
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 text-[#94A3B8]"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <span className="font-semibold text-[#0F172A]">
                    {initialFacility?.name ?? 'Booking Ruangan'}
                </span>
            </nav>

            <NoShowCooldownBanner
                noShowStatus={noShowStatus}
                className="mb-4"
            />

            <BookingWizard
                facilities={facilities}
                selectedFacilityId={selectedFacilityId}
                initialDate={initialDate}
                initialStartsAt={initialStartsAt}
                initialEndsAt={initialEndsAt}
                initialParticipants={initialParticipants}
                initialAvailability={initialAvailability}
                defaultContact={defaultContact}
            />
        </>
    );
}

CreateRoom.layout = renderAppLayout;
