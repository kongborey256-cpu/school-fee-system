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
    starts_on: '',
    ends_on: '',
    is_current: false,
}

const AcademicYearsPage = () => {
    const { user } = useAuth({ middleware: 'auth' })
    const isAdmin = user?.role === 'admin'

    const { data: years, error, mutate } = useSWR(
        isAdmin ? '/api/setup/academic-years' : null,
        () => axios.get('/api/setup/academic-years').then(response => response.data),
    )

    const [form, setForm] = useState(emptyForm)
    const [editingId, setEditingId] = useState(null)
    const [errors, setErrors] = useState({})
    const [message, setMessage] = useState(null)
    const [saving, setSaving] = useState(false)

    const isLoading = isAdmin && !years && !error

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
                await axios.patch(`/api/setup/academic-years/${editingId}`, form)
                setMessage({
                    type: 'success',
                    text: 'Academic year updated.',
                })
            } else {
                await axios.post('/api/setup/academic-years', form)
                setMessage({
                    type: 'success',
                    text: 'Academic year created.',
                })
            }

            resetForm()
            await mutate()
        } catch (exception) {
            showError(exception)
        } finally {
            setSaving(false)
        }
    }

    const edit = year => {
        setEditingId(year.id)
        setErrors({})
        setMessage(null)
        setForm({
            name: year.name,
            starts_on: year.starts_on,
            ends_on: year.ends_on,
            is_current: year.is_current,
        })
    }

    const setCurrent = async year => {
        setErrors({})
        setMessage(null)

        try {
            await axios.patch(`/api/setup/academic-years/${year.id}`, {
                name: year.name,
                starts_on: year.starts_on,
                ends_on: year.ends_on,
                is_current: true,
            })
            setMessage({
                type: 'success',
                text: 'Current academic year updated.',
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
                <Header title="Academic Years" />

                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                You are not authorized to manage academic years.
                            </div>
                        </div>
                    </div>
                </div>
            </>
        )
    }

    return (
        <>
            <Header title="Academic Years" />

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
                                {editingId
                                    ? 'Edit academic year'
                                    : 'Create academic year'}
                            </h3>

                            <form onSubmit={submit} className="mt-6">
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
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
                                        <Label htmlFor="starts_on">
                                            Start date
                                        </Label>
                                        <Input
                                            id="starts_on"
                                            type="date"
                                            value={form.starts_on}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'starts_on',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            messages={errors.starts_on}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="ends_on">End date</Label>
                                        <Input
                                            id="ends_on"
                                            type="date"
                                            value={form.ends_on}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'ends_on',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            messages={errors.ends_on}
                                            className="mt-2"
                                        />
                                    </div>
                                </div>

                                <div className="mt-4 flex items-center">
                                    <input
                                        id="is_current"
                                        type="checkbox"
                                        checked={form.is_current}
                                        className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        onChange={event =>
                                            updateField(
                                                'is_current',
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    <Label
                                        htmlFor="is_current"
                                        className="ml-2">
                                        Set as current academic year
                                    </Label>
                                </div>
                                <InputError
                                    messages={errors.is_current}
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
                                Academic years
                            </h3>

                            {isLoading && (
                                <p className="mt-4 text-sm text-gray-600">
                                    Loading academic years...
                                </p>
                            )}

                            {error && (
                                <p className="mt-4 text-sm text-red-600">
                                    Unable to load academic years.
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
                                                    Start
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    End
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
                                            {years?.map(year => (
                                                <tr key={year.id}>
                                                    <td className="py-3 pr-4 text-gray-900">
                                                        {year.name}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {year.starts_on}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {year.ends_on}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        <span
                                                            className={`inline-flex px-2 py-1 rounded-full text-xs font-medium ${
                                                                year.is_current
                                                                    ? 'bg-green-100 text-green-800'
                                                                    : 'bg-gray-100 text-gray-600'
                                                            }`}>
                                                            {year.is_current
                                                                ? 'Current'
                                                                : 'Not current'}
                                                        </span>
                                                    </td>
                                                    <td className="py-3 space-x-4 whitespace-nowrap">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                edit(year)
                                                            }
                                                            className="text-sm underline text-gray-600 hover:text-gray-900">
                                                            Edit
                                                        </button>

                                                        {!year.is_current && (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    setCurrent(
                                                                        year,
                                                                    )
                                                                }
                                                                className="text-sm underline text-indigo-600 hover:text-indigo-900">
                                                                Set current
                                                            </button>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}

                                            {years?.length === 0 && (
                                                <tr>
                                                    <td
                                                        colSpan="5"
                                                        className="py-4 text-gray-600">
                                                        No academic years yet.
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

export default AcademicYearsPage
