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
    full_name: '',
    id_card_number: '',
    class_id: '',
}

const StudentsPage = () => {
    const { user } = useAuth({ middleware: 'auth' })
    const isAdmin = user?.role === 'admin'

    const [search, setSearch] = useState('')

    const { data: students, error, mutate } = useSWR(
        isAdmin
            ? `/api/students${search ? `?search=${encodeURIComponent(search)}` : ''}`
            : null,
        url => axios.get(url).then(response => response.data),
    )

    const { data: classes } = useSWR(
        isAdmin ? '/api/setup/classes' : null,
        () => axios.get('/api/setup/classes').then(response => response.data),
    )

    const isLoading = isAdmin && !students && !error

    const [form, setForm] = useState(emptyForm)
    const [editingId, setEditingId] = useState(null)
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

        const payload = {
            full_name: form.full_name,
            id_card_number: form.id_card_number,
            class_id: form.class_id === '' ? null : form.class_id,
        }

        try {
            if (editingId) {
                await axios.patch(`/api/students/${editingId}`, payload)
                setMessage({ type: 'success', text: 'Student updated.' })
            } else {
                await axios.post('/api/students', payload)
                setMessage({ type: 'success', text: 'Student created.' })
            }

            resetForm()
            await mutate()
        } catch (exception) {
            showError(exception)
        } finally {
            setSaving(false)
        }
    }

    const edit = student => {
        setEditingId(student.id)
        setErrors({})
        setMessage(null)
        setForm({
            full_name: student.full_name,
            id_card_number: student.id_card_number,
            class_id: student.class_id ?? '',
        })
    }

    const remove = async student => {
        if (!window.confirm(`Remove student ${student.full_name}?`)) {
            return
        }

        setErrors({})
        setMessage(null)

        try {
            await axios.delete(`/api/students/${student.id}`)
            setMessage({ type: 'success', text: 'Student removed.' })
        } catch (exception) {
            showError(exception)
        } finally {
            await mutate()
        }
    }

    if (!isAdmin) {
        return (
            <>
                <Header title="Students" />

                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                You are not authorized to manage students.
                            </div>
                        </div>
                    </div>
                </div>
            </>
        )
    }

    return (
        <>
            <Header title="Students" />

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
                                    ? 'Edit student'
                                    : 'Register a student'}
                            </h3>

                            <form onSubmit={submit} className="mt-6">
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <Label htmlFor="full_name">
                                            Full name
                                        </Label>
                                        <Input
                                            id="full_name"
                                            type="text"
                                            value={form.full_name}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'full_name',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            messages={errors.full_name}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="id_card_number">
                                            ID card number
                                        </Label>
                                        <Input
                                            id="id_card_number"
                                            type="text"
                                            value={form.id_card_number}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'id_card_number',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            messages={errors.id_card_number}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="class_id">Class</Label>
                                        <select
                                            id="class_id"
                                            value={form.class_id}
                                            className="block mt-1 w-full rounded-md shadow-sm border-gray-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            onChange={event =>
                                                updateField(
                                                    'class_id',
                                                    event.target.value,
                                                )
                                            }>
                                            <option value="">
                                                No class
                                            </option>
                                            {classes?.map(schoolClass => (
                                                <option
                                                    key={schoolClass.id}
                                                    value={schoolClass.id}>
                                                    {schoolClass.name}
                                                    {schoolClass.is_active
                                                        ? ''
                                                        : ' (inactive)'}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            messages={errors.class_id}
                                            className="mt-2"
                                        />
                                    </div>
                                </div>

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
                            <div className="flex items-center justify-between">
                                <h3 className="font-semibold text-lg text-gray-800">
                                    Students
                                </h3>

                                <Input
                                    type="search"
                                    value={search}
                                    placeholder="Search name or ID card"
                                    className="block w-full max-w-xs"
                                    onChange={event =>
                                        setSearch(event.target.value)
                                    }
                                />
                            </div>

                            {isLoading && (
                                <p className="mt-4 text-sm text-gray-600">
                                    Loading students...
                                </p>
                            )}

                            {error && (
                                <p className="mt-4 text-sm text-red-600">
                                    Unable to load students.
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
                                                    ID card
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Class
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Account
                                                </th>
                                                <th className="py-2 font-medium">
                                                    Actions
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100">
                                            {students?.map(student => (
                                                <tr key={student.id}>
                                                    <td className="py-3 pr-4 text-gray-900">
                                                        {student.full_name}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {student.id_card_number}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {student.class_name || '-'}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {student.has_account
                                                            ? student.account_email
                                                            : 'No login'}
                                                    </td>
                                                    <td className="py-3 space-x-4 whitespace-nowrap">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                edit(student)
                                                            }
                                                            className="text-sm underline text-gray-600 hover:text-gray-900">
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                remove(student)
                                                            }
                                                            className="text-sm underline text-red-600 hover:text-red-800">
                                                            Remove
                                                        </button>
                                                    </td>
                                                </tr>
                                            ))}

                                            {students?.length === 0 && (
                                                <tr>
                                                    <td
                                                        colSpan="5"
                                                        className="py-4 text-gray-600">
                                                        No students yet.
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

export default StudentsPage
