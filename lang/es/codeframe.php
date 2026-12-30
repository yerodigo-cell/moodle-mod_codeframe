<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Spanish strings for mod_codeframe.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['already_completed']               = 'La actividad ya había sido marcada como completada.';
$string['aspectratio']                     = 'Formato (Relación de aspecto)';
$string['aspectratio_16_9']                = 'Panorámico (16:9)';
$string['aspectratio_1_1']                 = 'Cuadrado (1:1)';
$string['aspectratio_3_4']                 = 'Retrato (3:4)';
$string['aspectratio_4_3']                 = 'Clásico (4:3)';
$string['aspectratio_9_16']                = 'Vertical / Móvil (9:16)';
$string['aspectratio_auto']                = 'Automático (Adaptar al contenido y ocultar marco)';
$string['aspectratio_help']                = 'Selecciona el formato para el contenido incrustado. Esto controla la altura del contenedor. Panorámico es el valor por defecto y se ajusta a la mayoría de presentaciones. Cuadrado es útil para contenidos altos o diseños verticales.';
$string['codeframe:addinstance']           = 'Añadir una nueva actividad Codeframe';
$string['codeframe:view']                  = 'Ver actividad Codeframe';
$string['codeframe:viewreport']            = 'Ver reporte de progreso de Codeframe';
$string['completed']                       = 'Completado';
$string['completioncomplete']              = 'Requerir finalización del iframe';
$string['completioncomplete_help']         = 'Si está habilitado, el estudiante debe completar la actividad interactiva (el iframe debe enviar el mensaje "codeframe_completed" o confirmar mediante el enlace de finalización) para marcar esta actividad de Moodle como completada.';
$string['completioninfo']                  = '&#128274; <strong>Rastreo de finalización:</strong> Esta actividad se marcará como completada automáticamente cuando el estudiante <em>vea la página</em> Y el <em>contenido incrustado envíe la señal de finalización</em>. Ambas condiciones ya están pre-habilitadas abajo en la sección de "Finalización de actividad".<br><br><strong>Nota para creadores de contenido:</strong> Para que la calificación automática funcione, tu presentación interactiva o paquete HTML debe ejecutar el siguiente código JavaScript cuando consideres que el estudiante finalizó:<br><code>&lt;script&gt;window.parent.postMessage(\'codeframe_completed\', \'*\');&lt;/script&gt;</code><br><br><em>Si vas a pegar este código dentro de una presentación de <strong>Genially</strong> (usando la opción Insertar &gt; Otros), usa esta versión alterna para evitar que Genially bloquee el mensaje:</em><br><code>&lt;script&gt;window.top.postMessage(\'codeframe_completed\', \'*\');&lt;/script&gt;</code><br><br><strong>Para Canva, Google Slides o similares (Sin código):</strong> Agrega un hipervínculo en tu última diapositiva o botón apuntando a la URL de abajo (una vez guardes la actividad y vuelvas a editar sus ajustes, también podrás copiar un enlace único firmado exclusivo para esta actividad):<br><code>{$a}/mod/codeframe/finish.php</code>';
$string['completioninfo_unique']           = '&#128274; <strong>Rastreo de finalización:</strong> Esta actividad se marcará como completada automáticamente cuando el estudiante <em>vea la página</em> Y el <em>contenido incrustado envíe la señal de finalización</em>.<br><br><strong>Nota para creadores de contenido (HTML5):</strong> Ejecuta este código JavaScript al finalizar:<br><code>&lt;script&gt;window.parent.postMessage(\'codeframe_completed\', \'*\');&lt;/script&gt;</code><br><br><em>Para <strong>Genially</strong> (Insertar &gt; Otros):</em><br><code>&lt;script&gt;window.top.postMessage(\'codeframe_completed\', \'*\');&lt;/script&gt;</code><br><br><strong>Para Canva, Google Slides o similares (Sin código):</strong> Agrega un hipervínculo en tu última diapositiva o botón apuntando a esta URL única firmada para esta actividad (los enlaces anteriores <code>/mod/codeframe/finish.php</code> siguen siendo compatibles mediante confirmación en el visor):<br><code>{$a}</code>';
$string['done']                            = 'Hecho:';
$string['duration']                        = 'Duración';
$string['embedcode']                       = 'URL de la presentación / Código';
$string['embedcode_help']                  = 'Pega la URL directa del contenido interactivo (ej. https://ejemplo.com/slide). El plugin generará automáticamente el código iframe. También puedes pegar el código iframe directamente.';
$string['error_completion_not_enabled']    = 'El rastreo de finalización no está habilitado para esta actividad.';
$string['error_invalid_url']               = 'Por favor, introduce una URL externa HTTP o HTTPS válida (o un código iframe válido).';
$string['error_url_or_files']              = 'Debes proporcionar una URL o subir archivos de presentación HTML5.';
$string['eventcoursemoduleviewed']         = 'Codeframe visto';
$string['eventreportviewed']               = 'Reporte de progreso de Codeframe visto';
$string['finish_btn_close']                = 'Volver al curso';
$string['finish_close_auto']               = 'Esta pestaña debería cerrarse automáticamente.';
$string['finish_confirm_btn']              = 'Confirmar finalización';
$string['finish_confirm_desc']             = 'Confirma que has terminado esta presentación para guardar tu progreso en Moodle.';
$string['finish_confirm_title']            = '¿Finalizar actividad?';
$string['finish_error_desc']               = 'La actividad ya fue procesada o la sesión expiró.';
$string['finish_error_title']              = 'Atención';
$string['finish_success_desc']             = 'Tu progreso se ha guardado en Moodle.';
$string['finish_success_title']            = '¡Actividad completada exitosamente!';
$string['finished']                        = 'Finalizado';
$string['fullscreen']                      = 'Pantalla completa';
$string['inprogress']                      = 'En progreso';
$string['modulename']                      = 'Codeframe';
$string['modulename_help']                 = 'El módulo de actividad Codeframe permite a los profesores incrustar contenido externo, como presentaciones interactivas, mediante un iframe y rastrear automáticamente la finalización a través de window postMessages.';
$string['modulenameplural']                = 'Actividades Codeframe';
$string['nohtmlfile']              = 'Error: No se encontró ningún archivo HTML (como index.html) en los archivos subidos. Por favor, asegúrate de que haya un archivo HTML en la raíz de la carpeta subida.';
$string['nostudents']                      = 'No hay estudiantes matriculados en este curso.';
$string['notcompleted']                    = 'No completado';
$string['notstarted']                      = 'No comenzado';
$string['pluginadministration']            = 'Administración de Codeframe';
$string['pluginname']                      = 'Codeframe';
$string['privacy:metadata:codeframe_completion'] = 'Información sobre la finalización de las actividades interactivas por parte de los estudiantes.';
$string['privacy:metadata:codeframe_completion:time_spent'] = 'El tiempo total (en segundos) dedicado antes de completar la actividad.';
$string['privacy:metadata:codeframe_completion:timecompleted'] = 'La marca de tiempo exacta en que el usuario completó la actividad.';
$string['privacy:metadata:codeframe_completion:userid'] = 'El ID del usuario que completó la actividad.';
$string['privacy:metadata:codeframe_time'] = 'Información sobre el tiempo invertido por el estudiante en la actividad interactiva.';
$string['privacy:metadata:codeframe_time:last_ping'] = 'La marca de tiempo del último aviso de actividad del usuario.';
$string['privacy:metadata:codeframe_time:last_session_duration'] = 'El tiempo invertido en la última sesión.';
$string['privacy:metadata:codeframe_time:time_started'] = 'La marca de tiempo en que el usuario inició por primera vez la actividad.';
$string['privacy:metadata:codeframe_time:total_duration'] = 'El tiempo total (en segundos) que el usuario dedicó a la actividad.';
$string['privacy:metadata:codeframe_time:userid'] = 'El ID del usuario que dedicó tiempo a la actividad.';
$string['progressreport']                  = 'Reporte de Progreso';
$string['resetprogress']                   = 'Eliminar todos los datos de finalización y tiempo de Codeframe';
$string['started']                         = 'Comenzado';
$string['status']                          = 'Estado';
$string['student']                         = 'Estudiante';
$string['success_completed']               = 'Actividad marcada como completada exitosamente.';
$string['timecompleted']                   = 'Fecha de finalización';
$string['timetocomplete']                  = 'Tiempo total de completitud';
$string['todo']                            = 'Por hacer:';
$string['uploadfiles']                     = 'O subir paquete HTML5';
$string['uploadfiles_help']                = 'Sube los archivos de tu contenido HTML5 (HTML, imágenes, JS, CSS, audio, etc.) o un archivo .zip. Si subes un .zip, haz clic sobre él después de subirlo y selecciona "Descomprimir" para extraer los archivos. El archivo principal debe llamarse "index.html" (u otro archivo .html) en el nivel raíz.';
