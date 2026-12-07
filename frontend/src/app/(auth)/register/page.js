'use client'

import Link from 'next/link'
import { useAuth } from '@/hooks/auth'

const Page = () => {
    useAuth({
        middleware: 'guest',
        redirectIfAuthenticated: '/dashboard',
    })

    return (
        <div className="text-sm text-gray-600">
            <p className="font-medium text-gray-900">
                Registration is disabled.
            </p>

            <p className="mt-2">
                Staff accounts are created by an administrator. Please contact
                your school administrator for access.
            </p>

            <Link
                href="/login"
                className="inline-block mt-4 underline text-sm text-gray-600 hover:text-gray-900">
                Back to login
            </Link>
        </div>
    )
}

export default Page
