<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\{FromCollection,ShouldAutoSize,WithEvents,WithHeadings,WithMapping,WithStyles};
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithEvents
{
    public function __construct(private string $type, private Collection $records, private array $period) {}
    public function collection(): Collection { return $this->records; }
    public function headings(): array { return match ($this->type) { 'inventario' => ['Código','Producto','Categoría','Stock','Estado'], 'gastos' => ['Concepto','Fecha','Monto','Método','Estado'], 'nominas' => ['Número','Período','Pago','Total','Estado'], default => ['Número','Fecha', $this->type === 'compras' ? 'Proveedor' : 'Cliente', 'Total','Estado'] }; }
    public function map($row): array { $clean = fn ($value) => is_string($value) && preg_match('/^[=+\-@]/', $value) ? "'".$value : $value; return match ($this->type) { 'inventario' => [$clean($row->codigo),$clean($row->nombre),$clean($row->categoria?->nombre),$row->stock_actual.' '.$row->unidad_medida,$row->estado ? 'Activo' : 'Inactivo'], 'gastos' => [$clean($row->concepto),$row->fecha?->format('d/m/Y'),(float)$row->monto,$clean(ucfirst($row->metodo_pago)),$clean(ucfirst($row->estado))], 'nominas' => [$clean($row->numero_nomina),$row->periodo_inicio?->format('d/m/Y').' - '.$row->periodo_fin?->format('d/m/Y'),$row->fecha_pago?->format('d/m/Y') ?: 'Pendiente',(float)$row->total_pagar,$clean(ucfirst($row->estado))], default => [$clean($this->type === 'compras' ? $row->numero_compra : $row->numero_venta),$row->fecha?->format('d/m/Y H:i'),$clean($this->type === 'compras' ? $row->proveedor?->nombre_comercial : ($row->nombre_cliente ?: 'Venta rápida')),(float)$row->total,$clean(ucfirst($row->estado))] }; }
    public function styles(Worksheet $sheet): array { return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E3A8A']]]]; }
    public function registerEvents(): array { return [AfterSheet::class => function (AfterSheet $event): void { $sheet = $event->sheet->getDelegate(); $row = $this->records->count() + 2; $sheet->setCellValue('A'.$row, 'Total de registros'); $sheet->setCellValue('B'.$row, $this->records->count()); $sheet->getStyle('A'.$row.':E'.$row)->getFont()->setBold(true); if ($this->type !== 'inventario') { $column = $this->type === 'gastos' ? 'C' : 'D'; $total = $this->records->sum(fn ($item) => (float) ($this->type === 'gastos' ? $item->monto : ($this->type === 'nominas' ? $item->total_pagar : $item->total))); $sheet->setCellValue($column.$row, $total); $sheet->getStyle($column.$row)->getNumberFormat()->setFormatCode('"L" #,##0.00'); } }]; }
}
