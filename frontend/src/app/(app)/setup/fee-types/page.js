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
    code: '',
    is_active: true,
}

const FeeTypesPage = () => {
    const { user } = useAuth({ middleware: 'auth' })
    const isAdmin = user?.role === 'admin'

    const { data: feeTypes, error, mutate } = useSWR(
        isAdmin ? '/api/setup/fee-types' : null,
        () => axios.get('/api/setup/fee-types').then(response => response.data),
    )

    const [form, setForm] = useState(emptyForm)
    const [editingId, setEditingId] = useState(null)
    const [errors, setErrors] = useState({})
    const [message, setMessage] = useState(null)
    const [saving, setSaving] = useState(false)

    const isLoading = isAdmin && !feeTypes && !error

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

    const resetForm = () => {
        setForm(emptyForm)
        setEditingId(null)
        setErrors({})
    }

    const submit = async event => {
        event.preventDefault()
        setSaving(true)
        setErrors({})
        setMessage(null)

        try {
            if (editingId) {
                await axios.patch(`/api/setup/fee-types/${editingId}`, form)
                setMessage({ type: 'success', text: 'Fee type updated.' })
            } else {
                await axios.post('/api/setup/fee-types', form)
                setMessage({ type: 'success', text: 'Fee type created.' })
            }

            resetForm()
            await mutate()
        } catch (exception) {
            showError(exception)
        } finally {
            setSaving(false)
        }
    }

    const edit = feeType => {
        setEditingId(feeType.id)
        setErrors({})
        setMessage(null)
        setForm({
            name: feeType.name,
            code: feeType.code,
            is_active: feeType.is_active,
        })
    }

    const toggleActive = async feeType => {
        setErrors({})
        setMessage(null)

        try {
            await axios.patch(`/api/setup/fee-types/${feeType.id}`, {
                name: feeType.name,
                code: feeType.code,
                is_active: !feeType.is_active,
            })
            setMessage({
                type: 'success',
                text: feeType.is_active
                    ? 'Fee type deactivated.'
                    : 'Fee type activated.',
            })
        } catch (exception) {
            showError(exception)
        } finally {
            await mutate()
        }
    }

    if (!isAdmin) {
        return (
            <>
                <Header title="Fee Types" />

                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                You are not authorized to manage fee types.
                            </div>
                        </div>
                    </div>
                </div>
            </>
        )
    }

    return (
        <>
            <Header title="Fee Types" />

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
                                {editingId ? 'Edit fee type' : 'Create fee type'}
                            </h3>

                            <form onSubmit={submit} className="mt-6">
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
                                        <Label htmlFor="code">Code</Label>
                                        <Input
                                            id="code"
                                            type="text"
                                            value={form.code}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'code',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            messages={errors.code}
                                            className="mt-2"
                                        />
                                    </div>
                                </div>

                                <div className="mt-4 flex items-center">
                                    <input
                                        id="is_active"
                                        type="checkbox"
                                        checked={form.is_active}
                                        className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        onChange={event =>
                                            updateField(
                                                'is_active',
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    <Label
                                        htmlFor="is_active"
                                        className="ml-2">
                                        Active
                                    </Label>
                                </div>
                                <InputError
                                    messages={errors.is_active}
                                    className="mt-2"
                                />

                                <div className="flex justify-end mt-6 space-x-3">
                                    {editingId && (
                                        <button
                                            type="button"
                                            onClick={resetForm}
                                            className="px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-600 hover:text-gray-900">
                                            Cancel
                                        </button>
                                    )}
                                    <Button disabled={saving}>
                                        {saving
                                            ? 'Saving...'
                                            : editingId
                                              ? 'Save changes'
                                              : 'Create'}
                                    </Button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <h3 className="font-semibold text-lg text-gray-800">
                                Fee types
                            </h3>

                            {isLoading && (
                                <p className="mt-4 text-sm text-gray-600">
                                    Loading fee types...
                                </p>
                            )}

                            {error && (
                                <p className="mt-4 text-sm text-red-600">
                                    Unable to load fee types.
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
                                                    Code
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
                                            {feeTypes?.map(feeType => (
                                                <tr key={feeType.id}>
                                                    <td className="py-3 pr-4 text-gray-900">
                                                        {feeType.name}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {feeType.code}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        <span
                                                            className={`inline-flex px-2 py-1 rounded-full text-xs font-medium ${
                                                                feeType.is_active
                                                                    ? 'bg-green-100 text-green-800'
                                                                    : 'bg-gray-100 text-gray-600'
                                                            }`}>
                                                            {feeType.is_active
                                                                ? 'Active'
                                                                : 'Inactive'}
                                                        </span>
                                                    </td>
                                                    <td className="py-3 space-x-4 whitespace-nowrap">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                edit(feeType)
                                                            }
                                                            className="text-sm underline text-gray-600 hover:text-gray-900">
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                toggleActive(
                                                                    feeType,
                                                                )
                                                            }
                                                            className="text-sm underline text-gray-600 hover:text-gray-900">
                                                            {feeType.is_active
                                                                ? 'Deactivate'
                                                                : 'Activate'}
                                                        </button>
                                                    </td>
                                                </tr>
                                            ))}

                                            {feeTypes?.length === 0 && (
                                                <tr>
                                                    <td
                                                        colSpan="4"
                                                        className="py-4 text-gray-600">
                                                        No fee types yet.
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

export default FeeTypesPage
