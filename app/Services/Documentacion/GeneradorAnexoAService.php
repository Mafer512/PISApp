<?php

namespace App\Services\Documentacion;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class GeneradorAnexoAService
{
    /**
     * Genera un documento Word editable.
     *
     * - Recupera los datos del grupo y curso recibidos.
     * - Incluye los participantes inscritos.
     * - Consulta la duración según modalidad y curso.
     * - No utiliza horarios simulados.
     * - No guarda datos en MariaDB.
     * - No genera folios ni firmas oficiales.
     */
    public function generar(
        Grupo $grupo,
        CursoProgramado $cursoProgramado,
        Collection $participantes
    ): string {
        /*
        |--------------------------------------------------------------------------
        | Validaciones iniciales
        |--------------------------------------------------------------------------
        */

        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException(
                'La extensión ZIP de PHP no está habilitada.'
            );
        }

        if (
            (int) $cursoProgramado->grupo_id !==
            (int) $grupo->id
        ) {
            throw new RuntimeException(
                'El curso no pertenece al grupo seleccionado.'
            );
        }

        if ($participantes->isEmpty()) {
            throw new RuntimeException(
                'No hay participantes para generar el Anexo A.'
            );
        }

        $cursoProgramado->loadMissing('curso');

        /*
        |--------------------------------------------------------------------------
        | Información del curso
        |--------------------------------------------------------------------------
        */

        $nombreCurso = $cursoProgramado->curso?->nombre
            ?? 'Curso sin nombre';

        $modalidadId = (int) $grupo->modalidad_capacitacion_id;

        $modalidadTexto = match ($modalidadId) {
            1 => 'Inicial',
            2 => 'Recurrente',
            default => 'Pendiente de identificar',
        };

        /*
        |--------------------------------------------------------------------------
        | Obtener duración por modalidad
        |--------------------------------------------------------------------------
        |
        | Las duraciones están guardadas en minutos.
        |
        | Ejemplos:
        | Tronco Común recurrente: 510 minutos = 08:30.
        | Guardia recurrente:      620 minutos = 10:20.
        |
        | Si no existe duración, no se inventa.
        |
        */

        $duracionMinutos = config(
            'duraciones_capacitacion.modalidades.'
            . $modalidadId
            . '.'
            . (int) $cursoProgramado->curso_id
        );

        $duracionTexto = 'Pendiente de confirmar';

        if (
            is_numeric($duracionMinutos) &&
            (int) $duracionMinutos > 0
        ) {
            $duracionTexto = $this->formatearDuracion(
                (int) $duracionMinutos
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Construir relación de participantes
        |--------------------------------------------------------------------------
        */

        $filas = $this->fila([
            'No.',
            'Nombre completo',
            'Matrícula GN',
            'CURP',
        ], true);

        foreach ($participantes->values() as $indice => $persona) {

            $nombre = trim(
                implode(' ', array_filter([
                    $persona->nombres ?? null,
                    $persona->apellido_paterno ?? null,
                    $persona->apellido_materno ?? null,
                ], static function ($valor) {
                    return $valor !== null &&
                        trim((string) $valor) !== '';
                }))
            );

            if ($nombre === '') {
                $nombre = 'SIN NOMBRE REGISTRADO';
            }

            $filas .= $this->fila([
                (string) ($indice + 1),
                $nombre,
                $persona->matricula_gn ?? 'Pendiente',
                $persona->curp ?? 'Pendiente',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Encabezado
        |--------------------------------------------------------------------------
        */

        $titulo = $this->parrafo(
            'ANEXO A',
            true,
            'center',
            30
        );

        $subtitulo = $this->parrafo(
            'RELACIÓN PRELIMINAR DE PARTICIPANTES',
            true,
            'center',
            24
        );

        $advertencia = $this->parrafo(
            'BORRADOR PARA REVISIÓN — NO AUTORIZADO',
            true,
            'center',
            18
        );

        /*
        |--------------------------------------------------------------------------
        | Datos generales
        |--------------------------------------------------------------------------
        */

        $datos = implode('', [

            $this->parrafo(
                'Código del grupo: ' . $grupo->codigo,
                true
            ),

            $this->parrafo(
                'Curso: ' . $nombreCurso
            ),

            $this->parrafo(
                'Modalidad de capacitación: ' . $modalidadTexto
            ),

            $this->parrafo(
                'Duración del curso: ' . $duracionTexto
            ),

            $this->parrafo(
                'Fecha de inicio: ' .
                $this->fecha($cursoProgramado->fecha_inicio)
            ),

            $this->parrafo(
                'Fecha de término: ' .
                $this->fecha($cursoProgramado->fecha_fin)
            ),

            $this->parrafo(
                'Lugar: ' . (
                    $cursoProgramado->lugar
                    ?: $grupo->lugar
                    ?: 'Pendiente de confirmar'
                )
            ),

            $this->parrafo(
                'Número de participantes: ' .
                $participantes->count()
            ),

            $this->parrafo(
                'Horario de capacitación: Pendiente de confirmación.'
            ),

            $this->parrafo(
                'Instructor: Pendiente de confirmar.'
            ),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Tabla de participantes
        |--------------------------------------------------------------------------
        */

        $tabla = '
            <w:tbl>
                <w:tblPr>
                    <w:tblW w:w="14500" w:type="dxa"/>
                    <w:tblBorders>
                        <w:top w:val="single" w:sz="6"/>
                        <w:left w:val="single" w:sz="6"/>
                        <w:bottom w:val="single" w:sz="6"/>
                        <w:right w:val="single" w:sz="6"/>
                        <w:insideH w:val="single" w:sz="4"/>
                        <w:insideV w:val="single" w:sz="4"/>
                    </w:tblBorders>
                </w:tblPr>

                <w:tblGrid>
                    <w:gridCol w:w="700"/>
                    <w:gridCol w:w="6000"/>
                    <w:gridCol w:w="2700"/>
                    <w:gridCol w:w="5100"/>
                </w:tblGrid>

                ' . $filas . '

            </w:tbl>
        ';

        /*
        |--------------------------------------------------------------------------
        | Nota administrativa
        |--------------------------------------------------------------------------
        */

        $nota = $this->parrafo(
            'Documento preliminar generado con información ' .
            'registrada en PISApp. La duración corresponde ' .
            'a la configuración de capacitación proporcionada ' .
            'para la modalidad indicada. Antes de emitir la ' .
            'versión oficial deben verificarse los datos, ' .
            'la vigencia del programa, los horarios, los ' .
            'instructores y las autorizaciones correspondientes.'
        );

        /*
        |--------------------------------------------------------------------------
        | Documento XML de Word
        |--------------------------------------------------------------------------
        */

        $documento =
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/'
            . 'wordprocessingml/2006/main">'
            . '<w:body>'
            . $titulo
            . $subtitulo
            . $advertencia
            . $datos
            . $tabla
            . $nota
            . '<w:sectPr>'
            . '<w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/>'
            . '<w:pgMar w:top="850" w:right="850" '
            . 'w:bottom="850" w:left="850" '
            . 'w:header="400" w:footer="400" w:gutter="0"/>'
            . '</w:sectPr>'
            . '</w:body>'
            . '</w:document>';

        /*
        |--------------------------------------------------------------------------
        | Estructura interna DOCX
        |--------------------------------------------------------------------------
        */

        $tipos = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>
XML;

        $relaciones = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;

        /*
        |--------------------------------------------------------------------------
        | Crear archivo Word temporal
        |--------------------------------------------------------------------------
        */

        $temporal = tempnam(
            sys_get_temp_dir(),
            'pisapp_anexo_'
        );

        if ($temporal === false) {
            throw new RuntimeException(
                'No se pudo crear el archivo temporal.'
            );
        }

        $zip = new ZipArchive();

        try {

            $resultado = $zip->open(
                $temporal,
                ZipArchive::CREATE | ZipArchive::OVERWRITE
            );

            if ($resultado !== true) {
                throw new RuntimeException(
                    'No se pudo preparar el documento Word.'
                );
            }

            $agregado = $zip->addFromString(
                '[Content_Types].xml',
                $tipos
            );

            $agregado = $zip->addFromString(
                '_rels/.rels',
                $relaciones
            ) && $agregado;

            $agregado = $zip->addFromString(
                'word/document.xml',
                $documento
            ) && $agregado;

            $cerrado = $zip->close();

            if (!$agregado || !$cerrado) {
                throw new RuntimeException(
                    'No se pudo completar el documento Word.'
                );
            }

            $contenido = file_get_contents($temporal);

            if (
                $contenido === false ||
                $contenido === ''
            ) {
                throw new RuntimeException(
                    'El documento generado está vacío.'
                );
            }

            return $contenido;

        } finally {

            if (is_file($temporal)) {
                @unlink($temporal);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Funciones auxiliares
    |--------------------------------------------------------------------------
    */

    private function fecha($valor): string
    {
        if (!$valor) {
            return 'Pendiente de confirmar';
        }

        return Carbon::parse($valor)->format('d/m/Y');
    }

    private function formatearDuracion(int $minutos): string
    {
        return sprintf(
            '%02d:%02d horas',
            intdiv($minutos, 60),
            $minutos % 60
        );
    }

    private function limpiar($texto): string
    {
        $texto = (string) $texto;

        $texto = preg_replace(
            '/[\x00-\x08\x0B\x0C\x0E-\x1F]/u',
            '',
            $texto
        ) ?? $texto;

        return htmlspecialchars(
            $texto,
            ENT_QUOTES | ENT_XML1,
            'UTF-8'
        );
    }

    private function parrafo(
        string $texto,
        bool $negritas = false,
        string $alineacion = 'left',
        int $tamano = 20
    ): string {
        $texto = $this->limpiar($texto);

        $bold = $negritas ? '<w:b/>' : '';

        return '<w:p>'
            . '<w:pPr>'
            . '<w:jc w:val="' . $alineacion . '"/>'
            . '<w:spacing w:after="140"/>'
            . '</w:pPr>'
            . '<w:r>'
            . '<w:rPr>'
            . $bold
            . '<w:sz w:val="' . $tamano . '"/>'
            . '</w:rPr>'
            . '<w:t xml:space="preserve">'
            . $texto
            . '</w:t>'
            . '</w:r>'
            . '</w:p>';
    }

    private function fila(
        array $valores,
        bool $encabezado = false
    ): string {
        $xml = '<w:tr>';

        if ($encabezado) {
            $xml .=
                '<w:trPr><w:tblHeader w:val="true"/></w:trPr>';
        }

        foreach ($valores as $valor) {

            $texto = $valor === null ||
                trim((string) $valor) === ''
                    ? 'Pendiente'
                    : (string) $valor;

            $xml .= '<w:tc>'
                . '<w:tcPr>'
                . '<w:tcW w:w="0" w:type="auto"/>'
                . '<w:vAlign w:val="center"/>'
                . '</w:tcPr>'
                . $this->parrafo(
                    $texto,
                    $encabezado,
                    'left',
                    18
                )
                . '</w:tc>';
        }

        return $xml . '</w:tr>';
    }
}
