@extends('layouts.app')

@section('title', 'PISApp - Editar curso')

@section('page-title', 'Editar curso')


@push('styles')

.curso-form-page .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 22px;
}

.curso-form-page .page-header h2 {
    margin: 0 0 6px 0;
    color: #17233c;
    font-size: 24px;
}

.curso-form-page .page-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.curso-form-page .form-card {
    padding: 24px;
}

.curso-form-page .form-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.curso-form-page .form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.curso-form-page .form-group label {
    color: #374151;
    font-size: 13px;
    font-weight: 700;
}

.curso-form-page .form-group input,
.curso-form-page .form-group select,
.curso-form-page .form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #ffffff;
    color: #1f2937;
    font-size: 14px;
    box-sizing: border-box;
}

.curso-form-page .form-group input:focus,
.curso-form-page .form-group select:focus,
.curso-form-page .form-group textarea:focus {
    outline: none;
    border-color: #64748b;
    box-shadow:
        0 0 0 2px rgba(100, 116, 139, 0.12);
}

.curso-form-page .full-width {
    margin-top: 20px;
}

.curso-form-page .checkbox-group {
    flex-direction: row;
    align-items: center;
    gap: 10px;
    margin-top: 20px;
    padding: 14px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #f8fafc;
}

.curso-form-page .checkbox-group input {
    width: auto;
    margin: 0;
}

.curso-form-page .checkbox-group label {
    margin: 0;
    cursor: pointer;
}

.curso-form-page .error-box {
    margin-bottom: 22px;
    padding: 14px 16px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: #fef2f2;
    color: #991b1b;
    font-size: 14px;
}

.curso-form-page .error-box strong {
    display: block;
    margin-bottom: 7px;
}

.curso-form-page .error-box ul {
    margin: 0;
    padding-left: 20px;
}

.curso-form-page .form-note {
    margin-bottom: 22px;
    padding: 12px 14px;
    border-radius: 8px;
    background: #f8fafc;
    color: #64748b;
    font-size: 13px;
    line-height: 1.5;
}

.curso-form-page .course-code {
    font-weight: 700;
    color: #17233c;
}

.curso-form-page .form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 26px;
    padding-top: 20px;
    border-top: 1px solid #e5e7eb;
}

@media (max-width: 850px) {
    .curso-form-page .form-grid {
        grid-template-columns: 1fr;
    }

    .curso-form-page .page-header {
        flex-direction: column;
    }

    .curso-form-page .form-actions {
        flex-direction: column-reverse;
    }

    .curso-form-page .form-actions .btn {
        width: 100%;
        text-align: center;
    }
}

@endpush


@section('content')

<div class="curso-form-page">

    <div class="page-header">

        <div>

            <h2>
                Editar curso
            </h2>

            <p>
                Modifica la información académica y administrativa
                del curso.
            </p>

        </div>


        <a
            href="{{ route('cursos.show', $curso) }}"
            class="btn btn-secondary"
        >
            Volver al curso
        </a>

    </div>


    <div class="card form-card">

        <div class="form-note">

            Estás editando el curso

            <span class="course-code">
                {{ $curso->codigo }}
            </span>.

            Los campos marcados con
            <strong>*</strong>
            son obligatorios.

        </div>


        <form
            method="POST"
            action="{{ route('cursos.update', $curso) }}"
        >

            @csrf
            @method('PUT')


            @include('cursos._form')


            <div class="form-actions">

                <a
                    href="{{ route('cursos.show', $curso) }}"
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