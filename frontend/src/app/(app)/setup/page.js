'use client'

import Header from '@/app/(app)/Header'
import { useAuth } from '@/hooks/auth'
import Link from 'next/link'

const sections = [
    {
        href: '/setup/academic-years',
        title: 'Academic Years',
        description:
            'Define school years, start and end dates, and the current year.',
    },
    {
        href: '/setup/classes',
        title: 'Classes',
        description: 'Manage the classes used for students and fee structures.',
    },
    {
        href: '/setup/fee-types',
        title: 'Fee Types',
        description: 'Define categories such as tuition, library, and exams.',
    },
    {
        href: '/setup/fee-structures',
        title: 'Fee Structures',
        description:
            'Set the USD amount for each academic year, class, and fee type.',
    },
]

const SetupPage = () => {
    const { user } = useAuth({ middleware: 'auth' })

    if (user?.role !== 'admin') {
        return (
            <>
                <Header title="School Setup" />

                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                You are not authorized to manage school setup.
                            </div>
                        </div>
                    </div>
                </div>
            </>
        )
    }

    return (
        <>
            <Header title="School Setup" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <p className="text-sm text-gray-600">
                                Define the academic years, classes, fee types,
                                and USD fee structures used by the new billing
                                modules. Invoices and payments are not part of
                                this phase.
                            </p>
                        </div>
                    </div>

                    <div className="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        {sections.map(section => (
                            <Link
                                key={section.href}
                                href={section.href}
                                className="block bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                                <div className="p-6">
                                    <h3 className="font-semibold text-lg text-gray-800">
                                        {section.title}
                                    </h3>
                                    <p className="mt-2 text-sm text-gray-600">
                                        {section.description}
                                    </p>
                                    <p className="mt-4 text-sm font-medium text-indigo-600">
                                        Open
                                    </p>
                                </div>
                            </Link>
                        ))}
                    </div>
                </div>
            </div>
        </>
    )
}

export default SetupPage
