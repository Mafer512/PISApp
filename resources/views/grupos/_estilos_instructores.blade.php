<style>
.instructores-modulo {
    max-width: 1400px;
    margin: 0 auto;
}

.instructores-modulo .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 24px;
}

.instructores-modulo .page-header h2 {
    margin: 0 0 6px;
    color: #17233c;
}

.instructores-modulo .page-header p {
    margin: 0;
    color: #6b7280;
}

.instructores-modulo .card {
    padding: 22px;
    margin-bottom: 22px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    background: #ffffff;
}

.instructores-modulo .info-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.instructores-modulo .info-item {
    padding: 14px;
    border-radius: 8px;
    background: #f8fafc;
}

.instructores-modulo .info-label {
    display: block;
    margin-bottom: 5px;
    color: #6b7280;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.instructores-modulo .info-value {
    color: #17233c;
    font-size: 14px;
    font-weight: 700;
}

.instructores-modulo .progress-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-top: 20px;
}

.instructores-modulo .progress-wrap {
    padding: 14px;
    border-radius: 8px;
    background: #f8fafc;
}

.instructores-modulo .progress-text {
    margin-bottom: 8px;
    color: #374151;
    font-size: 14px;
    font-weight: 700;
}

.instructores-modulo .progress {
    width: 100%;
    height: 12px;
    overflow: hidden;
    border-radius: 999px;
    background: #e5e7eb;
}

.instructores-modulo .progress-bar {
    height: 100%;
    background: #17233c;
}

.instructores-modulo .progress-bar.success {
    background: #166534;
}

.instructores-modulo .table-wrap {
    width: 100%;
    overflow-x: auto;
}

.instructores-modulo table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

.instructores-modulo th {
    padding: 12px;
    border-bottom: 1px solid #d1d5db;
    color: #374151;
    font-size: 12px;
    text-align: left;
    text-transform: uppercase;
}

.instructores-modulo td {
    padding: 14px 12px;
    border-bottom: 1px solid #eef0f3;
    color: #374151;
    font-size: 14px;
    vertical-align: top;
}

.instructores-modulo .curso-nombre {
    min-width: 190px;
    color: #17233c;
    font-weight: 700;
}

.instructores-modulo .fecha-rango {
    min-width: 145px;
    white-space: nowrap;
}

.instructores-modulo .horario-cell {
    min-width: 330px;
}

.instructores-modulo .instructor-cell {
    min-width: 300px;
}

.instructores-modulo .duracion-curso {
    margin-top: 10px;
    padding: 9px;
    border-radius: 7px;
    background: #f0fdf4;
    color: #166534;
    font-size: 12px;
    font-weight: 600;
}

.instructores-modulo .duracion-pendiente {
    margin-top: 10px;
    color: #92400e;
    font-size: 12px;
}

.instructores-modulo .schedule-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.instructores-modulo .schedule-day {
    display: grid;
    grid-template-columns: 105px 1fr 1fr;
    align-items: center;
    gap: 8px;
    padding: 9px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #f8fafc;
}

.instructores-modulo .schedule-date {
    color: #374151;
    font-size: 12px;
    font-weight: 700;
}

.instructores-modulo .time-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.instructores-modulo .time-group label {
    color: #6b7280;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
}

.instructores-modulo input[type="time"] {
    width: 100%;
    box-sizing: border-box;
    padding: 8px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #ffffff;
    color: #1f2937;
}

.instructores-modulo .schedule-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 2px;
}

.instructores-modulo .schedule-status {
    margin-bottom: 8px;
    color: #166534;
    font-size: 12px;
    font-weight: 700;
}

.instructores-modulo .schedule-warning {
    margin-top: 8px;
    padding: 10px;
    border-radius: 7px;
    background: #fffbeb;
    color: #92400e;
    font-size: 12px;
    line-height: 1.5;
}

.instructores-modulo .schedule-proposal {
    padding: 10px;
    border-radius: 7px;
    background: #eff6ff;
    color: #1e40af;
    font-size: 12px;
    line-height: 1.5;
}

.instructores-modulo .assigned {
    margin-bottom: 8px;
    color: #166534;
    font-size: 13px;
    font-weight: 700;
}

.instructores-modulo .no-instructor {
    color: #92400e;
    font-size: 13px;
    font-weight: 600;
}

.instructores-modulo .waiting-schedule {
    display: inline-block;
    padding: 8px 10px;
    border-radius: 7px;
    background: #fef3c7;
    color: #92400e;
    font-size: 12px;
    font-weight: 700;
}

.instructores-modulo .instructor-form {
    display: flex;
    align-items: center;
    gap: 8px;
}

.instructores-modulo select {
    min-width: 220px;
    padding: 9px 10px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #ffffff;
    color: #1f2937;
}

.instructores-modulo .btn {
    display: inline-block;
    padding: 9px 14px;
    border: 0;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.instructores-modulo .btn-primary {
    background: #17233c;
    color: #ffffff;
}

.instructores-modulo .btn-secondary {
    background: #e5e7eb;
    color: #374151;
}

.instructores-modulo .btn-success {
    background: #166534;
    color: #ffffff;
}

.instructores-modulo .btn-warning {
    background: #d97706;
    color: #ffffff;
}

.instructores-modulo .actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
}

.instructores-modulo .success-box {
    margin-bottom: 20px;
    padding: 14px 16px;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    background: #f0fdf4;
    color: #166534;
}

.instructores-modulo .warning-box {
    margin-bottom: 20px;
    padding: 14px 16px;
    border: 1px solid #fde68a;
    border-radius: 8px;
    background: #fffbeb;
    color: #92400e;
}

.instructores-modulo .error-box {
    margin-bottom: 20px;
    padding: 14px 16px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: #fef2f2;
    color: #991b1b;
}

.instructores-modulo .error-box ul {
    margin: 8px 0 0 20px;
    padding: 0;
}

.instructores-modulo .help-box {
    margin-bottom: 20px;
    padding: 14px 16px;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    background: #eff6ff;
    color: #1e40af;
    font-size: 13px;
    line-height: 1.55;
}

/*
 * NUEVO:
 * Mostrar instructores registrados sin confundirlos
 * con aquellos habilitados para recibir asignaciones.
 */
.instructores-modulo .registered-instructors {
    margin-bottom: 14px;
    padding: 12px;
    border: 1px solid #dbeafe;
    border-radius: 8px;
    background: #f8fbff;
}

.instructores-modulo .registered-title {
    margin-bottom: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #17233c;
}

.instructores-modulo .registered-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 0;
    border-top: 1px solid #e5e7eb;
    font-size: 13px;
}

.instructores-modulo .registered-item:first-of-type {
    border-top: 0;
}

.instructores-modulo .registered-name {
    color: #17233c;
    font-weight: 600;
}

.instructores-modulo .registered-label {
    padding: 4px 7px;
    border-radius: 6px;
    background: #e0e7ff;
    color: #3730a3;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.instructores-modulo .registered-label.available {
    background: #dcfce7;
    color: #166534;
}

.instructores-modulo .registered-description {
    margin-top: 7px;
    color: #64748b;
    font-size: 11px;
    line-height: 1.5;
}

@media (max-width: 900px) {
    .instructores-modulo .info-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .instructores-modulo .progress-grid {
        grid-template-columns: 1fr;
    }

    .instructores-modulo .instructor-form {
        flex-direction: column;
        align-items: stretch;
    }

    .instructores-modulo select {
        min-width: 0;
        width: 100%;
    }

    .instructores-modulo .schedule-day {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .instructores-modulo .info-grid {
        grid-template-columns: 1fr;
    }

    .instructores-modulo .page-header {
        flex-direction: column;
    }

    .instructores-modulo .actions {
        flex-direction: column;
        align-items: stretch;
    }

    .instructores-modulo .actions .btn {
        text-align: center;
    }

    .instructores-modulo .registered-item {
        flex-wrap: wrap;
    }
}
</style>
