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
    academic_year_id: '',
    class_id: '',
    fee_type_id: '',
    amount: '',
    is_active: true,
}

const FeeStructuresPage = () => {
    const { user } = useAuth({ middleware: 'auth' })
    const isAdmin = user?.role === 'admin'

    const { data: years, error: yearsError } = useSWR(
        isAdmin ? '/api/setup/academic-years' : null,
        () => axios.get('/api/setup/academic-years').then(response => response.data),
    )
    const { data: classes, error: classesError } = useSWR(
        isAdmin ? '/api/setup/classes' : null,
        () => axios.get('/api/setup/classes').then(response => response.data),
    )
    const { data: feeTypes, error: feeTypesError } = useSWR(
        isAdmin ? '/api/setup/fee-types' : null,
        () => axios.get('/api/setup/fee-types').then(response => response.data),
    )
    const {
        data: structures,
        error: structuresError,
        mutate,
    } = useSWR(isAdmin ? '/api/setup/fee-structures' : null, () =>
        axios.get('/api/setup/fee-structures').then(response => response.data),
    )

    const [form, setForm] = useState(emptyForm)
    const [editingId, setEditingId] = useState(null)
    const [errors, setErrors] = useState({})
    const [message, setMessage] = useState(null)
    const [saving, setSaving] = useState(false)

    const error = yearsError || classesError || feeTypesError || structuresError
    const isLoading =
        isAdmin && (!years || !classes || !feeTypes || !structures) && !error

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
                await axios.patch(
                    `/api/setup/fee-structures/${editingId}`,
                    form,
                )
                setMessage({
                    type: 'success',
                    text: 'Fee structure updated.',
                })
            } else {
                await axios.post('/api/setup/fee-structures', form)
                setMessage({
                    type: 'success',
                    text: 'Fee structure created.',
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

    const edit = structure => {
        setEditingId(structure.id)
        setErrors({})
        setMessage(null)
        setForm({
            academic_year_id: structure.academic_year_id,
            class_id: structure.class_id,
            fee_type_id: structure.fee_type_id,
            amount: structure.amount,
            is_active: structure.is_active,
        })
    }

    const toggleActive = async structure => {
        setErrors({})
        setMessage(null)

        try {
            await axios.patch(
                `/api/setup/fee-structures/${structure.id}`,
                {
                    academic_year_id: structure.academic_year_id,
                    class_id: structure.class_id,
                    fee_type_id: structure.fee_type_id,
                    amount: structure.amount,
                    is_active: !structure.is_active,
                },
            )
            setMessage({
                type: 'success',
                text: structure.is_active
                    ? 'Fee structure deactivated.'
                    : 'Fee structure activated.',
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
                <Header title="Fee Structures" />

                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                You are not authorized to manage fee structures.
                            </div>
                        </div>
                    </div>
                </div>
            </>
        )
    }

    const hasSetupData =
        years?.length > 0 && classes?.length > 0 && feeTypes?.length > 0

    return (
        <>
            <Header title="Fee Structures" />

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
                                    ? 'Edit fee structure'
                                    : 'Create fee structure'}
                            </h3>

                            {!hasSetupData && (
                                <p className="mt-2 text-sm text-amber-700">
                                    Create at least one academic year, class, and
                                    fee type before adding a fee structure.
                                </p>
                            )}

                            <form onSubmit={submit} className="mt-6">
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label htmlFor="academic_year_id">
                                            Academic year
                                        </Label>
                                        <select
                                            id="academic_year_id"
                                            value={form.academic_year_id}
                                            className="block mt-1 w-full rounded-md shadow-sm border-gray-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            onChange={event =>
                                                updateField(
                                                    'academic_year_id',
                                                    event.target.value,
                                                )
                                            }
                                            required>
                                            <option value="">Select year</option>
                                            {years?.map(year => (
                                                <option
                                                    key={year.id}
                                                    value={year.id}>
                                                    {year.name}
                                                    {year.is_current
                                                        ? ' (current)'
                                                        : ''}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            messages={errors.academic_year_id}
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
                                            }
                                            required>
                                            <option value="">Select class</option>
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

                                    <div>
                                        <Label htmlFor="fee_type_id">
                                            Fee type
                                        </Label>
                                        <select
                                            id="fee_type_id"
                                            value={form.fee_type_id}
                                            className="block mt-1 w-full rounded-md shadow-sm border-gray-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            onChange={event =>
                                                updateField(
                                                    'fee_type_id',
                                                    event.target.value,
                                                )
                                            }
                                            required>
                                            <option value="">
                                                Select fee type
                                            </option>
                                            {feeTypes?.map(feeType => (
                                                <option
                                                    key={feeType.id}
                                                    value={feeType.id}>
                                                    {feeType.name} (
                                                    {feeType.code})
                                                    {feeType.is_active
                                                        ? ''
                                                        : ' - inactive'}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            messages={errors.fee_type_id}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="amount">
                                            Amount (USD)
                                        </Label>
                                        <Input
                                            id="amount"
                                            type="text"
                                            inputMode="decimal"
                                            value={form.amount}
                                            placeholder="1200.00"
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                updateField(
                                                    'amount',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            messages={errors.amount}
                                            className="mt-2"
                                        />
                                        <InputError
                                            messages={errors.currency}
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
                                    <Button disabled={saving || !hasSetupData}>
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
                                Fee structures
                            </h3>

                            {isLoading && (
                                <p className="mt-4 text-sm text-gray-600">
                                    Loading fee structures...
                                </p>
                            )}

                            {error && (
                                <p className="mt-4 text-sm text-red-600">
                                    Unable to load fee structures.
                                </p>
                            )}

                            {!isLoading && !error && (
                                <div className="mt-4 overflow-x-auto">
                                    <table className="min-w-full divide-y divide-gray-200 text-sm">
                                        <thead>
                                            <tr className="text-left text-gray-500">
                                                <th className="py-2 pr-4 font-medium">
                                                    Academic year
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Class
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Fee type
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Amount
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
                                            {structures?.map(structure => (
                                                <tr key={structure.id}>
                                                    <td className="py-3 pr-4 text-gray-900">
                                                        {
                                                            structure.academic_year_name
                                                        }
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {structure.class_name}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {
                                                            structure.fee_type_name
                                                        }
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-900">
                                                        {structure.currency}{' '}
                                                        {structure.amount}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        <span
                                                            className={`inline-flex px-2 py-1 rounded-full text-xs font-medium ${
                                                                structure.is_active
                                                                    ? 'bg-green-100 text-green-800'
                                                                    : 'bg-gray-100 text-gray-600'
                                                            }`}>
                                                            {structure.is_active
                                                                ? 'Active'
                                                                : 'Inactive'}
                                                        </span>
                                                    </td>
                                                    <td className="py-3 space-x-4 whitespace-nowrap">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                edit(structure)
                                                            }
                                                            className="text-sm underline text-gray-600 hover:text-gray-900">
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                toggleActive(
                                                                    structure,
                                                                )
                                                            }
                                                            className="text-sm underline text-gray-600 hover:text-gray-900">
                                                            {structure.is_active
                                                                ? 'Deactivate'
                                                                : 'Activate'}
                                                        </button>
                                                    </td>
                                                </tr>
                                            ))}

                                            {structures?.length === 0 && (
                                                <tr>
                                                    <td
                                                        colSpan="6"
                                                        className="py-4 text-gray-600">
                                                        No fee structures yet.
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

export default FeeStructuresPage
