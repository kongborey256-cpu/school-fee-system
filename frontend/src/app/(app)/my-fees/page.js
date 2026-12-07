'use client'

import Header from '@/app/(app)/Header'
import { useAuth } from '@/hooks/auth'
import axios from '@/lib/axios'
import useSWR from 'swr'

const money = (currency, amount) =>
    amount ? `${currency ?? 'USD'} ${amount}` : '—'

const MyFeesPage = () => {
    const { user } = useAuth({ middleware: 'auth' })

    const { data, error } = useSWR('/api/student/fees', () =>
        axios.get('/api/student/fees').then(res => res.data),
    )

    const isLoading = !data && !error
    const fees = data?.fees ?? []
    const unpaid = fees.filter(fee => fee.status === 'unpaid')
    const unpaidTotal = unpaid.reduce(
        (total, fee) => total + Number(fee.amount || 0),
        0,
    )

    return (
        <>
            <Header title="My Fees" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {isLoading && (
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                Loading your fees...
                            </div>
                        </div>
                    )}

                    {error && (
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-red-600">
                                Unable to load your fees. Please try again.
                            </div>
                        </div>
                    )}

                    {data && data.student_id === null && (
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                Signed in as {user?.name}, but your account is
                                not linked to a student profile yet. Please
                                contact the school office to link your account.
                            </div>
                        </div>
                    )}

                    {data && data.student_id !== null && (
                        <>
                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                                    <div className="p-6">
                                        <p className="text-sm text-gray-500">
                                            Student
                                        </p>
                                        <p className="mt-1 font-semibold text-gray-800">
                                            {data.student_name}
                                        </p>
                                    </div>
                                </div>
                                <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                                    <div className="p-6">
                                        <p className="text-sm text-gray-500">
                                            Unpaid fees
                                        </p>
                                        <p className="mt-1 font-semibold text-gray-800">
                                            {unpaid.length}
                                        </p>
                                    </div>
                                </div>
                                <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                                    <div className="p-6">
                                        <p className="text-sm text-gray-500">
                                            Outstanding (USD)
                                        </p>
                                        <p className="mt-1 font-semibold text-gray-800">
                                            {unpaidTotal.toFixed(2)}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                                <div className="p-6">
                                    <h3 className="font-semibold text-lg text-gray-800">
                                        Assigned fees
                                    </h3>

                                    <div className="mt-4 overflow-x-auto">
                                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                                            <thead>
                                                <tr className="text-left text-gray-500">
                                                    <th className="py-2 pr-4 font-medium">
                                                        Fee
                                                    </th>
                                                    <th className="py-2 pr-4 font-medium">
                                                        Academic year
                                                    </th>
                                                    <th className="py-2 pr-4 font-medium">
                                                        Amount
                                                    </th>
                                                    <th className="py-2 pr-4 font-medium">
                                                        Due date
                                                    </th>
                                                    <th className="py-2 pr-4 font-medium">
                                                        Status
                                                    </th>
                                                    <th className="py-2 font-medium">
                                                        Receipt
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-gray-100">
                                                {fees.map(fee => (
                                                    <tr key={fee.id}>
                                                        <td className="py-3 pr-4 text-gray-900">
                                                            {fee.fee_name}
                                                        </td>
                                                        <td className="py-3 pr-4 text-gray-600">
                                                            {fee.academic_year_name ||
                                                                '—'}
                                                        </td>
                                                        <td className="py-3 pr-4 text-gray-900">
                                                            {money(
                                                                fee.currency,
                                                                fee.amount,
                                                            )}
                                                        </td>
                                                        <td className="py-3 pr-4 text-gray-600">
                                                            {fee.due_date ||
                                                                '—'}
                                                        </td>
                                                        <td className="py-3 pr-4">
                                                            <span
                                                                className={`inline-flex px-2 py-1 rounded-full text-xs font-medium ${
                                                                    fee.status ===
                                                                    'paid'
                                                                        ? 'bg-green-100 text-green-800'
                                                                        : 'bg-amber-100 text-amber-800'
                                                                }`}>
                                                                {fee.status ===
                                                                'paid'
                                                                    ? 'Paid'
                                                                    : 'Unpaid'}
                                                            </span>
                                                        </td>
                                                        <td className="py-3 text-gray-600">
                                                            {fee.receipt
                                                                ?.receipt_number ??
                                                                '—'}
                                                        </td>
                                                    </tr>
                                                ))}

                                                {fees.length === 0 && (
                                                    <tr>
                                                        <td
                                                            colSpan="6"
                                                            className="py-4 text-gray-600">
                                                            No fees have been
                                                            assigned to you yet.
                                                        </td>
                                                    </tr>
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </>
                    )}
                </div>
            </div>
        </>
    )
}

export default MyFeesPage
