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
    is_active: true,
}

const ClassesPage = () => {
    const { user } = useAuth({ middleware: 'auth' })
    const isAdmin = user?.role === 'admin'

    const { data: classes, error, mutate } = useSWR(
        isAdmin ? '/api/setup/classes' : null,
        () => axios.get('/api/setup/classes').then(response => response.data),
    )

    const [form, setForm] = useState(emptyForm)
    const [editingId, setEditingId] = useState(null)
    const [errors, setErrors] = useState({})
    const [message, setMessage] = useState(null)
    const [saving, setSaving] = useState(false)

    const isLoading = isAdmin && !classes && !error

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
                await axios.patch(`/api/setup/classes/${editingId}`, form)
                setMessage({ type: 'success', text: 'Class updated.' })
            } else {
                await axios.post('/api/setup/classes', form)
                setMessage({ type: 'success', text: 'Class created.' })
            }

            resetForm()
            await mutate()
        } catch (exception) {
            showError(exception)
        } finally {
            setSaving(false)
        }
    }

    const edit = schoolClass => {
        setEditingId(schoolClass.id)
        setErrors({})
        setMessage(null)
        setForm({
            name: schoolClass.name,
            is_active: schoolClass.is_active,
        })
    }

    const toggleActive = async schoolClass => {
        setErrors({})
        setMessage(null)

        try {
            await axios.patch(`/api/setup/classes/${schoolClass.id}`, {
                name: schoolClass.name,
                is_active: !schoolClass.is_active,
            })
            setMessage({
                type: 'success',
                text: schoolClass.is_active
                    ? 'Class deactivated.'
                    : 'Class activated.',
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
                <Header title="Classes" />

                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                You are not authorized to manage classes.
                            </div>
                        </div>
                    </div>
                </div>
            </>
        )
    }

    return (
        <>
            <Header title="Classes" />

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
                                {editingId ? 'Edit class' : 'Create class'}
                            </h3>

                            <form onSubmit={submit} className="mt-6">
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
                                Classes
                            </h3>

                            {isLoading && (
                                <p className="mt-4 text-sm text-gray-600">
                                    Loading classes...
                                </p>
                            )}

                            {error && (
                                <p className="mt-4 text-sm text-red-600">
                                    Unable to load classes.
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
                                                    Status
                                                </th>
                                                <th className="py-2 font-medium">
                                                    Actions
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100">
                                            {classes?.map(schoolClass => (
                                                <tr key={schoolClass.id}>
                                                    <td className="py-3 pr-4 text-gray-900">
                                                        {schoolClass.name}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        <span
                                                            className={`inline-flex px-2 py-1 rounded-full text-xs font-medium ${
                                                                schoolClass.is_active
                                                                    ? 'bg-green-100 text-green-800'
                                                                    : 'bg-gray-100 text-gray-600'
                                                            }`}>
                                                            {schoolClass.is_active
                                                                ? 'Active'
                                                                : 'Inactive'}
                                                        </span>
                                                    </td>
                                                    <td className="py-3 space-x-4 whitespace-nowrap">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                edit(
                                                                    schoolClass,
                                                                )
                                                            }
                                                            className="text-sm underline text-gray-600 hover:text-gray-900">
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                toggleActive(
                                                                    schoolClass,
                                                                )
                                                            }
                                                            className="text-sm underline text-gray-600 hover:text-gray-900">
                                                            {schoolClass.is_active
                                                                ? 'Deactivate'
                                                                : 'Activate'}
                                                        </button>
                                                    </td>
                                                </tr>
                                            ))}

                                            {classes?.length === 0 && (
                                                <tr>
                                                    <td
                                                        colSpan="3"
                                                        className="py-4 text-gray-600">
                                                        No classes yet.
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

export default ClassesPage
