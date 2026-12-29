<?php

namespace App\Support;

use App\Models\Transportasi;
use Illuminate\Http\Request;

final class TransportasiFilters
{
    public static function fromRequest(Request $request): array
    {
        $q = $request->query('q');
        $tipe = $request->query('tipe');
        $status = $request->query('status');

        return [
            'q' => is_string($q) ? trim($q) : '',
            'tipe' => in_array($tipe, Transportasi::TYPES, true) ? $tipe : '',
            'status' => in_array($status, Transportasi::STATUSES, true) ? $status : '',
        ];
    }
}
