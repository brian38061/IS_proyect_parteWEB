<?php
declare(strict_types=1);
namespace DevShark\Controllers\Reportes;
use DevShark\Controllers\ModuleController;
use DevShark\Models\Reportes\ReporteModel;
use DevShark\Utils\Input;
final class ReporteController extends ModuleController
{
    public function index(): void { $this->listing('reportes', new ReporteModel()); }

    public function csv(): void
    {
        if (is_preview()) {
            abort_page(409, 'Reporte no disponible en vista previa', 'Los reportes se generan a partir de los movimientos guardados en MySQL.');
        }
        $filters = Input::filters(['OPEN', 'CLOSED']);
        $rows = (new ReporteModel())->export($filters);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="devshark-movimientos-' . date('Ymd') . '.csv"');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Placa', 'Propietario', 'Caseta entrada', 'Entrada (Ciudad de México)', 'Caseta salida', 'Salida (Ciudad de México)', 'Estado'], ',', '"', '');
        while ($row = $rows->fetch()) {
            $values = [$row['plate'], $row['full_name'], $row['entry_point'], display_date($row['occurred_at']),
                $row['exit_point'], display_date($row['exited_at']), status_label($row['status'])];
            $values = array_map(static function ($value): string {
                $text = (string)($value ?? '');
                return preg_match('/^[\s]*[=+\-@\t\r\n]/u', $text) ? "'" . $text : $text;
            }, $values);
            fputcsv($output, $values, ',', '"', '');
        }
        fclose($output);
    }
}
