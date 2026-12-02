@extends('layouts.app')

@section('title', 'PISApp - Editar plan de formación')

@section('page-title', 'Editar plan de formación')


@push('styles')

.plan-form-page .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 22px;
}

.plan-form-page .page-header h2 {
    margin: 0 0 6px 0;
    color: #17233c;
    font-size: 24px;
}

.plan-form-page .page-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.plan-form-page .form-card {
    padding: 24px;
}

.plan-form-page .form-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.plan-form-page .form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.plan-form-page .form-group label {
    color: #374151;
    font-size: 13px;
    font-weight: 700;
}

.plan-form-page .form-group input,
.plan-form-page .form-group select,
.plan-form-page .form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #ffffff;
    color: #1f2937;
    font-size: 14px;
    box-sizing: border-box;
}

.plan-form-page .form-group input:focus,
.plan-form-page .form-group select:focus,
.plan-form-page .form-group textarea:focus {
    outline: none;
    border-color: #64748b;
    box-shadow:
        0 0 0 2px rgba(100, 116, 139, 0.12);
}

.plan-form-page .full-width {
    margin-top: 20px;
}

.plan-form-page .checkbox-group {
    flex-direction: row;
    align-items: center;
    gap: 9px;
}

.plan-form-page .checkbox-group input {
    width: auto;
    margin: 0;
}

.plan-form-page .error-box {
    margin-bottom: 22px;
    padding: 14px 16px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: #fef2f2;
    color: #991b1b;
    font-size: 14px;
}

.plan-form-page .error-box strong {
    display: block;
    margin-bottom: 7px;
}

.plan-form-page .error-box ul {
    margin: 0;
    padding-left: 20px;
}

.plan-form-page .form-note {
    margin-bottom: 22px;
    padding: 12px 14px;
    border-radius: 8px;
    background: #f8fafc;
    color: #64748b;
    font-size: 13px;
    line-height: 1.5;
}

.plan-form-page .plan-code {
    color: #17233c;
    font-weight: 700;
}

.plan-form-page .courses-section {
    margin-top: 30px;
    padding-top: 25px;
    border-top: 1px solid #e5e7eb;
}

.plan-form-page .courses-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 18px;
}

.plan-form-page .courses-header h3 {
    margin: 0 0 5px 0;
    color: #17233c;
    font-size: 18px;
}

.plan-form-page .courses-header p {
    margin: 0;
    color: #6b7280;
    font-size: 13px;
    line-height: 1.5;
}

.plan-form-page .courses-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.plan-form-page .course-row {
    padding: 18px;
    border: 1px solid #e5e7eb;
    border-radius: 9px;
    background: #f8fafc;
}

.plan-form-page .course-row-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 16px;
}

.plan-form-page .course-row-header strong {
    color: #17233c;
    font-size: 14px;
}

.plan-form-page .remove-course {
    padding: 6px 9px;
    border: 1px solid #fecaca;
    border-radius: 7px;
    background: #ffffff;
    color: #991b1b;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.plan-form-page .remove-course:hover {
    background: #fef2f2;
}

.plan-form-page .course-grid {
    display: grid;
    grid-template-columns:
        minmax(260px, 2fr)
        minmax(90px, 0.6fr)
        minmax(130px, 0.8fr)
        minmax(140px, 0.9fr)
        minmax(120px, 0.8fr);
    gap: 14px;
    align-items: end;
}

.plan-form-page .course-select-group {
    min-width: 0;
}

.plan-form-page .course-required {
    grid-column: 1 / -1;
    padding-top: 2px;
}

.plan-form-page .form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 28px;
    padding-top: 20px;
    border-top: 1px solid #e5e7eb;
}

@media (max-width: 1150px) {
    .plan-form-page .course-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .plan-form-page .course-select-group {
        grid-column: 1 / -1;
    }
}

@media (max-width: 850px) {
    .plan-form-page .form-grid,
    .plan-form-page .course-grid {
        grid-template-columns: 1fr;
    }

    .plan-form-page .page-header,
    .plan-form-page .courses-header {
        flex-direction: column;
    }

    .plan-form-page .course-select-group,
    .plan-form-page .course-required {
        grid-column: auto;
    }

    .plan-form-page .form-actions {
        flex-direction: column-reverse;
    }

    .plan-form-page .form-actions .btn {
        width: 100%;
        box-sizing: border-box;
        text-align: center;
    }
}

@endpush


@section('content')

<div class="plan-form-page">

    <div class="page-header">

        <div>

            <h2>
                Editar plan de formación
            </h2>

            <p>
                Modifica la configuración y los cursos
                que integran el plan.
            </p>

        </div>


        <a
            href="{{ route('planes-formacion.show', $plan) }}"
            class="btn btn-secondary"
        >
            Volver al plan
        </a>

    </div>


    <div class="card form-card">

        <div class="form-note">

            Estás editando el plan

            <span class="plan-code">
                {{ $plan->codigo }}
            </span>.

            Los campos marcados con
            <strong>*</strong>
            son obligatorios.

        </div>


        <form
            method="POST"
            action="{{ route('planes-formacion.update', $plan) }}"
        >

            @csrf
            @method('PUT')


            @include('planes-formacion._form')


            <div class="form-actions">

                <a
                    href="{{ route('planes-formacion.show', $plan) }}"
                    class="btn btn-secondary"
                >
                    Cancelar
                </a>


                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Guardar cambios
                </button>

            </div>

        </form>

    </div>

</div>

@endsection