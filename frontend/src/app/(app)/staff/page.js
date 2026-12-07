'use client'

import Header from '@/app/(app)/Header'
import Button from '@/components/Button'
import Input from '@/components/Input'
import InputError from '@/components/InputError'
import Label from '@/components/Label'
import { useAuth } from '@/hooks/auth'
import axios from '@/lib/axios'
import { useState } from 'react'
import useSWR from 'swr'

const emptyForm = {
    name: '',
    email: '',
    role: 'cashier',
    password: '',
    password_confirmation: '',
}

const StaffPage = () => {
    const { user } = useAuth({ middleware: 'auth' })
    const isAdmin = user?.role === 'admin'

    const { data: staff, error, mutate } = useSWR(
        isAdmin ? '/api/staff' : null,
        () => axios.get('/api/staff').then(response => response.data),
    )

    const isLoading = isAdmin && !staff && !error

    const [form, setForm] = useState(emptyForm)
    const [errors, setErrors] = useState({})
    const [message, setMessage] = useState(null)
    const [saving, setSaving] = useState(false)

    const updateField = (field, value) => {
        setForm(current => ({ ...current, [field]: value }))
    }

    const showError = exception => {
        if (exception.response?.status === 422) {
            setErrors(exception.response.data.errors || {})
            return
        }

        setMessage({
            type: 'error',
            text:
                exception.response?.data?.message ||
                'Something went wrong. Please try again.',
        })
    }

    const createStaff = async event => {
        event.preventDefault()

        setSaving(true)
        setErrors({})
        setMessage(null)

        try {
            await axios.post('/api/staff', form)
            setForm(emptyForm)
            setMessage({ type: 'success', text: 'Staff account created.' })
            await mutate()
        } catch (exception) {
            showError(exception)
        } finally {
            setSaving(false)
        }
    }

    const updateStaff = async (member, changes) => {
        setErrors({})
        setMessage(null)

        try {
            await axios.patch(`/api/staff/${member.id}`, changes)
            setMessage({ type: 'success', text: 'Staff account updated.' })
        } catch (exception) {
            showError(exception)
        } finally {
            await mutate()
        }
    }

    if (!isAdmin) {
        return (
            <>
                <Header title="Staff Accounts" />

                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                You are not authorized to manage staff accounts.
                            </div>
                        </div>
                    </div>
                </div>
            </>
        )
    }

    return (
        <>
            <Header title="Staff Accounts" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {message && (
                        <div
                            className={`p-4 rounded-md text-sm ${
                                message.type === 'success'
                                    ? 'bg-green-50 text-green-800'
                                    : 'bg-red-50 text-red-800'
                            }`}>
                            {message.text}
                        </div>
                    )}

                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <h3 className="font-semibold text-lg text-gray-800">
                                Create a staff account
                            </h3>

                            <p className="mt-1 text-sm text-gray-600">
                                Public registration is disabled. Only
                                administrators can create staff accounts.
                            </p>

                            <form onSubmit={createStaff} className="mt-6">
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label htmlFor="name">Name</Label>
                                        <Input
                                            id="name"
                                            type="text"
                                            value={form.name}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'name',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            messages={errors.name}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="email">Email</Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            value={form.email}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'email',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            messages={errors.email}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="role">Role</Label>
                                        <select
                                            id="role"
                                            value={form.role}
                                            className="block mt-1 w-full rounded-md shadow-sm border-gray-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            onChange={event =>
                                                updateField(
                                                    'role',
                                                    event.target.value,
                                                )
                                            }>
                                            <option value="cashier">
                                                Cashier
                                            </option>
                                            <option value="admin">
                                                Administrator
                                            </option>
                                        </select>
                                        <InputError
                                            messages={errors.role}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="password">
                                            Password
                                        </Label>
                                        <Input
                                            id="password"
                                            type="password"
                                            value={form.password}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'password',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                            autoComplete="new-password"
                                        />
                                        <InputError
                                            messages={errors.password}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="password_confirmation">
                                            Confirm password
                                        </Label>
                                        <Input
                                            id="password_confirmation"
                                            type="password"
                                            value={form.password_confirmation}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'password_confirmation',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                            autoComplete="new-password"
                                        />
                                    </div>
                                </div>

                                <div className="flex justify-end mt-6">
                                    <Button disabled={saving}>
                                        {saving ? 'Creating...' : 'Create'}
                                    </Button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <h3 className="font-semibold text-lg text-gray-800">
                                Existing staff
                            </h3>

                            {isLoading && (
                                <p className="mt-4 text-sm text-gray-600">
                                    Loading staff accounts...
                                </p>
                            )}

                            {error && (
                                <p className="mt-4 text-sm text-red-600">
                                    Unable to load staff accounts.
                                </p>
                            )}

                            {!isLoading && !error && (
                                <div className="mt-4 overflow-x-auto">
                                    <table className="min-w-full divide-y divide-gray-200 text-sm">
                                        <thead>
                                            <tr className="text-left text-gray-500">
                                                <th className="py-2 pr-4 font-medium">
                                                    Name
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Email
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Role
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Status
                                                </th>
                                                <th className="py-2 font-medium">
                                                    Actions
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100">
                                            {staff?.map(member => {
                                                const isSelf =
                                                    member.id === user?.id

                                                return (
                                                    <tr key={member.id}>
                                                        <td className="py-3 pr-4 text-gray-900">
                                                            {member.name}
                                                            {isSelf && (
                                                                <span className="ml-2 text-xs text-gray-500">
                                                                    (you)
                                                                </span>
                                                            )}
                                                        </td>
                                                        <td className="py-3 pr-4 text-gray-600">
                                                            {member.email}
                                                        </td>
                                                        <td className="py-3 pr-4">
                                                            <select
                                                                value={
                                                                    member.role
                                                                }
                                                                disabled={
                                                                    isSelf
                                                                }
                                                                className="rounded-md shadow-sm border-gray-300 text-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                                                onChange={event =>
                                                                    updateStaff(
                                                                        member,
                                                                        {
                                                                            role: event
                                                                                .target
                                                                                .value,
                                                                        },
                                                                    )
                                                                }>
                                                                <option value="cashier">
                                                                    Cashier
                                                                </option>
                                                                <option value="admin">
                                                                    Administrator
                                                                </option>
                                                            </select>
                                                        </td>
                                                        <td className="py-3 pr-4">
                                                            <span
                                                                className={`inline-flex px-2 py-1 rounded-full text-xs font-medium ${
                                                                    member.is_active
                                                                        ? 'bg-green-100 text-green-800'
                                                                        : 'bg-gray-100 text-gray-600'
                                                                }`}>
                                                                {member.is_active
                                                                    ? 'Active'
                                                                    : 'Inactive'}
                                                            </span>
                                                        </td>
                                                        <td className="py-3">
                                                            <button
                                                                type="button"
                                                                disabled={
                                                                    isSelf
                                                                }
                                                                onClick={() =>
                                                                    updateStaff(
                                                                        member,
                                                                        {
                                                                            is_active:
                                                                                !member.is_active,
                                                                        },
                                                                    )
                                                                }
                                                                className="text-sm underline text-gray-600 hover:text-gray-900 disabled:opacity-50 disabled:cursor-not-allowed">
                                                                {member.is_active
                                                                    ? 'Deactivate'
                                                                    : 'Activate'}
                                                            </button>
                                                        </td>
                                                    </tr>
                                                )
                                            })}

                                            {staff?.length === 0 && (
                                                <tr>
                                                    <td
                                                        colSpan="5"
                                                        className="py-4 text-gray-600">
                                                        No staff accounts yet.
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </>
    )
}

export default StaffPage
