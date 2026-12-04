<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Audit;
use App\Services\AuditExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $logs = AuditLog::query()
            ->whereBetween('ts_local', [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s.u')])
            ->when($request->accion, fn ($q, $a) => $q->where('action', 'like', "%$a%"))
            ->when($request->usuario, fn ($q, $u) => $q->where('username', 'like', "%$u%"))
            ->when($request->resultado, fn ($q, $r) => $q->where('result', $r))
            ->orderByDesc('id')->paginate(50)->withQueryString();

        return view('admin.audit', ['logs' => $logs, 'from' => $from, 'to' => $to]);
    }

    public function export(Request $request, AuditExporter $exporter)
    {
        [$from, $to] = $this->range($request);
        Audit::log('audit.downloaded', null, null, ['desde' => $from->toDateString(), 'hasta' => $to->toDateString()]);
        $name = 'auditoria_'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($exporter, $from, $to) {
            $h = fopen('php://output', 'w');
            $exporter->write($h, $from, $to);
            fclose($h);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function verify()
    {
        $broken = Audit::verify();

        return back()->with($broken === null ? 'status' : 'warning', $broken === null
            ? __('Cadena de auditoría íntegra: :n registros verificados.', ['n' => AuditLog::count()])
            : __('¡Atención! La cadena está rota en el registro :id.', ['id' => $broken]));
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $request->validate(['desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', 'after_or_equal:desde']]);
        $tz = config('app.timezone');
        $from = $request->desde ? Carbon::parse($request->desde, $tz) : Carbon::now($tz)->subDays(7);
        $to = $request->hasta ? Carbon::parse($request->hasta, $tz) : Carbon::now($tz);

        return [$from->startOfDay(), $to->endOfDay()];
    }
}
