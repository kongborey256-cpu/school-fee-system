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

const money = (currency, amount) =>
    amount ? `${currency ?? 'USD'} ${amount}` : '—'

const FeesPage = () => {
    const { user } = useAuth({ middleware: 'auth' })
    const isAdmin = user?.role === 'admin'

    const [academicYearId, setAcademicYearId] = useState('')
    const [classId, setClassId] = useState('')
    const [feeStructureId, setFeeStructureId] = useState('')
    const [dueDate, setDueDate] = useState('')
    const [selected, setSelected] = useState([])
    const [errors, setErrors] = useState({})
    const [message, setMessage] = useState(null)
    const [saving, setSaving] = useState(false)

    const { data: years } = useSWR(
        isAdmin ? '/api/setup/academic-years' : null,
        () => axios.get('/api/setup/academic-years').then(res => res.data),
    )

    const { data: classes } = useSWR(isAdmin ? '/api/setup/classes' : null, () =>
        axios.get('/api/setup/classes').then(res => res.data),
    )

    const { data: structures } = useSWR(
        isAdmin ? '/api/setup/fee-structures' : null,
        () => axios.get('/api/setup/fee-structures').then(res => res.data),
    )

    const { data: students } = useSWR(
        isAdmin && classId ? `/api/students?class_id=${classId}` : null,
        url => axios.get(url).then(res => res.data),
    )

    const filters = []
    if (academicYearId) filters.push(`academic_year_id=${academicYearId}`)
    if (classId) filters.push(`class_id=${classId}`)
    const assignmentsKey = isAdmin
        ? `/api/student-fees${filters.length ? `?${filters.join('&')}` : ''}`
        : null

    const {
        data: assignments,
        error: assignmentsError,
        mutate,
    } = useSWR(assignmentsKey, url => axios.get(url).then(res => res.data))

    const isLoadingAssignments = isAdmin && !assignments && !assignmentsError

    const availableStructures =
        structures?.filter(
            structure =>
                (!academicYearId ||
                    String(structure.academic_year_id) === academicYearId) &&
                (!classId || String(structure.class_id) === classId),
        ) ?? []

    const selectedStructure = availableStructures.find(
        structure => String(structure.id) === feeStructureId,
    )

    const allSelected =
        students?.length > 0 && students.every(s => selected.includes(s.id))

    const toggleStudent = id => {
        setSelected(current =>
            current.includes(id)
                ? current.filter(value => value !== id)
                : [...current, id],
        )
    }

    const toggleAll = () => {
        setSelected(allSelected ? [] : students.map(student => student.id))
    }

    const resetFilters = value => {
        setClassId(value)
        setFeeStructureId('')
        setSelected([])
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

    const assign = async event => {
        event.preventDefault()
        setErrors({})
        setMessage(null)

        if (!feeStructureId || selected.length === 0) {
            setMessage({
                type: 'error',
                text: 'Choose a fee structure and at least one student.',
            })
            return
        }

        setSaving(true)

        try {
            const { data } = await axios.post('/api/student-fees', {
                fee_structure_id: feeStructureId,
                student_ids: selected,
                due_date: dueDate || null,
            })

            setMessage({
                type: 'success',
                text: `Assigned ${data.created} student(s). ${data.skipped} already had this fee.`,
            })
            setSelected([])
            await mutate()
        } catch (exception) {
            showError(exception)
        } finally {
            setSaving(false)
        }
    }

    const remove = async assignment => {
        if (
            !window.confirm(
                `Remove ${assignment.fee_type_name} for ${assignment.student_name}?`,
            )
        ) {
            return
        }

        setErrors({})
        setMessage(null)

        try {
            await axios.delete(`/api/student-fees/${assignment.id}`)
            setMessage({ type: 'success', text: 'Assignment removed.' })
        } catch (exception) {
            showError(exception)
        } finally {
            await mutate()
        }
    }

    if (!isAdmin) {
        return (
            <>
                <Header title="Fee Assignments" />

                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 text-sm text-gray-600">
                                You are not authorized to manage fee
                                assignments.
                            </div>
                        </div>
                    </div>
                </div>
            </>
        )
    }

    return (
        <>
            <Header title="Fee Assignments" />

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
                                Assign fees to students
                            </h3>

                            <p className="mt-1 text-sm text-gray-600">
                                Pick an academic year, class and fee structure,
                                then select the students who should pay it. The
                                amount is copied from the fee structure at
                                assignment time.
                            </p>

                            <form onSubmit={assign} className="mt-6 space-y-6">
                                <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                                    <div>
                                        <Label htmlFor="academic_year_id">
                                            Academic year
                                        </Label>
                                        <select
                                            id="academic_year_id"
                                            value={academicYearId}
                                            className="block mt-1 w-full rounded-md shadow-sm border-gray-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            onChange={event => {
                                                setAcademicYearId(
                                                    event.target.value,
                                                )
                                                setFeeStructureId('')
                                            }}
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
                                    </div>

                                    <div>
                                        <Label htmlFor="class_id">Class</Label>
                                        <select
                                            id="class_id"
                                            value={classId}
                                            className="block mt-1 w-full rounded-md shadow-sm border-gray-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            onChange={event =>
                                                resetFilters(event.target.value)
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
                                    </div>

                                    <div>
                                        <Label htmlFor="fee_structure_id">
                                            Fee structure
                                        </Label>
                                        <select
                                            id="fee_structure_id"
                                            value={feeStructureId}
                                            className="block mt-1 w-full rounded-md shadow-sm border-gray-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            onChange={event =>
                                                setFeeStructureId(
                                                    event.target.value,
                                                )
                                            }
                                            required>
                                            <option value="">
                                                Select fee
                                            </option>
                                            {availableStructures.map(
                                                structure => (
                                                    <option
                                                        key={structure.id}
                                                        value={structure.id}>
                                                        {structure.fee_type_name}{' '}
                                                        — {structure.currency}{' '}
                                                        {structure.amount}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                        <InputError
                                            messages={errors.fee_structure_id}
                                            className="mt-2"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="due_date">
                                            Due date (optional)
                                        </Label>
                                        <Input
                                            id="due_date"
                                            type="date"
                                            value={dueDate}
                                            className="block mt-1 w-full"
                                            onChange={event =>
                                                setDueDate(event.target.value)
                                            }
                                        />
                                        <InputError
                                            messages={errors.due_date}
                                            className="mt-2"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <div className="flex items-center justify-between">
                                        <h4 className="font-medium text-sm text-gray-700">
                                            Students
                                            {classId
                                                ? ` (${students?.length ?? 0})`
                                                : ''}
                                        </h4>

                                        {students?.length > 0 && (
                                            <button
                                                type="button"
                                                onClick={toggleAll}
                                                className="text-sm underline text-gray-600 hover:text-gray-900">
                                                {allSelected
                                                    ? 'Clear selection'
                                                    : 'Select all'}
                                            </button>
                                        )}
                                    </div>

                                    {!classId && (
                                        <p className="mt-2 text-sm text-gray-600">
                                            Select a class to see its students.
                                        </p>
                                    )}

                                    {classId && students?.length === 0 && (
                                        <p className="mt-2 text-sm text-gray-600">
                                            No students in this class yet.
                                        </p>
                                    )}

                                    {classId && students?.length > 0 && (
                                        <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                            {students.map(student => (
                                                <label
                                                    key={student.id}
                                                    className="flex items-center p-2 rounded-md border border-gray-200 text-sm">
                                                    <input
                                                        type="checkbox"
                                                        className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                                        checked={selected.includes(
                                                            student.id,
                                                        )}
                                                        onChange={() =>
                                                            toggleStudent(
                                                                student.id,
                                                            )
                                                        }
                                                    />
                                                    <span className="ml-2">
                                                        {student.full_name}
                                                        <span className="ml-1 text-xs text-gray-500">
                                                            {
                                                                student.id_card_number
                                                            }
                                                        </span>
                                                    </span>
                                                </label>
                                            ))}
                                        </div>
                                    )}
                                    <InputError
                                        messages={errors.student_ids}
                                        className="mt-2"
                                    />
                                </div>

                                {selectedStructure && (
                                    <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-800">
                                        Assigning{' '}
                                        <strong>
                                            {selectedStructure.fee_type_name}
                                        </strong>{' '}
                                        of{' '}
                                        <strong>
                                            {money(
                                                selectedStructure.currency,
                                                selectedStructure.amount,
                                            )}
                                        </strong>{' '}
                                        to {selected.length} student(s).
                                    </div>
                                )}

                                <div className="flex justify-end">
                                    <Button disabled={saving}>
                                        {saving ? 'Assigning...' : 'Assign'}
                                    </Button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <h3 className="font-semibold text-lg text-gray-800">
                                Assignments
                            </h3>

                            {isLoadingAssignments && (
                                <p className="mt-4 text-sm text-gray-600">
                                    Loading assignments...
                                </p>
                            )}

                            {assignmentsError && (
                                <p className="mt-4 text-sm text-red-600">
                                    Unable to load assignments.
                                </p>
                            )}

                            {!isLoadingAssignments && !assignmentsError && (
                                <div className="mt-4 overflow-x-auto">
                                    <table className="min-w-full divide-y divide-gray-200 text-sm">
                                        <thead>
                                            <tr className="text-left text-gray-500">
                                                <th className="py-2 pr-4 font-medium">
                                                    Student
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Class
                                                </th>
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
                                                    Status
                                                </th>
                                                <th className="py-2 font-medium">
                                                    Actions
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100">
                                            {assignments?.map(assignment => (
                                                <tr key={assignment.id}>
                                                    <td className="py-3 pr-4 text-gray-900">
                                                        {assignment.student_name}
                                                        <span className="ml-1 text-xs text-gray-500">
                                                            {
                                                                assignment.id_card_number
                                                            }
                                                        </span>
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {assignment.class_name ||
                                                            '—'}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {assignment.fee_type_name ||
                                                            assignment.fee_name}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-600">
                                                        {assignment.academic_year_name ||
                                                            '—'}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-900">
                                                        {money(
                                                            assignment.currency,
                                                            assignment.amount,
                                                        )}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        <span
                                                            className={`inline-flex px-2 py-1 rounded-full text-xs font-medium ${
                                                                assignment.status ===
                                                                'paid'
                                                                    ? 'bg-green-100 text-green-800'
                                                                    : 'bg-amber-100 text-amber-800'
                                                            }`}>
                                                            {assignment.status ===
                                                            'paid'
                                                                ? 'Paid'
                                                                : 'Unpaid'}
                                                        </span>
                                                    </td>
                                                    <td className="py-3">
                                                        {assignment.status ===
                                                        'unpaid' ? (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    remove(
                                                                        assignment,
                                                                    )
                                                                }
                                                                className="text-sm underline text-red-600 hover:text-red-800">
                                                                Remove
                                                            </button>
                                                        ) : (
                                                            <span className="text-sm text-gray-400">
                                                                —
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}

                                            {assignments?.length === 0 && (
                                                <tr>
                                                    <td
                                                        colSpan="7"
                                                        className="py-4 text-gray-600">
                                                        No assignments yet.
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

export default FeesPage
